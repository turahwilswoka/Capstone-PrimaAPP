@props(['status', 'minta'])

<span x-show="{{ $status }} === 'memeriksa'" class="lencana lencana-netral">Memeriksa</span>
<span x-cloak x-show="{{ $status }} === 'granted'" class="lencana lencana-ok">@svg('lucide-check', 'size-4') Diizinkan</span>
<span x-cloak x-show="{{ $status }} === 'denied'" class="lencana lencana-bad">@svg('lucide-x', 'size-4') Ditolak</span>
<span x-cloak x-show="{{ $status }} === 'diblokir'" class="lencana lencana-bad">@svg('lucide-x', 'size-4') Diblokir pratinjau</span>
<button x-cloak x-show="{{ $status }} === 'prompt'" type="button" @click="{{ $minta }}" class="tombol tombol-sekunder !min-h-11 !py-1.5">Izinkan</button>
