@props(['name', 'nilai', 'label', 'terpilih' => false])

<label class="relative flex min-h-11 cursor-pointer items-center gap-2.5 rounded-ctl border border-[#C9D4E2] bg-surface px-3 py-2.5 transition-colors duration-150 has-[:checked]:border-blue has-[:checked]:bg-info-tint has-[:checked]:font-semibold has-[:checked]:text-info-ink has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-blue-accent">
    <input type="radio" name="{{ $name }}" value="{{ $nilai }}" @checked($terpilih) {{ $attributes->class('size-5 shrink-0 accent-blue') }}>
    <span>{{ $label }}</span>
</label>
