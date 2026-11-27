@props(['jumlah', 'rute', 'tanpaPic' => false])
@php
    use App\Enums\StatusPengajuan as Status;
    $aktif = request('status');
    $tab = [null => ['Semua', $jumlah->sum()]];
    foreach (collect([Status::MenungguHr, Status::MenungguPic, Status::Disetujui, Status::Ditolak, Status::Dikembalikan])->reject(fn ($s) => $tanpaPic && $s === Status::MenungguPic) as $s) {
        $tab[$s->value] = [$s->label(), $jumlah->get($s->value, 0)];
    }
@endphp

<nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Status pengajuan">
    @foreach ($tab as $nilai => [$label, $angka])
        <a href="{{ route($rute, array_filter([...request()->except('status', 'page'), 'status' => $nilai ?: null])) }}"
           class="pil" aria-current="{{ (string) $aktif === (string) $nilai ? 'true' : 'false' }}">
            {{ $label }} <span class="pil-angka">{{ $angka }}</span>
        </a>
    @endforeach
</nav>
