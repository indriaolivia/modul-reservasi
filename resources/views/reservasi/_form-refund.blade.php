{{--
    Kolom rekening / e-wallet tujuan pengembalian DP.
    Butuh: $p (pembayaran) untuk mengisi awal sesuai metode bayar DP.
--}}
@php
    $pilihanRefund = array_diff_key(\App\Services\ReservasiService::METODE, ['QRIS' => 1]);
    // Metode bayar tersimpan mis. "E-Wallet GoPay" / "Transfer Bank BCA" / "QRIS"
    $awalMetode = $awalPenyedia = null;
    foreach ($pilihanRefund as $m => $daftar) {
        if (str_starts_with((string) $p?->metode, $m)) {
            $awalMetode = $m;
            $awalPenyedia = trim(substr($p->metode, strlen($m)));
        }
    }
    $metodeDipilih = old('refund_metode', $awalMetode ?? 'Transfer Bank');
    $penyediaDipilih = old('refund_penyedia', $awalPenyedia);
    $kelasInput = 'w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition';
@endphp

<div class="space-y-3" data-form-refund>
    <div class="grid grid-cols-2 gap-2">
        @foreach($pilihanRefund as $m => $daftar)
            <label class="flex items-center gap-2 rounded-xl ring-1 ring-gray-200 px-3 py-2.5 text-sm font-semibold text-gray-700 cursor-pointer has-[:checked]:ring-teal-500 has-[:checked]:bg-teal-50 has-[:checked]:text-teal-800">
                <input type="radio" name="refund_metode" value="{{ $m }}" class="accent-teal-700" @checked($metodeDipilih === $m)>
                <i class="fas {{ $m === 'E-Wallet' ? 'fa-wallet' : 'fa-building-columns' }} text-xs"></i>{{ $m }}
            </label>
        @endforeach
    </div>

    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-1">Bank / e-wallet</label>
        <select name="refund_penyedia" class="{{ $kelasInput }}" required>
            @foreach($pilihanRefund as $m => $daftar)
                @foreach($daftar as $nama)
                    <option value="{{ $nama }}" data-metode="{{ $m }}" @selected($penyediaDipilih === $nama)>{{ $nama }}</option>
                @endforeach
            @endforeach
        </select>
    </div>

    <div class="grid sm:grid-cols-2 gap-2">
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1">Nomor rekening / HP</label>
            <input name="refund_nomor" value="{{ old('refund_nomor') }}" inputmode="numeric" maxlength="30" required placeholder="Mis. 1234567890" class="{{ $kelasInput }}">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1">Atas nama</label>
            <input name="refund_atas_nama" value="{{ old('refund_atas_nama', auth()->user()->name) }}" maxlength="100" required class="{{ $kelasInput }}">
        </div>
    </div>

    @foreach(['refund_metode', 'refund_penyedia', 'refund_nomor', 'refund_atas_nama'] as $f)
        @error($f)<div class="text-xs text-red-600">{{ $message }}</div>@enderror
    @endforeach
</div>

@once
@push('scripts')
<script>
    // Daftar bank / e-wallet mengikuti jenis tujuan yang dipilih
    document.querySelectorAll('[data-form-refund]').forEach(box => {
        const sel = box.querySelector('select[name=refund_penyedia]');
        const sync = () => {
            const m = box.querySelector('input[name=refund_metode]:checked')?.value;
            [...sel.options].forEach(o => o.hidden = o.disabled = o.dataset.metode !== m);
            if (sel.selectedOptions[0]?.disabled) sel.value = [...sel.options].find(o => !o.disabled)?.value;
        };
        box.querySelectorAll('input[name=refund_metode]').forEach(r => r.addEventListener('change', sync));
        sync();
    });
</script>
@endpush
@endonce
