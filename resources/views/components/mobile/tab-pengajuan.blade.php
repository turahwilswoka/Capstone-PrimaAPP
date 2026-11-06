@props(['aktif'])

<div class="tab-segmen" role="navigation" aria-label="Jenis pengajuan">
    <a href="{{ route('m.lembur.index') }}" aria-current="{{ $aktif === 'lembur' ? 'true' : 'false' }}">Lembur</a>
    <a href="{{ route('m.izin.index') }}" aria-current="{{ $aktif === 'izin' ? 'true' : 'false' }}">Izin dan Cuti</a>
</div>
