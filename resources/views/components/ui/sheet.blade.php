@props(['id', 'judul'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul"
        class="mx-auto mt-auto mb-0 w-full max-w-[430px] rounded-t-sheet bg-surface p-5 pb-[max(20px,env(safe-area-inset-bottom))]">
    <span class="mx-auto mb-4 block h-1 w-10 rounded-full bg-[#C9D4E2]" aria-hidden="true"></span>
    <h2 id="{{ $id }}-judul" class="mb-3 text-h1">{{ $judul }}</h2>
    {{ $slot }}
</dialog>
