@props(['label', 'name', 'nilai' => null, 'wajib' => false, 'petunjuk' => null, 'rows' => 3])
@php($kunci = str_replace(['[', ']'], ['.', ''], $name))

<x-ui.kolom :label="$label" :name="$name" :wajib="$wajib" :petunjuk="$petunjuk">
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
              @if ($wajib) aria-required="true" @endif
              {{ $attributes->class(['kontrol', 'kontrol-galat' => $errors->has($kunci)]) }}>{{ old($kunci, $nilai) }}</textarea>
</x-ui.kolom>
