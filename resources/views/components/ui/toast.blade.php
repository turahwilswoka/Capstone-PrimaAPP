<div x-data x-init="@if (session('toast')) $store.toast.tampil(@js(session('toast'))) @endif"
     class="tanpa-cetak pointer-events-none fixed inset-x-0 bottom-20 z-50 flex flex-col items-center gap-2 px-4" aria-live="polite">
    <template x-for="t in $store.toast.daftar" :key="t.id">
        <div class="toast-muncul pointer-events-auto flex max-w-[400px] items-center gap-2 rounded-ctl bg-navy px-4 py-3 text-white shadow-lg">
            @svg('lucide-check', 'size-4 shrink-0')
            <span x-text="t.pesan"></span>
        </div>
    </template>
</div>
