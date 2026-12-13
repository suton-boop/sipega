<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-blue-700 text-white">06. TUNJANGAN KINERJA (TUKIN) &bull; REKAPITULASI TUKIN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Rekapitulasi Tunjangan Kinerja 📊</h2>
                <p class="text-xs text-gray-500 font-medium">{{ $canManage ? 'Rekapitulasi data Tukin seluruh pegawai berdasarkan periode.' : 'Rekapitulasi tahunan Tukin pribadi Anda.' }}</p>
            </div>
            @if($canManage)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('tukin.export', ['period' => $period]) }}" class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-xs font-black">Export Excel</a>
                    <a href="{{ route('tukin.download_recap', ['period' => $period]) }}" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black">PDF Rekap A3</a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if($canManage)
                <form method="GET" action="{{ route('tukin.rekapitulasi') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex flex-wrap items-end gap-4">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Periode</label>
                        <input type="month" name="period" value="{{ $period }}" class="rounded-xl border-gray-300 text-xs font-bold">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Cari Nama / NIP</label>
                        <input type="text" name="q" value="{{ $q }}" placeholder="Ketik nama atau NIP..." class="w-full rounded-xl border-gray-300 text-xs font-bold">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Filter</button>
                </form>

                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">Pegawai</th>
                                    <th class="px-4 py-3 text-center">Grade</th>
                                    <th class="px-4 py-3 text-right">Plafon</th>
                                    <th class="px-4 py-3 text-right">Potongan</th>
                                    <th class="px-4 py-3 text-right">Netto</th>
                                    <th class="px-4 py-3 text-right">Slip</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($calculations as $calc)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-sipega-navy">{{ $calc->name }}</div>
                                            <div class="text-[10px] text-gray-400">{{ $calc->nip }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-center font-black">{{ $calc->grade }}</td>
                                        <td class="px-4 py-3 text-right">Rp {{ number_format($calc->base_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-rose-600 font-bold">-Rp {{ number_format($calc->total_deduction, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-emerald-700 font-black">Rp {{ number_format($calc->netto_amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('tukin.download_slip', ['id' => $calc->user_id, 'period' => $period]) }}" class="text-sipega-orange font-black hover:underline">PDF</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-10 text-center text-gray-400">Belum ada data rekapitulasi untuk periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <form method="GET" action="{{ route('tukin.rekapitulasi') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex items-end gap-4">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Tahun</label>
                        <input type="number" name="year" value="{{ $year }}" min="2020" max="2099" class="rounded-xl border-gray-300 text-xs font-bold w-28">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Tampilkan Tahun</button>
                </form>

                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">Bulan</th>
                                    <th class="px-4 py-3 text-right">Plafon</th>
                                    <th class="px-4 py-3 text-right">Potongan</th>
                                    <th class="px-4 py-3 text-right">Netto</th>
                                    <th class="px-4 py-3 text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $pKey = sprintf('%s-%02d', $year, $m);
                                        $rec = $yearlyRecords->get($pKey);
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-sipega-navy">{{ \Carbon\Carbon::parse($pKey . '-01')->translatedFormat('F Y') }}</td>
                                        <td class="px-4 py-3 text-right">{{ $rec ? 'Rp ' . number_format($rec->base_amount, 0, ',', '.') : '-' }}</td>
                                        <td class="px-4 py-3 text-right text-rose-600">{{ $rec ? '-Rp ' . number_format($rec->total_deduction, 0, ',', '.') : '-' }}</td>
                                        <td class="px-4 py-3 text-right font-black text-emerald-700">{{ $rec ? 'Rp ' . number_format($rec->netto_amount, 0, ',', '.') : '-' }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('tukin.pegawai', ['month' => $pKey]) }}" class="text-sipega-orange font-black hover:underline">Lihat</a>
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
