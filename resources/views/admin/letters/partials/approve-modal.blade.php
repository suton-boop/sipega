@php
    $isSpecialModal = $isSpecial ?? false;
    $modalLabel = $letterLabel ?? ($isSpecialModal ? 'Surat Khusus' : 'Surat Tugas');
@endphp
<div x-data="{
        open: false,
        actionUrl: '',
        letterTitle: '',
        numberMode: 'auto',
        manualNumber: '',
        suggestedNumber: @json($suggestedNextNumber ?? ''),
        openModal(url, title, currentNum) {
            this.actionUrl = url;
            this.letterTitle = title;
            this.manualNumber = currentNum || this.suggestedNumber;
            this.numberMode = currentNum ? 'manual' : 'auto';
            this.open = true;
        }
    }"
    @open-approve-st-modal.window="openModal($event.detail.url, $event.detail.title, $event.detail.number)"
    x-show="open"
    style="display: none;"
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="open = false"></div>

        <div class="relative bg-white rounded-[2rem] max-w-lg w-full overflow-hidden shadow-2xl border border-emerald-100">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4 flex items-center justify-between text-white">
                <div>
                    <h4 class="text-sm font-black uppercase tracking-wider">Persetujuan &amp; Penerbitan {{ $modalLabel }}</h4>
                    <p class="text-[11px] text-emerald-100 font-medium">Konfirmasi Nomor Surat oleh Kasubag / Pimpinan</p>
                </div>
                <button type="button" @click="open = false" class="text-white/80 hover:text-white font-black text-lg cursor-pointer">✕</button>
            </div>

            <form :action="actionUrl" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Kegiatan Surat Tugas</span>
                    <div class="text-xs font-black text-sipega-navy mt-0.5" x-text="letterTitle"></div>
                </div>

                <div class="space-y-2.5">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-500 block">Penomoran Surat Tugas</span>

                    <label class="flex items-start gap-3 p-3.5 rounded-2xl border-2 cursor-pointer transition"
                           :class="numberMode === 'auto' ? 'border-emerald-500 bg-emerald-50/50' : 'border-gray-200 bg-white'">
                        <input type="radio" name="number_mode" value="auto" x-model="numberMode" class="mt-0.5 text-emerald-600 focus:ring-emerald-600">
                        <div>
                            <span class="text-xs font-black text-sipega-navy block">Nomor Otomatis (Sesuai Urutan Sistem)</span>
                            <span class="text-[11px] text-gray-500 block mt-0.5">
                                Menggunakan nomor surat existing atau nomor berikutnya: <b class="font-mono text-emerald-700" x-text="suggestedNumber"></b>
                            </span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3.5 rounded-2xl border-2 cursor-pointer transition"
                           :class="numberMode === 'manual' ? 'border-emerald-500 bg-emerald-50/50' : 'border-gray-200 bg-white'">
                        <input type="radio" name="number_mode" value="manual" x-model="numberMode" class="mt-0.5 text-emerald-600 focus:ring-emerald-600">
                        <div class="flex-1">
                            <span class="text-xs font-black text-sipega-navy block">Input / Edit Nomor Surat Manual</span>
                            <span class="text-[11px] text-gray-500 block mt-0.5 mb-2">Masukkan nomor surat resmi sesuai buku kendali persuratan.</span>
                            <input type="text"
                                   name="number"
                                   x-model="manualNumber"
                                   :disabled="numberMode !== 'manual'"
                                   :required="numberMode === 'manual'"
                                   placeholder="Contoh: 1782/C6.24/DM.00.02/2026"
                                   class="w-full text-xs font-mono font-bold rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 py-2 px-3 disabled:bg-gray-100">
                        </div>
                    </label>
                </div>

                <div class="p-3.5 bg-blue-50 rounded-2xl border border-blue-200 text-[11px] text-blue-900 leading-relaxed">
                    <b>Otomatis setelah Approve:</b> PDF {{ $modalLabel }} langsung menampilkan <b>Nomor Surat resmi</b>, <b>Tanda Tangan Kepala</b>, <b>Stempel Lembaga</b>, dan <b>Barcode PDF417 Verifikasi</b>.@if($isSpecialModal) Status kehadiran pegawai yang ditugaskan juga otomatis menjadi <b>DL</b>.@endif
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-black rounded-xl cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-lg cursor-pointer">
                        ✅ Setujui &amp; Terbitkan ST
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
