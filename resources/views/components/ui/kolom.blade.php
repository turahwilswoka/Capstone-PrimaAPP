@props(['label', 'name' => null, 'wajib' => false, 'petunjuk' => null, 'untuk' => null])
@php($kunci = $name ? str_replace(['[', ']'], ['.', ''], $name) : null)

<div {{ $attributes }}>
    <label @if ($untuk ?? $name) for="{{ $untuk ?? $name }}" @endif class="mb-1 block text-label font-semibold text-ink">
        {{ $label }}@if ($wajib) <span class="text-bad-ink" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @if ($petunjuk)
        <p class="mt-1 text-caption text-ink-2">{{ $petunjuk }}</p>
    @endif
    @if ($kunci)
        @error($kunci)
            <p class="mt-1 flex items-start gap-1.5 text-label text-bad-ink">
                @svg('lucide-circle-alert', 'mt-px size-4 shrink-0') {{ $message }}
            </p>
        @enderror
    @endif
</div>
