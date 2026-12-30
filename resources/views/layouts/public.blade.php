<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Mama Stitches — Where Every Stitch Tells a Story')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/mama-stitches-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100 bg-white">
    {{-- Top Terracotta Bar (matching screenshots) --}}
    <div class="bg-ms-terracotta py-1 small">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('public.contact') }}" class="text-white text-decoration-none" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                <a href="{{ route('public.contact') }}" class="text-white text-decoration-none" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                <a href="{{ route('public.contact') }}" class="text-white text-decoration-none" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
            </div>
            <div class="d-flex flex-wrap gap-4">
                <span>0718062689</span>
                <span>info@mamastitches.com</span>
            </div>
        </div>
    </div>

    {{-- Main Navigation (matching screenshot nav items) --}}
    <header class="bg-white border-bottom sticky-top">
        <nav class="navbar navbar-expand-lg container py-2" aria-label="Primary navigation">
            <a class="navbar-brand py-0" href="{{ route('public.home') }}">
                <img src="{{ asset('images/mama-stitches-logo.png') }}" alt="Mama Stitches — Stitch and Liberate" style="height: 52px; width: auto;">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNavbar">
                <ul class="navbar-nav ms-auto gap-lg-2 align-items-lg-center small fw-semibold">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.home') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.our-story', 'public.about-us') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.about-us') }}">About Us</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.shop.*', 'public.products') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.shop.index') }}">Products</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.our-impact') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.our-impact') }}">Our Impact</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.journal.*', 'public.gallery') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.journal.index') }}">Journal</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.our-artisans') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.our-artisans') }}">Our Artisans</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.contact') ? 'text-ms-terracotta' : '' }}" href="{{ route('public.contact') }}">Contact</a></li>
                    <li class="nav-item ms-lg-2">
                        <a href="{{ route('public.home') }}#donate" class="btn btn-ms-terracotta btn-sm px-3 fw-semibold">
                            <i class="bi bi-heart-fill me-1"></i>Donate
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    {{-- Floating Pre-Footer CTA Bar (matching screenshots) --}}
    <div class="bg-ms-wave pt-5 pb-4 mt-4">
        <div class="container">
            <div class="bg-ms-terracotta rounded-2 p-4 shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5 mx-auto" style="max-width: 780px;">
                <h2 class="h5 fw-semibold mb-0">Want To Join Hands with Us?</h2>
                <a href="{{ route('public.contact') }}" class="btn btn-sm px-4 text-uppercase fw-semibold" style="background-color: #7c3813; color: #fff;">Join Community</a>
            </div>

            {{-- 4-Column Footer (matching screenshots) --}}
            <div class="row g-4 small pb-3">
                <div class="col-md-3">
                    <h3 class="h6 fw-bold mb-2">About Us</h3>
                    <p class="text-secondary mb-0">
                        Mama Stitches is a women-led organization on a mission to empower women from the underrepresented pastoralist communities of Kenya.
                    </p>
                </div>
                <div class="col-6 col-md-3">
                    <h3 class="h6 fw-bold mb-2">Quick Links</h3>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-1"><a href="{{ route('public.home') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> Home</a></li>
                        <li class="mb-1"><a href="{{ route('public.about-us') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> About Us</a></li>
                        <li class="mb-1"><a href="{{ route('public.shop.index') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> Products</a></li>
                        <li class="mb-1"><a href="{{ route('public.our-impact') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> Our Impact</a></li>
                        <li class="mb-1"><a href="{{ route('public.contact') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> Contact Us</a></li>
                        <li><a href="{{ route('public.journal.index') }}" class="text-secondary text-decoration-none"><span class="text-ms-terracotta">&raquo;</span> Journal</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3">
                    <h3 class="h6 fw-bold mb-2">Our Impact</h3>
                    <ul class="list-unstyled text-secondary mb-0">
                        <li class="mb-1"><span class="text-ms-terracotta">&raquo;</span> Supporting Child Education</li>
                        <li class="mb-1"><span class="text-ms-terracotta">&raquo;</span> Women Empowerment</li>
                        <li class="mb-1"><span class="text-ms-terracotta">&raquo;</span> Bridging Market Gaps</li>
                        <li><span class="text-ms-terracotta">&raquo;</span> Financial Literacy</li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h3 class="h6 fw-bold mb-2">Contact Info</h3>
                    <div class="text-secondary mb-1"><i class="bi bi-telephone text-ms-terracotta me-2"></i>+254718062689</div>
                    <div class="text-secondary mb-1"><i class="bi bi-envelope text-ms-terracotta me-2"></i>info@mamastitches.com</div>
                    <div class="text-secondary mb-2"><i class="bi bi-geo-alt text-ms-terracotta me-2"></i>Mama Stitches</div>
                    <h4 class="h6 fw-bold mt-3 mb-2">Socials</h4>
                    <div class="d-flex gap-2 mb-2">
                        <a href="{{ route('public.contact') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="{{ route('public.contact') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                        <a href="{{ route('public.contact') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="{{ route('public.contact') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    </div>
                    <a href="{{ route('admin.login') }}" class="small text-muted text-decoration-none">MSEMS Staff Portal</a>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-ms-terracotta py-2 text-center small">
        Copyright &copy;Mama Stitches
    </div>
</body>
</html>
