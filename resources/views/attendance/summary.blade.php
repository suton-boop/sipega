<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-indigo-700 text-white">04. PRESENSI &bull; REKAPITULASI PRESENSI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Rekapitulasi Presensi Bulanan 📊</h2>
                <p class="text-xs text-gray-500 font-medium">Ringkasan total hari kerja, hadir, tugas luar, alpa, serta akumulasi TL dan PSW.</p>
            </div>
            <a href="{{ route('attendance.download_pdf', ['id' => $user->id, 'month' => $monthYear]) }}" class="px-4 py-2.5 bg-sipega-orange hover:bg-orange-600 text-white rounded-xl text-xs font-black transition">
                📥 Unduh PDF Rekap ({{ $user->name }})
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('attendance.summary') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex flex-wrap items-end gap-4">
                @if($isPrivileged)
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Pegawai</label>
                    <select name="user_id" class="rounded-xl border-gray-300 text-xs font-bold">
                        @foreach($allPegawai as $p)
                            <option value="{{ $p->id }}" {{ $p->id === $user->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Periode Bulan</label>
                    <input type="month" name="month" value="{{ $monthYear }}" class="rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Tampilkan Rekap</button>
            </form>

            <!-- Ringkasan KPI Individu -->
            <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Hari Kerja</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['total_working_days'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Hadir</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['total_present'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Tugas Luar (ST)</p>
                    <p class="text-2xl font-black text-blue-600 mt-1">{{ $summary['total_st'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Alpa</p>
                    <p class="text-2xl font-black text-rose-600 mt-1">{{ $summary['total_alpa'] }}</p>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Total TL</p>
                    <p class="text-2xl font-black text-amber-600 mt-1">{{ $summary['total_tl_minutes'] }} <span class="text-xs">m</span></p>
                </div>
                <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black text-gray-400 uppercase">Total PSW</p>
                    <p class="text-2xl font-black text-orange-600 mt-1">{{ $summary['total_psw_minutes'] }} <span class="text-xs">m</span></p>
                </div>
            </div>

            @if($isPrivileged && $satkerRecap->isNotEmpty())
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">Rekapitulasi Seluruh Pegawai ({{ \Carbon\Carbon::parse($monthYear . '-01')->translatedFormat('F Y') }})</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Nama Pegawai</th>
                                    <th class="px-5 py-3 text-center">Hadir</th>
                                    <th class="px-5 py-3 text-center">ST / DL</th>
                                    <th class="px-5 py-3 text-center">Alpa</th>
                                    <th class="px-5 py-3 text-center">TL (Menit)</th>
                                    <th class="px-5 py-3 text-center">PSW (Menit)</th>
                                    <th class="px-5 py-3 text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($satkerRecap as $item)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-5 py-3 font-bold text-sipega-navy">{{ $item['user']->name }}</td>
                                        <td class="px-5 py-3 text-center font-black text-emerald-600">{{ $item['summary']['total_present'] }}</td>
                                        <td class="px-5 py-3 text-center font-bold text-blue-600">{{ $item['summary']['total_st'] }}</td>
                                        <td class="px-5 py-3 text-center font-black text-rose-600">{{ $item['summary']['total_alpa'] }}</td>
                                        <td class="px-5 py-3 text-center font-semibold">{{ $item['summary']['total_tl_minutes'] }}</td>
                                        <td class="px-5 py-3 text-center font-semibold">{{ $item['summary']['total_psw_minutes'] }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <a href="{{ route('attendance.recap', ['id' => $item['user']->id, 'month' => $monthYear]) }}" class="text-sipega-orange font-black hover:underline">Laporan &rarr;</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
