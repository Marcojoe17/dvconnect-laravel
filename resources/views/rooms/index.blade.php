@extends('layouts.app')
@section('title', 'Browse Units')

@section('content')
<div class="container rooms-layout">
    <form class="filters" method="GET" action="{{ route('units.index') }}" id="filters">
        <h2>Find your fit</h2>
        <h3>Unit Status</h3>
        @foreach($statusOptions as $key => $label)
            <label class="check"><input type="checkbox" name="status[]" value="{{ $key }}" @checked(in_array($key,$selectedStatuses,true))> {{ $label }}</label>
        @endforeach
        <div class="filter-actions"><button class="btn btn-primary btn-block" type="submit">Apply filters @include('components.icon', ['name' => 'arrow'])</button><a href="{{ route('units.index') }}">Reset filters</a></div>
    </form>
    <section class="room-results">
        <p class="eyebrow">A LITTLE SPACE FOR YOUR NEXT CHAPTER</p>
        <div class="room-results-heading"><h1 class="page-title">Units at Dacsville</h1><span class="results-count">{{ $rooms->count() }} {{ $rooms->count() === 1 ? 'unit' : 'units' }}</span></div>
        <p class="muted room-results-intro">Find a comfortable space that works for you.</p>
        <div class="room-search"><input class="search" type="search" name="q" form="filters" value="{{ $search }}" placeholder="Search unit or keyword..." aria-label="Search units"><button class="btn btn-primary" type="submit" form="filters">Search</button></div>
        <div class="grid grid-3">
            @forelse($rooms as $room)
                @include('rooms._card', ['room' => $room])
            @empty
                <div class="empty" style="grid-column:1/-1"><h2>No units found</h2><p>Try changing your filters or searching for another unit.</p></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
