<section class="dacsville-location" aria-label="Dacsville location">
<div class="location-copy"><p class="eyebrow">VISIT DACSVILLE</p><h2>Find us in Urdaneta</h2><p>{{ \App\Support\DacsvilleLocation::ADDRESS }}</p><p class="muted">{{ \App\Support\DacsvilleLocation::LANDMARK }}</p><a class="btn btn-primary" href="{{ \App\Support\DacsvilleLocation::MAP_URL }}" target="_blank" rel="noopener noreferrer">Open in Google Maps @include('components.icon',['name'=>'location'])</a></div>
<iframe src="{{ \App\Support\DacsvilleLocation::EMBED_URL }}" title="Dacsville location in Urdaneta City" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
</section>
