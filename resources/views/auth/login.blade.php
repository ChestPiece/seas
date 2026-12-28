<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | SEAS</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/seas.css') }}">
</head>
<body>
<main class="login d-flex align-items-center">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-6 text-white">
                <h1 class="display-5 fw-bold mb-1">SEAS</h1>
                <p class="fs-4 fw-light">Student Engagement Analytics System</p>
                <p class="d-none d-lg-block" style="max-width:460px">Track attendance, LMS activity, submissions and marks in one place. Find students who need help before it is too late.</p>
            </div>
            <div class="col-lg-5 offset-lg-1">
                <form method="post" action="{{ url('/login') }}" class="bg-white rounded-3 p-4 shadow">
                    @csrf
                    <h2 class="fs-4 fw-bold mb-1">Sign in</h2>
                    <p class="text-secondary">Use your institutional account</p>
                    @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                    <label class="form-label fw-semibold" for="email">Email</label>
                    <input class="form-control mb-3" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    <label class="form-label fw-semibold" for="password">Password</label>
                    <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="current-password" required>
                    <label class="form-label fw-semibold" for="role">Role</label>
                    <select class="form-select mb-3" id="role" name="role">
                        @foreach (App\Enums\Role::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'teacher') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    <div class="d-flex justify-content-between mb-3">
                        <label><input type="checkbox" name="remember" value="1"> Remember me</label>
                        <details class="text-end"><summary style="color:var(--blue)">Forgot password?</summary>Ask the administrator to reset it.</details>
                    </div>
                    <button class="btn btn-primary w-100 py-2">Login</button>
                </form>
            </div>
        </div>
    </div>
</main>
</body>
</html>
