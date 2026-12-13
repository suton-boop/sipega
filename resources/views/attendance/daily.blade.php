<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sky-600 text-white">04. PRESENSI &bull; PRESENSI HARIAN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Presensi Harian Pegawai ⏱️</h2>
                <p class="text-xs text-gray-500 font-medium">Pantau status kehadiran harian tanggal {{ $parsedDate->translatedFormat('l, d F Y') }}.</p>
            </div>
            <form method="GET" action="{{ route('attendance.daily') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-xs font-black">
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if($holiday)
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl text-xs font-bold text-amber-800">
                    📅 Hari Libur / Cuti Bersama: {{ $holiday->title ?? $holiday->description ?? 'Hari Non-Kerja' }}
                </div>
            @endif

            <!-- Kartu Status Presensi Saya -->
            <div class="bg-gradient-to-br from-sipega-navy to-slate-900 text-white p-6 sm:p-8 rounded-[2.5rem] shadow-xl grid grid-cols-1 md:grid-cols-4 gap-5 items-center">
                <div class="md:col-span-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-sipega-orange">Presensi Saya ({{ $parsedDate->translatedFormat('d F Y') }})</span>
                    <h3 class="text-2xl font-black mt-1">{{ $authUser->name }}</h3>
                    <p class="text-xs text-slate-300 mt-1">Status: <strong>{{ $myLog?->status ?: ($myLog?->check_in ? 'Hadir' : 'Belum Ada Catatan') }}</strong></p>
                </div>
                <div class="bg-white/10 p-4 rounded-2xl border border-white/10">
                    <p class="text-[10px] uppercase text-slate-300 font-black">Jam Datang</p>
                    <p class="text-2xl font-black mt-1">{{ $myLog?->check_in ?: '--:--' }}</p>
                    @if(($myLog?->tl_minutes ?? 0) > 0)
                        <p class="text-[11px] text-rose-300 font-bold mt-1">TL: {{ $myLog->tl_minutes }} menit</p>
                    @endif
                </div>
                <div class="bg-white/10 p-4 rounded-2xl border border-white/10">
                    <p class="text-[10px] uppercase text-slate-300 font-black">Jam Pulang</p>
                    <p class="text-2xl font-black mt-1">{{ $myLog?->check_out ?: '--:--' }}</p>
                    @if(($myLog?->psw_minutes ?? 0) > 0)
                        <p class="text-[11px] text-amber-300 font-bold mt-1">PSW: {{ $myLog->psw_minutes }} menit</p>
                    @endif
                </div>
            </div>

            <!-- Pintasan Cepat -->
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('attendance.log') }}" class="px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-slate-50">📋 Lihat Log Presensi</a>
                <a href="{{ route('attendance.index') }}" class="px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-slate-50">📸 Presensi Rapat / Kegiatan</a>
                <a href="{{ route('attendance.summary') }}" class="px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-slate-50">📊 Rekapitulasi Presensi</a>
                <a href="{{ route('attendance.recap') }}" class="px-4 py-2.5 bg-sipega-orange text-white rounded-xl text-xs font-black hover:bg-orange-600">📄 Laporan Harian (Log Presensi)</a>
            </div>

            @if($isPrivileged)
                <!-- Statistik Harian Satker -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Hadir</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['hadir'] }}</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Terlambat (TL)</p>
                        <p class="text-2xl font-black text-amber-600 mt-1">{{ $stats['tl'] }}</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Dinas Luar / ST</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $stats['dl'] }}</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Belum Ada Log</p>
                        <p class="text-2xl font-black text-rose-600 mt-1">{{ $stats['belum_rekam'] }}</p>
                    </div>
                </div>

                <!-- Tabel Harian Satker -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">Monitoring Kehadiran Pegawai ({{ $parsedDate->translatedFormat('d M Y') }})</h3>
                        <a href="{{ route('admin.attendance.manage') }}" class="text-xs font-bold text-sipega-orange hover:underline">Kelola Kehadiran &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Pegawai</th>
                                    <th class="px-5 py-3 text-left">Datang</th>
                                    <th class="px-5 py-3 text-left">Pulang</th>
                                    <th class="px-5 py-3 text-left">TL / PSW</th>
                                    <th class="px-5 py-3 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($dailyRows as $row)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <div class="font-bold text-sipega-navy">{{ $row['user']->name }}</div>
                                            <div class="text-[10px] text-gray-400">{{ $row['user']->nip ?: '-' }}</div>
                                        </td>
                                        <td class="px-5 py-3 font-bold">{{ $row['log']?->check_in ?: '-' }}</td>
                                        <td class="px-5 py-3 font-bold">{{ $row['log']?->check_out ?: '-' }}</td>
                                        <td class="px-5 py-3 text-gray-600">
                                            TL: {{ $row['log']?->tl_minutes ?? 0 }}m / PSW: {{ $row['log']?->psw_minutes ?? 0 }}m
                                        </td>
                                        <td class="px-5 py-3">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">{{ $row['status'] }}</span>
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
