<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MSEMS Login — Mama Stitches</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mama-stitches-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="container" style="max-width: 420px;">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="mb-4 text-center">
                    <img src="{{ asset('images/mama-stitches-logo.png') }}" alt="Mama Stitches — Stitch and Liberate" class="img-fluid mb-2" style="max-height: 64px;">
                    <h1 class="h5 fw-semibold mt-1 mb-1">MSEMS Portal Login</h1>
                    <p class="text-secondary small mb-0">Authorised internal users only</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.attempt') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            required
                            autofocus
                            autocomplete="username"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember" @checked(old('remember'))>
                        <label class="form-check-label small text-secondary" for="remember">
                            Keep me signed in on this device
                        </label>
                    </div>

                    <button type="submit" class="btn btn-ms-primary w-100">
                        Sign in to MSEMS
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('public.home') }}" class="small text-secondary text-decoration-none">
                        &larr; Return to public website
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
