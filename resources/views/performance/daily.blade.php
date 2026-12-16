<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex items-center gap-3.5">
                @if($user->profile_photo_url)
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" style="width: 48px; height: 48px; border-radius: 14px; object-fit: cover; border: 2px solid #cbd5e1; flex-shrink: 0;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none; width: 48px; height: 48px; border-radius: 14px; background: #0f1e38; color: #fff; align-items: center; justify-content: center; font-weight: 900; font-size: 16px; flex-shrink: 0;">{{ $user->initials }}</div>
                @else
                    <div style="width: 48px; height: 48px; border-radius: 14px; background: #0f1e38; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 16px; flex-shrink: 0;">
                        {{ $user->initials }}
                    </div>
                @endif
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">KINERJA &bull; PERFORMA DARI HARI KE HARI</span>
                    <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Nilai Performa dari Hari ke Hari 📈</h2>
                    <p class="text-xs text-gray-500 font-medium">Pantau perkembangan skor harian dan akumulasi rata-rata berjalan untuk <strong>{{ $user->name }}</strong> ({{ $timeline['period_label'] }}).</p>
                </div>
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

            <!-- Grafik Batang Skor Harian & Grafik Garis Tren Akumulasi -->
            @if(!empty($timeline['chart_days']))
            @php
                $chartDays = $timeline['chart_days'];
                $barPlotHeightPx = 150;
                $svgW = max(560, count($chartDays) * 44);
                $svgH = 160;
                $padL = 34;
                $padR = 16;
                $padT = 18;
                $padB = 26;
                $plotW = $svgW - $padL - $padR;
                $plotH = $svgH - $padT - $padB;
                $totalPts = count($chartDays);

                $svgPoints = [];
                foreach ($chartDays as $idx => $cd) {
                    $x = $totalPts > 1
                        ? $padL + ($idx / ($totalPts - 1)) * $plotW
                        : $padL + ($plotW / 2);
                    $val = max(0, min(100, (float) $cd['running_score']));
                    $y = $padT + ((100 - $val) / 100) * $plotH;
                    $svgPoints[] = [
                        'x' => round($x, 1),
                        'y' => round($y, 1),
                        'val' => $val,
                        'day' => \Carbon\Carbon::parse($cd['date'])->format('d'),
                        'label' => $cd['date_label'],
                        'color' => $cd['running_color'],
                    ];
                }

                $linePath = implode(' ', array_map(
                    fn ($i, $p) => ($i === 0 ? 'M' : 'L') . $p['x'] . ',' . $p['y'],
                    array_keys($svgPoints),
                    $svgPoints
                ));
                $areaPath = $linePath;
                if (!empty($svgPoints)) {
                    $firstX = $svgPoints[0]['x'];
                    $lastX = $svgPoints[count($svgPoints) - 1]['x'];
                    $bottomY = $padT + $plotH;
                    $areaPath .= " L{$lastX},{$bottomY} L{$firstX},{$bottomY} Z";
                }
            @endphp
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- 1. Grafik Batang Skor Harian (Dengan Garis Ambang & Rincian Hover) -->
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="text-sm font-black text-sipega-navy uppercase">Grafik Batang Skor Harian ({{ $timeline['period_label'] }})</h3>
                            <p class="text-[11px] text-gray-400 font-medium">Arahkan kursor ke batang untuk melihat rincian Absensi, Agenda, dan Tugas.</p>
                        </div>
                        <div class="flex items-center gap-2 text-[10px] font-bold text-gray-500">
                            <span class="inline-flex items-center gap-1"><span style="width:8px;height:8px;border-radius:9999px;background:#2563eb;display:inline-block;"></span>Biru</span>
                            <span class="inline-flex items-center gap-1"><span style="width:8px;height:8px;border-radius:9999px;background:#10b981;display:inline-block;"></span>Hijau</span>
                            <span class="inline-flex items-center gap-1"><span style="width:8px;height:8px;border-radius:9999px;background:#f59e0b;display:inline-block;"></span>Kuning</span>
                            <span class="inline-flex items-center gap-1"><span style="width:8px;height:8px;border-radius:9999px;background:#ef4444;display:inline-block;"></span>Merah</span>
                        </div>
                    </div>

                    <div class="relative overflow-x-auto pb-1">
                        <div class="relative flex items-end gap-2 pt-5 pb-2 px-2 rounded-2xl border border-slate-100" style="min-width: {{ max(420, count($chartDays) * 42) }}px; height: 215px; background: linear-gradient(to top, #f8fafc 0%, #ffffff 100%);">
                            <!-- Garis Referensi Ambang 90 (Biru) & 76 (Hijau) -->
                            <div style="position:absolute; left:8px; right:8px; bottom: {{ 34 + (0.90 * $barPlotHeightPx) }}px; border-top: 1px dashed rgba(37,99,235,0.28); pointer-events:none;">
                                <span style="position:absolute; right:4px; top:-14px; font-size:9px; font-weight:800; color:#2563eb; background:rgba(255,255,255,0.85); padding:0 4px;">90</span>
                            </div>
                            <div style="position:absolute; left:8px; right:8px; bottom: {{ 34 + (0.76 * $barPlotHeightPx) }}px; border-top: 1px dashed rgba(16,185,129,0.28); pointer-events:none;">
                                <span style="position:absolute; right:4px; top:-14px; font-size:9px; font-weight:800; color:#059669; background:rgba(255,255,255,0.85); padding:0 4px;">76</span>
                            </div>

                            @foreach($chartDays as $cd)
                                @php
                                    $scoreVal = max(0, min(100, (float) $cd['daily_score']));
                                    $barPx = (int) round((max(6, $scoreVal) / 100) * $barPlotHeightPx);
                                    $barHex = match($cd['daily_color']) {
                                        'Biru' => 'linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%)',
                                        'Hijau' => 'linear-gradient(180deg, #34d399 0%, #059669 100%)',
                                        'Kuning' => 'linear-gradient(180deg, #fbbf24 0%, #d97706 100%)',
                                        default => 'linear-gradient(180deg, #f87171 0%, #dc2626 100%)',
                                    };
                                    $tooltip = "{$cd['date_label']} | Skor: {$cd['daily_score']} ({$cd['daily_color']}) | Absen: {$cd['attendance']}/40, Agenda: {$cd['agenda']}/30, Tugas: {$cd['task']}/30 | {$cd['note']}";
                                @endphp
                                <div class="flex flex-col items-center justify-end flex-1" style="min-width: 34px; height: 100%;" title="{{ $tooltip }}">
                                    <span style="font-size:10px; font-weight:800; color:#334155; margin-bottom:4px; line-height:1;">{{ number_format($cd['daily_score'], 0) }}</span>
                                    <div style="width:24px; height: {{ $barPx }}px; background: {{ $barHex }}; border-radius: 7px 7px 3px 3px; box-shadow: 0 2px 6px rgba(15,23,42,0.10); transition: transform 0.2s;" onmouseover="this.style.transform='scaleY(1.03)'" onmouseout="this.style.transform='scaleY(1)'"></div>
                                    <div class="flex items-center gap-0.5 mt-1.5" style="height: 16px;">
                                        <span style="font-size:9px; font-weight:700; color:#64748b;">{{ \Carbon\Carbon::parse($cd['date'])->format('d') }}</span>
                                        @if(!empty($cd['is_dl']))
                                            <span style="font-size:9px;" title="Dinas Luar">🚗</span>
                                        @elseif(($cd['meetings_attended'] ?? 0) > 0)
                                            <span style="font-size:9px;" title="Hadir Rapat">📅</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Grafik Garis Tren Akumulasi Berjalan & Proporsi Bobot -->
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div>
                            <h3 class="text-sm font-black text-sipega-navy uppercase">Tren Akumulasi Berjalan ({{ $timeline['period_label'] }})</h3>
                            <p class="text-[11px] text-gray-400 font-medium">Perkembangan rata-rata kumulatif skor dari awal bulan hingga hari terakhir.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black {{ $badgeCls }}">
                            Akhir: {{ number_format($sum['score'], 1) }}
                        </span>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-slate-100 bg-slate-50/50 p-2">
                        <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" style="width: 100%; min-width: {{ min($svgW, 420) }}px; height: 175px; display: block;">
                            <defs>
                                <linearGradient id="sipegaTrendArea" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#2563eb" stop-opacity="0.25" />
                                    <stop offset="100%" stop-color="#2563eb" stop-opacity="0.02" />
                                </linearGradient>
                            </defs>

                            @foreach([100, 90, 76, 61] as $tick)
                                @php $ty = round($padT + ((100 - $tick) / 100) * $plotH, 1); @endphp
                                <line x1="{{ $padL }}" y1="{{ $ty }}" x2="{{ $svgW - $padR }}" y2="{{ $ty }}" stroke="{{ $tick === 90 ? '#93c5fd' : ($tick === 76 ? '#6ee7b7' : '#e2e8f0') }}" stroke-width="1" stroke-dasharray="{{ $tick === 100 ? '' : '4 3' }}" />
                                <text x="{{ $padL - 6 }}" y="{{ $ty + 3 }}" text-anchor="end" font-size="9" font-weight="700" fill="#94a3b8">{{ $tick }}</text>
                            @endforeach

                            @if(count($svgPoints) > 1)
                                <path d="{{ $areaPath }}" fill="url(#sipegaTrendArea)" />
                                <path d="{{ $linePath }}" fill="none" stroke="#1d4ed8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                            @endif

                            @foreach($svgPoints as $pt)
                                @php
                                    $dotHex = match($pt['color']) {
                                        'Biru' => '#2563eb',
                                        'Hijau' => '#10b981',
                                        'Kuning' => '#f59e0b',
                                        default => '#ef4444',
                                    };
                                @endphp
                                <g>
                                    <title>{{ $pt['label'] }}: Akumulasi {{ number_format($pt['val'], 1) }} ({{ $pt['color'] }})</title>
                                    <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4" fill="#ffffff" stroke="{{ $dotHex }}" stroke-width="2.5" />
                                    <text x="{{ $pt['x'] }}" y="{{ max(11, $pt['y'] - 8) }}" text-anchor="middle" font-size="9" font-weight="800" fill="#1e293b">{{ number_format($pt['val'], 0) }}</text>
                                    <text x="{{ $pt['x'] }}" y="{{ $svgH - 6 }}" text-anchor="middle" font-size="9" font-weight="700" fill="#64748b">{{ $pt['day'] }}</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>

                    <!-- Bar Proporsi Komponen Periode -->
                    <div class="grid grid-cols-3 gap-3 mt-4">
                        @php
                            $attPct = min(100, round(($sum['breakdown']['attendance'] / 40) * 100, 1));
                            $agPct = min(100, round(($sum['breakdown']['agenda'] / 30) * 100, 1));
                            $tkPct = min(100, round(($sum['breakdown']['task'] / 30) * 100, 1));
                        @endphp
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex justify-between text-[10px] font-black text-slate-600 mb-1">
                                <span>Absensi</span><span>{{ $attPct }}%</span>
                            </div>
                            <div style="height:6px; background:#e2e8f0; border-radius:9999px; overflow:hidden;">
                                <div style="width:{{ $attPct }}%; height:100%; background:#2563eb;"></div>
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex justify-between text-[10px] font-black text-slate-600 mb-1">
                                <span>Agenda</span><span>{{ $agPct }}%</span>
                            </div>
                            <div style="height:6px; background:#e2e8f0; border-radius:9999px; overflow:hidden;">
                                <div style="width:{{ $agPct }}%; height:100%; background:#10b981;"></div>
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex justify-between text-[10px] font-black text-slate-600 mb-1">
                                <span>Tugas/DL/Rapat</span><span>{{ $tkPct }}%</span>
                            </div>
                            <div style="height:6px; background:#e2e8f0; border-radius:9999px; overflow:hidden;">
                                <div style="width:{{ $tkPct }}%; height:100%; background:#f59e0b;"></div>
                            </div>
                        </div>
                    </div>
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
