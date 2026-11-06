@props(['nama', 'radius', 'id'])

<div class="grid gap-3 sm:grid-cols-2">
    <div>
        <label for="nama-{{ $id }}" class="mb-1 block text-label font-semibold">Nama lokasi <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <input id="nama-{{ $id }}" name="nama" value="{{ $nama }}" required maxlength="255" class="kontrol">
    </div>
    <div>
        <label for="radius-{{ $id }}" class="mb-1 block text-label font-semibold">Radius (meter) <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <input id="radius-{{ $id }}" name="radius_m" type="number" min="1" value="{{ $radius }}" required class="kontrol">
    </div>
    <div>
        <label for="lat-{{ $id }}" class="mb-1 block text-label font-semibold">Latitude <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <input id="lat-{{ $id }}" name="latitude" x-model="lat" required inputmode="decimal" class="kontrol">
    </div>
    <div>
        <label for="lng-{{ $id }}" class="mb-1 block text-label font-semibold">Longitude <span class="text-bad-ink" aria-hidden="true">*</span></label>
        <input id="lng-{{ $id }}" name="longitude" x-model="lng" required inputmode="decimal" class="kontrol">
    </div>
</div>
<p x-cloak x-show="galat" x-text="galat" class="text-label text-bad-ink" role="alert"></p>
