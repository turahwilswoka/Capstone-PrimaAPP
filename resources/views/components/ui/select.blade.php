@props(['label', 'name', 'pilihan' => [], 'nilai' => null, 'wajib' => false, 'petunjuk' => null, 'kosong' => null])
@php($kunci = str_replace(['[', ']'], ['.', ''], $name))
@php($terpilih = (string) old($kunci, $nilai))

<x-ui.kolom :label="$label" :name="$name" :wajib="$wajib" :petunjuk="$petunjuk">
    <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['kontrol', 'kontrol-galat' => $errors->has($kunci)]) }}>
        @if ($kosong !== null)
            <option value="">{{ $kosong }}</option>
        @endif
        @foreach ($pilihan as $nilaiOpsi => $labelOpsi)
            <option value="{{ $nilaiOpsi }}" @selected($terpilih === (string) $nilaiOpsi)>{{ $labelOpsi }}</option>
        @endforeach
    </select>
</x-ui.kolom>
