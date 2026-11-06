@props(['label', 'name', 'nilai' => null, 'wajib' => false, 'petunjuk' => null, 'terkunci' => false])
@php($kunci = str_replace(['[', ']'], ['.', ''], $name))
@php($awal = old($kunci, $nilai instanceof \Carbon\CarbonInterface ? $nilai->toDateString() : $nilai))

<x-ui.kolom :label="$label" :name="$name" :wajib="$wajib" :petunjuk="$petunjuk">
    <div x-data="pilihTanggal(@js($awal))"
         {{ $attributes->class(['kontrol relative flex items-center justify-between gap-1 whitespace-nowrap', 'kontrol-galat' => $errors->has($kunci)]) }}
         @if ($terkunci) aria-disabled="true" @endif>
        <span x-text="tampil || 'Pilih tanggal'" :class="tampil ? '' : 'text-[#7A889B]'">{{ $awal ?: 'Pilih tanggal' }}</span>
        @svg('lucide-calendar', 'size-[18px] shrink-0 text-ink')
        <input id="{{ $name }}" name="{{ $name }}" type="date" x-model="nilai" @click="buka($event)"
               @if ($terkunci) readonly tabindex="-1" @endif
               class="absolute inset-0 size-full opacity-0 {{ $terkunci ? 'pointer-events-none' : 'cursor-pointer' }}">
    </div>
</x-ui.kolom>
