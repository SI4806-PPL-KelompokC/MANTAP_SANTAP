@php
    $size = $size ?? 80;
    $photo = $listing->photo;
    $hasPhoto = is_string($photo) && str_starts_with($photo, 'food-listings/')
        && !str_contains($photo, '..') && \Illuminate\Support\Facades\Storage::disk('public')->exists($photo);
@endphp
<div class="flex-shrink-0" style="width: {{ $size }}px;" dusk="food-thumbnail-{{ $listing->id }}">
    @if($hasPhoto)
        <img src="{{ asset('storage/'.$photo) }}" alt="Foto {{ $listing->name }}" class="rounded-3 border object-fit-cover" width="{{ $size }}" height="{{ $size }}" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
    @endif
    <span @if($hasPhoto) hidden @endif>
        <span class="d-flex align-items-center justify-content-center rounded-3 bg-light border text-secondary text-center small p-2" style="width: {{ $size }}px; height: {{ $size }}px;" role="img" aria-label="Foto makanan tidak tersedia">Foto belum tersedia</span>
    </span>
</div>
