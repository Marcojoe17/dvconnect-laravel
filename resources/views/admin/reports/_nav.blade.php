<nav class="report-tabs" aria-label="Report type">
    <a href="{{ route('admin.reports.index', ['year' => $year]) }}" @if(request()->routeIs('admin.reports.index')) aria-current="page" @endif>Overview</a>
    @foreach(['rental' => 'Rental Payments', 'expenses' => 'Utilities & Expenses', 'occupancy' => 'Room Occupancy', 'overdue' => 'Unpaid / Overdue'] as $key => $label)<a href="{{ route('admin.reports.show', ['kind' => $key, 'year' => $year]) }}" @if(request()->route('kind') === $key) aria-current="page" @endif>{{ $label }}</a>@endforeach
</nav>
<form class="filter-bar" method="GET"><div><label for="year">Report Year</label><input id="year" name="year" type="number" min="2000" max="2100" value="{{ $year }}" required></div><button class="btn btn-outline" type="submit">Update</button></form>
