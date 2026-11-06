<x-layout.dasar judul="Masuk" body-class="bg-latar-mobile">
    <main class="mx-auto flex min-h-dvh w-full max-w-[420px] flex-col justify-center px-4 py-8">
        <div class="kartu p-6">
            <img src="{{ asset('images/logo-lengkap.png') }}" alt="PT Prima Surface Indonesia" width="150" class="mx-auto h-auto w-[150px]">
            <h1 class="mt-4 text-center text-h1">Prima Presence</h1>
            <p class="mb-5 text-center text-ink-2">Masuk dengan NIK atau email perusahaan.</p>

            <form method="post" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <x-ui.input label="NIK atau email" name="login" autocomplete="username" data-fokus-awal required />
                <x-ui.input label="Kata sandi" name="password" type="password" autocomplete="current-password" required />
                <label class="flex min-h-11 items-center gap-2">
                    <input type="checkbox" name="ingat" value="1" class="size-5 accent-blue"> Ingat saya
                </label>
                <x-ui.button type="submit" :besar="true">Masuk</x-ui.button>
            </form>
        </div>
    </main>
</x-layout.dasar>
