@php
    $portalName = $isAdminPortal ? 'Owner workspace' : 'Tenant portal';
    $profileRoute = $isAdminPortal ? 'admin.account' : 'tenant.profile';
    $siteName = $isAdminPortal ? (\App\Models\SiteSetting::value('boarding_house_name') ?: 'DVConnect') : 'DVConnect';
    $navItems = $isAdminPortal ? [
        ['admin.dashboard', 'Dashboard', 'admin.dashboard', 'home', 'OVERVIEW'],
        ['admin.rooms.index', 'Units', 'admin.rooms.*', 'room', 'PROPERTY'],
        ['admin.tenants.index', 'Tenants', 'admin.tenants.*,admin.tenancies.*', 'people', ''],
        ['admin.reservations.index', 'Reservations', 'admin.reservations.*,admin.applications.*', 'clipboard', ''],
        ['admin.payments.index', 'Payments', 'admin.payments.*,admin.bills.*,admin.rent-advances.*', 'wallet', 'BILLING'],
        ['admin.expenses.index', 'Utilities & Expenses', 'admin.expenses.*,admin.utilities.*', 'receipt', ''],
        ['admin.reports.index', 'Reports', 'admin.reports.*', 'chart', ''],
        ['admin.inquiries.index', 'Messages', 'admin.inquiries.*,admin.conversations.*', 'message', 'COMMUNICATION'],
        ['admin.maintenance.index', 'Maintenance Requests', 'admin.maintenance.*', 'tool', ''],
        ['admin.announcements.index', 'Announcements', 'admin.announcements.*', 'announcement', ''],
        ['admin.notifications', 'Notifications', 'admin.notifications*', 'bell', ''],
        ['admin.account', 'Account Settings', 'admin.account*,admin.password.*', 'settings', 'ACCOUNT'],
    ] : [
        ['tenant.dashboard', 'Dashboard', 'tenant.dashboard', 'home', 'MY HOME'],
        ['tenant.room', 'My Unit', 'tenant.room', 'room', ''],
        ['tenant.payments.index', 'Bills & Payments', 'tenant.payments.*', 'wallet', ''],
        ['tenant.maintenance.index', 'Maintenance Requests', 'tenant.maintenance.*', 'tool', 'SUPPORT'],
        ['messages.create', 'Message Owner', 'messages.*', 'message', ''],
        ['tenant.announcements', 'Announcements', 'tenant.announcements', 'announcement', 'UPDATES'],
        ['tenant.notifications', 'Notifications', 'tenant.notifications', 'bell', ''],
        ['tenant.profile', 'My Profile', 'tenant.profile*', 'user', 'ACCOUNT'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · DVConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tenant.css') }}">
    @if($isAdminPortal)<link rel="stylesheet" href="{{ asset('css/admin.css') }}">@endif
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
<link rel="stylesheet" href="{{ asset('css/combined-billing.css') }}?v={{ filemtime(public_path('css/combined-billing.css')) }}">
<script src="{{ asset('js/combined-billing.js') }}?v={{ filemtime(public_path('js/combined-billing.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/owner-review.css') }}?v={{ filemtime(public_path('css/owner-review.css')) }}">
<script src="{{ asset('js/owner-review.js') }}?v={{ filemtime(public_path('js/owner-review.js')) }}" defer></script>
</head>
<body class="tenant-shell{{ $isAdminPortal ? ' admin-shell' : '' }}">
    <a class="skip-link" href="#portal-content">Skip to content</a>
    <div class="portal-mobilebar" data-mobilebar><a class="brand" href="{{ route('home') }}"><span class="brand-mark">@include('components.icon', ['name' => 'home'])</span><span>{{ $siteName }}</span></a><button type="button" class="icon-button" data-nav-toggle aria-controls="portal-sidebar" aria-expanded="false" aria-label="Open navigation">@include('components.icon', ['name' => 'menu'])</button></div>
    <button type="button" class="sidebar-backdrop" data-nav-backdrop aria-label="Close navigation" hidden></button>
    <aside id="portal-sidebar" class="tenant-sidebar" aria-label="{{ $portalName }} navigation" data-sidebar>
        <div class="sidebar-brand-row"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">@include('components.icon', ['name' => 'home'])</span><span>{{ $siteName }}<span class="brand-caption">{{ $portalName }}</span></span></a><button class="icon-button sidebar-close" type="button" data-nav-close aria-label="Close navigation">@include('components.icon', ['name' => 'close'])</button></div>
        @if($isAdminPortal)<a class="btn btn-tan upload-unit-button" href="{{ route('admin.rooms.create') }}">@include('components.icon', ['name' => 'plus']) Add Unit</a>@endif

        <nav aria-label="{{ $isAdminPortal ? 'Admin portal' : 'Tenant portal' }}">
            @foreach($navItems as [$route, $label, $patterns, $icon, $group])
                @if($group)<p class="sidebar-section-label nav-group-label">{{ $group }}</p>@endif
                <a href="{{ route($route) }}" @if(request()->routeIs(...explode(',', $patterns))) aria-current="page" @endif>@include('components.icon', ['name' => $icon])<span>{{ $label }}</span></a>
            @endforeach
        </nav>
        <div class="sidebar-bottom"><a href="{{ route('home') }}" class="sidebar-site-link">View public website @include('components.icon', ['name' => 'arrow'])</a><form class="tenant-logout" method="POST" action="{{ route('logout') }}">@csrf<button type="submit">@include('components.icon', ['name' => 'logout'])<span>Log Out</span></button></form></div>
    </aside>
    <main id="portal-content" class="tenant-main" tabindex="-1">
        <header class="portal-topbar"><div><p class="eyebrow">{{ $portalName }}</p><span class="portal-breadcrumb">DVConnect <span aria-hidden="true">/</span> @yield('title')</span></div><a class="portal-account" href="{{ route($profileRoute) }}"><span class="account-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ $isAdminPortal ? 'Administrator' : 'My account' }}</small></span>@include('components.icon', ['name' => 'user'])</a></header>
        @if(session('success'))<div class="alert alert-ok" role="status">{{ session('success') }}</div>@endif
        @if(session('status'))<div class="alert alert-ok" role="status">{{ session('status') }}</div>@endif
        @if($errors->any() || $errors->getBag('profile')->any() || $errors->getBag('password')->any())
            <div class="alert alert-error" role="alert"><strong>Please check the following:</strong><ul>
                @foreach(array_merge($errors->all(), $errors->getBag('profile')->all(), $errors->getBag('password')->all()) as $message)<li>{{ $message }}</li>@endforeach
            </ul></div>
        @endif
        @include('components.page-help')
        @yield('content')
        <p class="portal-footer">DVConnect <span aria-hidden="true">·</span> A little more connected.</p>
    </main>
    <p class="sr-only" data-action-feedback role="status" aria-live="polite"></p>
</body>
</html>
