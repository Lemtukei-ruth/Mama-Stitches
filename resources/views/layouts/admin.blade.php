<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MSEMS') — Mama Stitches</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mama-stitches-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            {{-- Sidebar (Desktop) --}}
            <aside class="col-lg-2 d-none d-lg-flex flex-column ms-admin-sidebar p-3">
                <a href="{{ route('admin.dashboard') }}" class="text-decoration-none mb-3">
                    <div class="bg-white rounded-2 p-2 text-center shadow-sm">
                        <img src="{{ asset('images/mama-stitches-logo.png') }}" alt="Mama Stitches" class="img-fluid" style="max-height: 44px;">
                    </div>
                    <div class="small text-white-50 text-center mt-1">MSEMS Portal</div>
                </a>

                @include('admin.partials.sidebar-nav')
            </aside>

            {{-- Main Content --}}
            <div class="col-lg-10 px-0 d-flex flex-column min-vh-100">
                <header class="bg-white border-bottom px-3 px-md-4 py-2 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileAdminNav" aria-controls="mobileAdminNav" aria-label="Open navigation">
                            <i class="bi bi-list"></i>
                        </button>
                        <span class="fw-semibold">@yield('heading', 'Dashboard')</span>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <a href="{{ route('public.home') }}" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Public Site
                        </a>
                        <div class="text-end d-none sm-block d-sm-block">
                            <div class="small fw-semibold lh-1">{{ auth()->user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->primaryRoleName() }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.logout') }}" class="mb-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm">Sign out</button>
                        </form>
                    </div>
                </header>

                <main class="p-3 p-md-4 flex-grow-1">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
    </div>

    {{-- Mobile Offcanvas Sidebar --}}
    <div class="offcanvas offcanvas-start ms-admin-sidebar" tabindex="-1" id="mobileAdminNav" aria-labelledby="mobileAdminNavLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title text-white" id="mobileAdminNavLabel">Mama Stitches MSEMS</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            @include('admin.partials.sidebar-nav')
        </div>
    </div>
</body>
</html>
