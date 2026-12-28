<?php

/** Installer behind setup.bat. Safe to run again: it asks before it replaces an existing database. */
chdir(__DIR__);

function step(string $text): void
{
    echo "\n== $text\n";
}

function stop(string $text): never
{
    echo "\nSTOPPED: $text\n";
    exit(1);
}

/** Runs a program and returns [exit code, output]. */
function run(array $command, bool $show = true, ?string $input = null): array
{
    $process = proc_open($command, [$input === null ? STDIN : ['pipe', 'r'], ['pipe', 'w'], ['redirect', 1]], $pipes);
    if (! $process) {
        return [1, ''];
    }
    if ($input !== null) {
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
    }
    $output = '';
    while (($line = fgets($pipes[1])) !== false) {
        $output .= $line;
        if ($show) {
            echo $line;
        }
    }

    return [proc_close($process), $output];
}

function must(array $command, string $problem): void
{
    if (run($command)[0] !== 0) {
        stop($problem);
    }
}

step('Checking PHP');
if (PHP_VERSION_ID < 80300) {
    stop('PHP '.PHP_VERSION.' is too old. Install XAMPP with PHP 8.3 or newer.');
}
$missing = array_filter(['zip', 'gd'], fn ($e) => ! extension_loaded($e));
file_put_contents('php-ini/seas.ini', implode('', array_map(fn ($e) => "extension=$e\n", $missing)));
putenv('PHP_INI_SCAN_DIR='.__DIR__.DIRECTORY_SEPARATOR.'php-ini');
[, $modules] = run([PHP_BINARY, '-m'], false);
foreach (['zip', 'gd', 'pdo_mysql', 'mbstring', 'dom', 'fileinfo', 'openssl'] as $extension) {
    if (! preg_match("/^$extension\\r?$/mi", $modules)) {
        stop("The PHP extension \"$extension\" is missing. Reinstall XAMPP.");
    }
}
echo 'PHP '.PHP_VERSION." is ready.\n";

// The handover zip contains vendor/, a copy from GitHub does not.
if (! is_file('vendor/autoload.php')) {
    step('Installing PHP packages');
    echo "This needs internet and a few minutes.\n";
    $site = 'https://getcomposer.org/download/latest-stable/composer.phar';
    $problem = 'Composer could not be downloaded. Check the internet connection and run setup.bat again.';
    must(['curl.exe', '-fsSL', '-o', 'composer.phar', $site], $problem);
    [, $hash] = run(['curl.exe', '-fsSL', "$site.sha256"], false);
    if (trim($hash) !== hash_file('sha256', 'composer.phar')) {
        stop($problem);
    }
    must([PHP_BINARY, 'composer.phar', 'install', '--no-dev', '--no-interaction', '--no-progress'], 'The PHP packages could not be installed. Check the internet connection and run setup.bat again.');
}

step('Checking Python');
$python = null;
foreach ([['py', '-3'], ['python']] as $candidate) {
    [$code, $version] = @run([...$candidate, '-c', 'import sys; print(sys.version_info[0]*100+sys.version_info[1])'], false);
    if ($code === 0 && (int) $version >= 312) {
        $python = $candidate;
        break;
    }
}
$venv = __DIR__.'\\.venv\\Scripts\\python.exe';
if (! $python && ! is_file($venv)) {
    stop('Python 3.12 or newer was not found. Install it from python.org and tick "Add python.exe to PATH".');
}
if (! is_file($venv)) {
    must([...$python, '-m', 'venv', '.venv'], 'The Python environment could not be created.');
}
echo "Installing Python packages. The first time needs internet and a few minutes.\n";
must([$venv, '-m', 'pip', 'install', '--quiet', '--disable-pip-version-check', '-r', 'ml/requirements.txt'], 'The Python packages could not be installed. Check the internet connection and run setup.bat again.');

step('Preparing settings');
if (! is_file('.env')) {
    $text = file_get_contents('.env.example');
    if ($name = getenv('SEAS_DB')) {
        $text = preg_replace('/^DB_DATABASE=.*/m', "DB_DATABASE=$name", $text);
    }
    file_put_contents('.env', $text);
    must([PHP_BINARY, 'artisan', 'key:generate', '--force'], 'The application key could not be created.');
}
$env = [];
foreach (file('.env') as $line) {
    if (preg_match('/^(DB_\w+|DEMO_PASSWORD)=(.*)$/', trim($line), $m)) {
        $env[$m[1]] = trim($m[2], '"');
    }
}

step('Preparing the database');
$database = $env['DB_DATABASE'];
if (! preg_match('/^\w+$/', $database)) {
    stop('DB_DATABASE in .env may only contain letters, digits and underscores.');
}
try {
    $pdo = new PDO("mysql:host={$env['DB_HOST']};port={$env['DB_PORT']}", $env['DB_USERNAME'], $env['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    stop("MySQL does not answer. Start MySQL in the XAMPP Control Panel and check DB_USERNAME and DB_PASSWORD in .env.\n".$e->getMessage());
}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$tables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '$database'")->fetchColumn();
$fresh = true;
if ($tables) {
    echo "The database \"$database\" already has $tables tables.\nType DELETE to erase all of it and load the demo data, or press Enter to keep your data: ";
    $fresh = trim((string) fgets(STDIN)) === 'DELETE';
}
must($fresh ? [PHP_BINARY, 'artisan', 'migrate:fresh', '--seed', '--force'] : [PHP_BINARY, 'artisan', 'migrate', '--force'], 'The tables could not be created.');

step('Checking the AI module');
$full = ['enrollment_id' => 1, 'attended' => 8, 'classes' => 10, 'weeks' => 5, 'logins' => 10, 'lecture_views' => 10, 'study_minutes' => 500, 'activity_count' => 20,
    'assignments' => ['on_time' => 1], 'obtained' => 5, 'possible' => 10, 'quizzes_attempted' => 1, 'quizzes_total' => 2];
[, $answer] = run([$venv, 'ml/predict.py'], false, json_encode(['students' => [$full]]));
if (! str_contains($answer, 'random_forest') && ! str_contains($answer, 'decision_tree')) {
    echo "The saved model does not fit this computer. Training it again takes about a minute.\n";
    must([$venv, 'ml/train.py'], 'The model could not be trained.');
}
if ($fresh) {
    must([PHP_BINARY, 'artisan', 'seas:analyse'], 'The demo analysis failed. See storage/logs/laravel.log.');
}

echo "\nDONE. Double-click start.bat to open SEAS.\n";
if ($fresh) {
    echo "Demo logins: admin@seas.edu.pk, teacher@seas.edu.pk, student@seas.edu.pk   Password: {$env['DEMO_PASSWORD']}\n";
}
