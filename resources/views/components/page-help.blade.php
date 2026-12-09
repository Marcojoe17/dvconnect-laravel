@php
    $help = match (true) {
        request()->routeIs('admin.tenants.*', 'admin.tenancies.*') => ['Tenant accounts & unit assignments', 'View opens the tenant’s assignment history. Set a confirmed move-out date before using last-month rent advance. The reserved unit is assigned automatically when its downpayment is confirmed. No manual assignment is needed.'],
        request()->routeIs('admin.rooms.*') => ['Your units, in one place', 'Add or edit a unit, set its tenant capacity, and check available slots. Unit details show its occupants and charges.'],
        request()->routeIs('admin.payments.*', 'admin.bills.*') => ['Record and review payments', 'Select a unit to issue rent, water and electricity bills together. Every recipient receives a notification. Rent advance applies only in a confirmed final month; View Bill also shows and reviews payments.'],
        request()->routeIs('tenant.payments.*') => ['Your bills & payment history', 'Open a bill to see its balance and payment options. A submitted payment stays Pending until the owner confirms it.'],
        request()->routeIs('admin.reservations.*', 'admin.applications.*') => ['From reservation to move-in', 'Open a reservation to review the application and downpayment. Confirming the downpayment creates the tenant accounts and assigns their reserved unit automatically. Then email the account setup links.'],
        request()->routeIs('admin.maintenance.*', 'tenant.maintenance.*') => ['Track a repair from start to finish', 'Pending means waiting for action. In Progress means work has started. Resolved means completed. Resolved requests stay closed. Report a new request for another issue.'],
        request()->routeIs('admin.utilities.*', 'admin.expenses.*') => ['Utilities & expenses', 'View Issued Bills opens rent and utility charges already issued to tenants. Record Expense saves the owner’s actual spending with a category you can type.'],
        request()->routeIs('admin.reports.*') => ['Choose a report and date range', 'Use the report tabs to check collections, rent, expenses or occupancy. Apply your filters before exporting or printing.'],
        default => null,
    };
@endphp
@if($help)
<details class="page-help"><summary>@include('components.icon', ['name' => 'clipboard'])<span>{{ $help[0] }}</span><span class="help-toggle">How it works</span></summary><p>{{ $help[1] }}</p></details>
@endif
