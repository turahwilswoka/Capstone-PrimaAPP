@props(['kepala' => []])

<div {{ $attributes->class('overflow-x-auto') }}>
    <table class="tabel">
        <thead>
            <tr>
                @foreach ($kepala as $kolom)
                    <th scope="col">{{ $kolom }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
