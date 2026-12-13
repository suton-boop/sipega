<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sky-700 text-white">04. PRESENSI &bull; LOG PRESENSI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Log Presensi Elektronik 📋</h2>
                <p class="text-xs text-gray-500 font-medium">Riwayat kronologis rekam kehadiran datang/pulang, menit keterlambatan (TL), dan pulang cepat (PSW).</p>
            </div>
            <a href="{{ route('attendance.recap', ['id' => $user->id, 'month' => $monthYear]) }}" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black hover:bg-slate-800 transition">
                Buka Laporan Harian &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('attendance.log') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex flex-wrap items-end gap-4">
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
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Bulan</label>
                    <input type="month" name="month" value="{{ $monthYear }}" class="rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Filter Kondisi</label>
                    <select name="status" class="rounded-xl border-gray-300 text-xs font-bold">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Log</option>
                        <option value="tl" {{ $statusFilter === 'tl' ? 'selected' : '' }}>Terlambat (TL &gt; 0)</option>
                        <option value="psw" {{ $statusFilter === 'psw' ? 'selected' : '' }}>Pulang Cepat (PSW &gt; 0)</option>
                        <option value="Hadir" {{ $statusFilter === 'Hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="DL" {{ $statusFilter === 'DL' ? 'selected' : '' }}>Dinas Luar (DL)</option>
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Tampilkan</button>
            </form>

            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">Catatan Log: {{ $user->name }}</h3>
                    <span class="text-xs font-bold text-gray-400">{{ $logs->count() }} entri</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left">Tanggal</th>
                                <th class="px-5 py-3 text-left">Datang</th>
                                <th class="px-5 py-3 text-left">Pulang</th>
                                <th class="px-5 py-3 text-left">TL (Menit)</th>
                                <th class="px-5 py-3 text-left">PSW (Menit)</th>
                                <th class="px-5 py-3 text-left">Status</th>
                                <th class="px-5 py-3 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($logs as $log)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-sipega-navy">
                                        {{ \Carbon\Carbon::parse($log->date)->translatedFormat('l, d M Y') }}
                                    </td>
                                    <td class="px-5 py-3 font-bold">{{ $log->check_in ?: '-' }}</td>
                                    <td class="px-5 py-3 font-bold">{{ $log->check_out ?: '-' }}</td>
                                    <td class="px-5 py-3 {{ ($log->tl_minutes ?? 0) > 0 ? 'text-rose-600 font-black' : 'text-gray-400' }}">{{ $log->tl_minutes ?? 0 }}</td>
                                    <td class="px-5 py-3 {{ ($log->psw_minutes ?? 0) > 0 ? 'text-amber-600 font-black' : 'text-gray-400' }}">{{ $log->psw_minutes ?? 0 }}</td>
                                    <td class="px-5 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">{{ $log->status ?: 'Hadir' }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-gray-500">{{ $log->notes ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-gray-400">Belum ada log presensi pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
