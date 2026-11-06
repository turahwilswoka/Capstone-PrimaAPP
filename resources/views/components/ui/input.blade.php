@props(['label', 'name', 'type' => 'text', 'nilai' => null, 'wajib' => false, 'petunjuk' => null])
@php($kunci = str_replace(['[', ']'], ['.', ''], $name))

<x-ui.kolom :label="$label" :name="$name" :wajib="$wajib" :petunjuk="$petunjuk">
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($kunci, $nilai) }}" @endif
           @if ($wajib) aria-required="true" @endif
           {{ $attributes->class(['kontrol', 'kontrol-galat' => $errors->has($kunci)]) }}>
</x-ui.kolom>
