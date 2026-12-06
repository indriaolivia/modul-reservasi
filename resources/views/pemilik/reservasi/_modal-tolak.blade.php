{{-- Modal konfirmasi tolak reservasi (pemilik). --}}
<div class="modal fade" id="modalTolak" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden" id="formTolak">@csrf
            <div class="p-4">
                <div class="text-center">
                    <span class="mx-auto mb-3 w-14 h-14 rounded-full bg-red-50 text-red-500 grid place-items-center text-xl"><i class="fas fa-circle-xmark"></i></span>
                    <h5 class="font-bold text-gray-900">Tolak reservasi <span id="tolakNama" class="text-red-600"></span>?</h5>
                    <p class="text-sm text-gray-500 mb-4">Pelanggan akan menerima notifikasi bahwa reservasinya ditolak.</p>
                </div>
                <label for="alasanTolak" class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Alasan <span class="normal-case font-normal">(opsional, dikirim ke pelanggan)</span></label>
                <textarea id="alasanTolak" name="alasan" rows="3" maxlength="200" placeholder="Mis. kafe tutup untuk acara privat"
                          class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none transition mb-4"></textarea>
                <div class="flex gap-2">
                    <button type="button" class="flex-1 rounded-xl ring-1 ring-gray-300 text-gray-700 hover:bg-gray-50 py-2.5 font-semibold" data-bs-dismiss="modal">Kembali</button>
                    <button class="flex-1 rounded-xl bg-red-600 hover:bg-red-700 text-white py-2.5 font-semibold">Ya, Tolak</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('modalTolak').addEventListener('show.bs.modal', e => {
        document.getElementById('formTolak').action = e.relatedTarget.dataset.action;
        document.getElementById('tolakNama').textContent = e.relatedTarget.dataset.nama || '';
    });
</script>
@endpush
