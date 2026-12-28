@php
    $user = auth()->user();
    // Keep the chosen section while moving between pages.
    $current = ($section ?? null) instanceof App\Models\Section ? ['section' => $section->id] : [];
    $nav = match ($user->role->value) {
        'admin' => ['Dashboard' => route('admin.dashboard')]
            + collect(['Students', 'Teachers', 'Courses', 'Semesters', 'Sections'])->mapWithKeys(fn ($r) => [$r => route('admin.resource.index', strtolower($r))])->all()
            + ['User Accounts' => route('admin.resource.index', 'users'), 'Reports' => route('reports')],
        'teacher' => [
            'Dashboard' => route('teacher.dashboard', $current),
            'My Sections' => route('teacher.sections'),
            'Upload Attendance' => route('teacher.entry', ['attendance'] + $current),
            'Upload Marks' => route('teacher.entry', ['marks'] + $current),
            'LMS Activity' => route('teacher.entry', ['lms'] + $current),
            'Submissions' => route('teacher.entry', ['submissions'] + $current),
            'Run Engagement Analysis' => route('teacher.analysis', $current),
            'Reports' => route('reports'),
        ],
        'student' => [
            'Dashboard' => route('student.dashboard', $current),
            'My Courses' => route('student.courses'),
            'Attendance' => route('student.attendance', $current),
            'Assessments' => route('student.assessments', $current),
            'Suggestions' => route('student.suggestions', $current),
        ],
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | SEAS</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/seas.css') }}">
</head>
<body>
<div class="d-flex min-vh-100">
    <nav class="side offcanvas-lg offcanvas-start" id="side" tabindex="-1" aria-label="Main menu">
        <div class="w-100">
            <div class="brand">SEAS<small>Engagement Analytics</small></div>
            @foreach ($nav as $label => $url)
                <a href="{{ $url }}" @if (request()->url() === strtok($url, '?')) class="on" aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Logout</button></form>
        </div>
    </nav>
    <div class="flex-grow-1" style="min-width:0">
        <header class="top d-flex align-items-center gap-3 px-3 px-lg-4">
            <button class="btn btn-outline-primary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-controls="side">Menu</button>
            <h1 class="me-auto">@yield('title', 'Dashboard')</h1>
            <span class="text-secondary d-none d-sm-inline">{{ $user->name }} ({{ $user->role->label() }})</span>
            <span class="av" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
        </header>
        <main class="p-3 p-lg-4 d-flex flex-column gap-3">
            @if (session('ok'))<div class="alert alert-success mb-0" role="status">{{ session('ok') }}</div>@endif
            @if ($errors->any())
                <div class="alert alert-danger mb-0" role="alert">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
