<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">KINERJA &bull; PERFORMA DARI HARI KE HARI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Nilai Performa dari Hari ke Hari 📈</h2>
                <p class="text-xs text-gray-500 font-medium">Pantau perkembangan skor harian dan akumulasi rata-rata berjalan untuk <strong>{{ $user->name }}</strong> ({{ $timeline['period_label'] }}).</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50">&larr; Dashboard</a>
                @if($isPrivileged)
                    <a href="{{ route('performance.recap') }}" class="px-4 py-2 bg-sipega-orange text-white rounded-xl text-xs font-black hover:bg-orange-600">Raport Capaian &rarr;</a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Filter -->
            <form method="GET" action="{{ route('performance.daily') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex flex-wrap items-end gap-4">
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
                    <input type="month" name="month" value="{{ $timeline['period'] }}" class="rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Tampilkan</button>
            </form>

            <!-- Ringkasan Periode -->
            @php
                $sum = $timeline['summary'];
                $wl = $sum['workload'] ?? ['dl_days' => 0, 'meetings_attended' => 0, 'piket_days' => 0, 'dense_agenda_days' => 0, 'alpa_days' => 0, 'applied_bonus' => 0];
                $badgeCls = match($sum['color']) {
                    'Biru' => 'bg-blue-600 text-white',
                    'Hijau' => 'bg-emerald-600 text-white',
                    'Kuning' => 'bg-amber-500 text-white',
                    default => 'bg-rose-600 text-white',
                };
            @endphp
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-sipega-navy text-white p-5 rounded-2xl shadow-md">
                    <p class="text-[10px] font-black uppercase text-sipega-orange">Skor Akumulasi</p>
                    <p class="text-3xl font-black mt-1">{{ number_format($sum['score'], 1) }}</p>
                    @if(($sum['workload_bonus'] ?? 0) > 0)
                        <p class="text-[10px] text-blue-200 font-bold mt-0.5">Dasar {{ number_format($sum['base_score'] ?? $sum['score'], 1) }} + Beban Kerja {{ number_format($sum['workload_bonus'], 1) }} (maks 100)</p>
                    @endif
                    <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ $badgeCls }}">{{ $sum['color'] }} &bull; {{ $sum['predicate'] }}</span>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Rata-rata Absensi</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ number_format($sum['breakdown']['attendance'], 1) }} <span class="text-xs text-gray-400">/ 40</span></p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Rata-rata Agenda</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ number_format($sum['breakdown']['agenda'], 1) }} <span class="text-xs text-gray-400">/ 30</span></p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Rata-rata Tugas</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ number_format($sum['breakdown']['task'], 1) }} <span class="text-xs text-gray-400">/ 30</span></p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Hari Kerja Terhitung</p>
                    <p class="text-2xl font-black text-emerald-600 mt-1">{{ $sum['evaluated_days'] ?? count($timeline['days']) }} <span class="text-xs text-gray-400">Hari</span></p>
                </div>
            </div>

            <!-- Panel Transparansi Keadilan & Beban Kerja -->
            <div class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wider text-sipega-orange">Indikator Beban Kerja &amp; Keadilan Periode Ini</p>
                    <p class="text-xs text-gray-500 mt-0.5">Pegawai dengan penugasan DL, rapat, piket, atau agenda padat memperoleh kredit penyeimbang hingga +5,0 poin (selama kehadiran terjaga).</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-black">
                    <span class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-800 border border-blue-100">🚗 DL Terpenuhi: {{ $wl['dl_days'] ?? 0 }} hari</span>
                    <span class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-100">📅 Rapat Dihadiri: {{ $wl['meetings_attended'] ?? 0 }}x</span>
                    <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-100">🛡️ Piket / Agenda Padat: {{ ($wl['piket_days'] ?? 0) + ($wl['dense_agenda_days'] ?? 0) }} hari</span>
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-100">⚖️ Kredit Beban Kerja: +{{ number_format($wl['applied_bonus'] ?? 0, 1) }}</span>
                </div>
            </div>

            <!-- Grafik Batang Tren Harian -->
            @if(!empty($timeline['chart_days']))
            <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">Grafik Skor Harian ({{ $timeline['period_label'] }})</h3>
                <div class="flex items-end gap-2 overflow-x-auto pb-2 h-44">
                    @foreach($timeline['chart_days'] as $cd)
                        @php
                            $barClr = match($cd['daily_color']) {
                                'Biru' => 'bg-blue-600',
                                'Hijau' => 'bg-emerald-500',
                                'Kuning' => 'bg-amber-400',
                                default => 'bg-rose-500',
                            };
                        @endphp
                        <div class="flex flex-col items-center min-w-[36px] flex-1 h-full justify-end group" title="{{ $cd['date_label'] }}: {{ $cd['daily_score'] }} ({{ $cd['note'] }})">
                            <span class="text-[10px] font-black text-gray-600 mb-1">{{ number_format($cd['daily_score'], 0) }}</span>
                            <div class="w-full max-w-[28px] rounded-t-lg {{ $barClr }} transition-all" style="height: {{ max(6, min(100, $cd['daily_score'])) }}%;"></div>
                            <span class="text-[9px] font-bold text-gray-400 mt-1.5">{{ \Carbon\Carbon::parse($cd['date'])->format('d') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Tabel Rincian Dari Hari ke Hari -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">Rincian Nilai Performa Harian &amp; Akumulasi Berjalan</h3>
                    <span class="text-xs font-bold text-gray-400">{{ count($timeline['days']) }} hari kerja</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-center">Absensi (/40)</th>
                                <th class="px-4 py-3 text-center">Agenda (/30)</th>
                                <th class="px-4 py-3 text-center">Tugas (/30)</th>
                                <th class="px-4 py-3 text-center">Skor Hari Ini</th>
                                <th class="px-4 py-3 text-center">Akumulasi s.d. Hari Ini</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($timeline['days'] as $row)
                                @php
                                    $dBadge = match($row['daily_color']) {
                                        'Biru' => 'bg-blue-100 text-blue-800',
                                        'Hijau' => 'bg-emerald-100 text-emerald-800',
                                        'Kuning' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-rose-100 text-rose-800',
                                    };
                                    $rBadge = match($row['running_color']) {
                                        'Biru' => 'bg-blue-600 text-white',
                                        'Hijau' => 'bg-emerald-600 text-white',
                                        'Kuning' => 'bg-amber-500 text-white',
                                        default => 'bg-rose-600 text-white',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-bold text-sipega-navy whitespace-nowrap">{{ $row['date_label'] }}</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ number_format($row['attendance'], 1) }}</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ number_format($row['agenda'], 1) }}</td>
                                    <td class="px-4 py-3 text-center font-bold">{{ number_format($row['task'], 1) }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $dBadge }}">
                                            {{ number_format($row['daily_score'], 1) }} ({{ $row['daily_color'] }})
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $rBadge }}">
                                            {{ number_format($row['running_score'], 1) }} ({{ $row['running_color'] }})
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">
                                        {{ $row['note'] }}
                                        @if(!$row['is_counted'])
                                            <span class="text-[10px] text-gray-400 italic">(belum ada aktivitas unit)</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada hari kerja yang tercatat pada bulan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
