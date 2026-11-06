@props(['judul' => null, 'padat' => false])

<section {{ $attributes->class(['kartu', 'p-5' => ! $padat]) }}>
    @if ($judul)
        <h2 @class(['text-h3 !font-bold', 'mb-3' => ! $padat, 'px-5 pt-5 pb-3' => $padat])>{{ $judul }}</h2>
    @endif
    {{ $slot }}
</section>
