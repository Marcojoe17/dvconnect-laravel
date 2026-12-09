<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DVConnect') · DVConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design.css') }}?v={{ filemtime(public_path('css/design.css')) }}">
    <script src="{{ asset('js/design.js') }}?v={{ filemtime(public_path('js/design.js')) }}" defer></script>
    <!-- DVConnect table action buttons -->
    <link rel="stylesheet" href="{{ asset('css/table-actions.css') }}?v={{ filemtime(public_path('css/table-actions.css')) }}">
    <script src="{{ asset('js/table-actions.js') }}?v={{ filemtime(public_path('js/table-actions.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/workflow.css') }}?v={{ filemtime(public_path('css/workflow.css')) }}">
<script src="{{ asset('js/workflow.js') }}?v={{ filemtime(public_path('js/workflow.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/group-application.css') }}?v={{ filemtime(public_path('css/group-application.css')) }}">
<script src="{{ asset('js/group-application.js') }}?v={{ filemtime(public_path('js/group-application.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/review-update.css') }}?v={{ filemtime(public_path('css/review-update.css')) }}">
<script src="{{ asset('js/review-update.js') }}?v={{ filemtime(public_path('js/review-update.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/clarity-ui.css') }}?v={{ filemtime(public_path('css/clarity-ui.css')) }}">
<script src="{{ asset('js/clarity-ui.js') }}?v={{ filemtime(public_path('js/clarity-ui.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/owner-review.css') }}?v={{ filemtime(public_path('css/owner-review.css')) }}">
<script src="{{ asset('js/owner-review.js') }}?v={{ filemtime(public_path('js/owner-review.js')) }}" defer></script>
</head>
<body class="public-shell">
    <a class="skip-link" href="#public-content">Skip to content</a>
    <header class="nav">
        <div class="container">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark">@include('components.icon', ['name' => 'home'])</span><span>DVConnect<span class="brand-caption">DACSVILLE LIVING</span></span></a>
            <nav aria-label="Main">
                <ul class="nav-links">
                    <li><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a></li>
                    <li><a href="{{ route('units.index') }}" @if(request()->routeIs('units.*','rooms.*')) aria-current="page" @endif>Units</a></li>
                    <li><a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>About Us</a></li>
                    <li><a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact Us</a></li>
                    <li><a href="{{ route('messages.create') }}" @if(request()->routeIs('messages.*')) aria-current="page" @endif>Message Owner</a></li>
                </ul>
            </nav>
            <div class="nav-actions">
                @auth
                    <a class="btn btn-tan" href="{{ route(auth()->user()->is_admin ? 'admin.dashboard' : 'tenant.dashboard') }}">My Portal @include('components.icon', ['name' => 'arrow'])</a>
                    <span class="nav-user">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-outline">Log Out</button></form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline">Log In</a>
                @endauth
            </div>
        </div>
    </header>
    <main id="public-content" tabindex="-1">
    @if(session('status'))<div class="container"><div class="alert alert-ok" role="status">{{ session('status') }}</div></div>@endif
    @if($errors->any())<div class="container"><div class="alert alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
@yield('content')</main>
    <footer class="footer"><div class="container footer-inner"><div><a class="footer-brand" href="{{ route('home') }}">DVConnect<span class="footer-dot">.</span></a><p>A place to settle in. A community to belong to.</p></div><nav aria-label="Footer"><a href="{{ route('units.index') }}">Units</a><a href="{{ route('contact') }}">Contact Us</a><a href="{{ route('terms') }}">Terms</a><a href="{{ route('privacy') }}#privacy">Privacy</a></nav><small>&copy; {{ date('Y') }} DVConnect · Dacsville</small></div></footer>
    <p class="sr-only" data-action-feedback role="status" aria-live="polite"></p>
</body>
</html>
