# SEAS

Haleema Aiman's CS519 final year project: Laravel 13, MariaDB, Bootstrap, and a separate Python scoring module. The proposal is `../Haleema_Aiman_BC250202177_Proposal.pdf`. Run from GitHub: `README.md`. Setup and use: `docs/GUIDE.md`. State: `docs/progress.md`.

## Layout
- `app/Http/Controllers/Admin/ResourceController.php`: all admin lists and forms, described in `definition()`
- `app/Services/ImportService.php`: validates and saves teacher data for uploads and manual entry
- `app/Services/EngagementService.php`: raw counts, then `ml/predict.py` (JSON in, JSON out), then storage
- `app/Services/ReportService.php`: one `rows()` for the report page and all exports
- `ml/config.json`: weights and targets. After a change run `ml/train.py`, otherwise the score table replaces the model

## Rules
- Training data is synthetic. Say so wherever accuracy is quoted. Never tune the label noise to raise accuracy.
- No CDN: front-end files stay in `public/vendor`.
- Blade: use `@php ... @endphp`, never `@php(...)`, in a file that also has a block.
- PHP is `C:\xampp\php\php.exe` and is not on PATH. MariaDB: `C:\xampp\mysql\bin\mysqld --defaults-file=C:/xampp/mysql/bin/my.ini`.

## Checks
- `php artisan test` (in-memory SQLite)
- `python -m pytest ml`
- `build-handover.sh` builds `../SEAS-handover.zip` from the last commit
