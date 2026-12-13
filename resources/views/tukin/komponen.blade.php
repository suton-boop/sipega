<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-rose-600 text-white">06. TUNJANGAN KINERJA (TUKIN) &bull; KOMPONEN POTONGAN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Komponen Potongan & Plafon Tukin ⚖️</h2>
                <p class="text-xs text-gray-500 font-medium">Acuan persentase pengurangan ({{ $tukinRules['regulation_name'] }}) serta plafon tarif per kelas jabatan.</p>
            </div>
            @if($canManage)
                <a href="{{ route('settings.index') }}" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black hover:bg-slate-800 transition">
                    ⚙️ Ubah Parameter di Smart Pengaturan
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- 1. Komponen Potongan Kehadiran & Kinerja -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                    <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">⏱️ Potongan Keterlambatan (TL) & Pulang Cepat (PSW)</h3>
                    <div class="space-y-2 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 flex justify-between"><span>TL1 / PSW1 (1 - 30 menit)</span><strong class="text-rose-600">-{{ $tukinRules['tl1_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-slate-50 flex justify-between"><span>TL2 / PSW2 (31 - 60 menit)</span><strong class="text-rose-600">-{{ $tukinRules['tl2_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-slate-50 flex justify-between"><span>TL3 / PSW3 (61 - 90 menit)</span><strong class="text-rose-600">-{{ $tukinRules['tl3_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-slate-50 flex justify-between"><span>TL4 / PSW4 (91 - 120 menit)</span><strong class="text-rose-600">-{{ $tukinRules['tl4_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-slate-50 flex justify-between"><span>TL5 / PSW5 (&gt; 120 menit)</span><strong class="text-rose-600">-{{ $tukinRules['tl5_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-amber-50 flex justify-between"><span>Tidak Rekam Datang (TKD) / Pulang (TKP)</span><strong class="text-amber-700">-{{ $tukinRules['tkd_pct'] }}% / -{{ $tukinRules['tkp_pct'] }}%</strong></div>
                        <div class="p-3 rounded-xl bg-rose-50 flex justify-between"><span>Alpa (Tanpa Keterangan Sah) / Hari</span><strong class="text-rose-700">-{{ $tukinRules['alpa_pct'] }}%</strong></div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-5">
                    <div>
                        <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">🏆 Potongan Evaluasi Kinerja & PPh 21</h3>
                        <div class="space-y-2 text-xs">
                            <div class="p-3 rounded-xl bg-emerald-50 flex justify-between"><span>Predikat Baik / Sangat Baik</span><strong class="text-emerald-700">{{ $tukinRules['perf_baik_pct'] }}%</strong></div>
                            <div class="p-3 rounded-xl bg-amber-50 flex justify-between"><span>Predikat Cukup / Butuh Perbaikan</span><strong class="text-amber-700">-{{ $tukinRules['perf_cukup_pct'] }}%</strong></div>
                            <div class="p-3 rounded-xl bg-orange-50 flex justify-between"><span>Predikat Kurang</span><strong class="text-orange-700">-{{ $tukinRules['perf_kurang_pct'] }}%</strong></div>
                            <div class="p-3 rounded-xl bg-rose-50 flex justify-between"><span>Predikat Sangat Kurang</span><strong class="text-rose-700">-{{ $tukinRules['perf_sangat_kurang_pct'] }}%</strong></div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100">
                        <h4 class="text-xs font-black text-sipega-navy uppercase mb-2">Tarif Pajak PPh 21</h4>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="p-3 rounded-xl bg-slate-50">
                                <p class="text-[10px] text-gray-400 font-black">Golongan IV</p>
                                <p class="font-black text-sipega-navy">{{ $tukinRules['tax_gol_4'] }}%</p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50">
                                <p class="text-[10px] text-gray-400 font-black">Golongan III</p>
                                <p class="font-black text-sipega-navy">{{ $tukinRules['tax_gol_3'] }}%</p>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-50">
                                <p class="text-[10px] text-gray-400 font-black">Golongan I / II</p>
                                <p class="font-black text-sipega-navy">{{ $tukinRules['tax_gol_1_2'] }}%</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Rincian Potongan Pribadi Bulan Ini -->
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">Rincian Komponen Potongan Anda ({{ \Carbon\Carbon::parse($period . '-01')->translatedFormat('F Y') }})</h3>
                    <form method="GET" action="{{ route('tukin.komponen') }}">
                        <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-xs font-black">
                    </form>
                </div>
                @if(!empty($myTukin['data']['details']))
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Tanggal</th>
                                    <th class="px-4 py-2.5 text-left">Jenis Komponen</th>
                                    <th class="px-4 py-2.5 text-right">Persentase</th>
                                    <th class="px-4 py-2.5 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($myTukin['data']['details'] as $detail)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold">{{ \Carbon\Carbon::parse($detail['date'])->translatedFormat('d M Y') }}</td>
                                        <td class="px-4 py-2.5">{{ $detail['type'] }}</td>
                                        <td class="px-4 py-2.5 text-right font-black text-rose-600">-{{ number_format($detail['penalty_percent'], 2) }}%</td>
                                        <td class="px-4 py-2.5 text-right font-bold">-Rp {{ number_format($detail['amount'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-5 rounded-2xl bg-emerald-50 text-emerald-800 text-xs font-bold">
                        ⭐ Tidak terdapat komponen potongan pelanggaran pada periode ini.
                    </div>
                @endif
            </div>

            <!-- 3. Plafon Tarif Grade 1-17 -->
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">💰 Plafon Tarif Kelas Jabatan (Grade 1 - 17)</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
                    @foreach($rates as $grade => $amount)
                        <div class="p-3 rounded-xl bg-slate-50 border border-gray-100">
                            <span class="text-[10px] font-black text-gray-400 uppercase">Grade {{ $grade }}</span>
                            <p class="text-xs font-black text-sipega-navy mt-0.5">Rp {{ number_format($amount, 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
