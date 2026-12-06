{{-- Langkah pembayaran bernomor. Variabel: $langkah (array teks) --}}
<ol class="m-0 p-0 list-none space-y-3 text-sm text-gray-600">
    @foreach($langkah as $teks)
        <li class="flex gap-3">
            <span class="shrink-0 w-6 h-6 rounded-full bg-gray-100 text-gray-500 text-xs font-bold grid place-items-center">{{ $loop->iteration }}</span>
            <span class="pt-0.5">{{ $teks }}</span>
        </li>
    @endforeach
</ol>
