<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-orange text-white">06. TUNJANGAN KINERJA (TUKIN) &bull; LAPORAN TUKIN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Pusat Laporan & Cetak Slip Tukin 📄</h2>
                <p class="text-xs text-gray-500 font-medium">Unduh slip Tukin resmi, daftar pembayaran, dan lampiran rekapitulasi keuangan.</p>
            </div>
            <form method="GET" action="{{ route('tukin.laporan') }}" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-xs font-black">
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $periodLabel = \Carbon\Carbon::parse($period . '-01')->translatedFormat('F Y');
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Slip Tukin Pribadi -->
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex flex-col justify-between">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $isApproved ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $isApproved ? '✓ Approved Final' : '⏳ Menunggu Approve Final' }}
                        </span>
                        <h3 class="text-lg font-black text-sipega-navy mt-3">Slip Tukin Resmi ({{ $periodLabel }})</h3>
                        <p class="text-xs text-gray-500 mt-1">Dokumen slip penerimaan tunjangan kinerja individu dalam format PDF.</p>
                    </div>
                    <div class="mt-6">
                        @if($isApproved || $canManage)
                            <a href="{{ route('tukin.download_slip', ['period' => $period]) }}" target="_blank" class="inline-flex items-center justify-center w-full py-3 px-5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow transition">
                                📥 {{ $isApproved ? 'Unduh Slip Tukin Resmi (PDF)' : 'Pratinjau Slip Draft (Admin)' }}
                            </a>
                        @else
                            <button type="button" disabled class="w-full py-3 px-5 bg-gray-200 text-gray-500 text-xs font-black rounded-xl cursor-not-allowed">
                                🔒 Menunggu Approve Final Admin / Kepegawaian
                            </button>
                        @endif
                    </div>
                </div>

                @if($canManage)
                <!-- Laporan Keuangan & Rekap Satker -->
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-3">
                    <h3 class="text-lg font-black text-sipega-navy">Laporan Keuangan Satker ({{ $periodLabel }})</h3>
                    <p class="text-xs text-gray-500">Unduh berkas resmi untuk pengajuan pembayaran dan pertanggungjawaban keuangan.</p>
                    <div class="space-y-2.5 pt-2">
                        <a href="{{ route('tukin.export', ['period' => $period]) }}" class="flex items-center justify-between p-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-900 text-xs font-black transition">
                            <span>📊 Export Daftar Pembayaran Tukin (Excel)</span>
                            <span>.XLSX &rarr;</span>
                        </a>
                        <a href="{{ route('tukin.download_payment_list', ['period' => $period]) }}" target="_blank" class="flex items-center justify-between p-3.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-900 text-xs font-black transition">
                            <span>🖨️ Cetak PDF Daftar Pembayaran (Landscape)</span>
                            <span>.PDF &rarr;</span>
                        </a>
                        <a href="{{ route('tukin.download_recap', ['period' => $period]) }}" target="_blank" class="flex items-center justify-between p-3.5 rounded-xl bg-purple-50 hover:bg-purple-100 text-purple-900 text-xs font-black transition">
                            <span>📑 Cetak PDF Rekap Detail Keuangan (A3)</span>
                            <span>.PDF &rarr;</span>
                        </a>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
