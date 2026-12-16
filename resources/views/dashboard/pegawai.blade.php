<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('profile.edit') }}" class="relative group shrink-0" title="Klik untuk ubah foto profil">
                    @if($user->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" style="width: 52px; height: 52px; border-radius: 9999px; object-fit: cover; border: 2px solid #0f1e38; box-shadow: 0 4px 12px rgba(15,30,56,0.16);" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div style="display: none; width: 52px; height: 52px; border-radius: 9999px; background: linear-gradient(135deg, #0f1e38, #1d4ed8); color: #fff; align-items: center; justify-content: center; font-weight: 900; font-size: 18px; border: 2px solid #ffffff; box-shadow: 0 4px 12px rgba(15,30,56,0.16);">{{ $user->initials }}</div>
                    @else
                        <div style="width: 52px; height: 52px; border-radius: 9999px; background: linear-gradient(135deg, #0f1e38, #1d4ed8); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 18px; border: 2px solid #ffffff; box-shadow: 0 4px 12px rgba(15,30,56,0.16);">
                            {{ $user->initials }}
                        </div>
                    @endif
                </a>
                <div>
                    <h2 class="font-semibold text-xl text-sipega-navy leading-tight font-sans tracking-wide">
                        {{ __('Halo Pegawai, ') }} <span class="text-sipega-orange">{{ $user->name }}</span> 👋
                    </h2>
                    <p class="text-xs text-gray-500 font-medium mt-0.5">
                        {{ $user->position ?? 'Pegawai BPMP Kaltim' }}@if($user->nip) &bull; NIP {{ $user->nip }}@endif
                    </p>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-sipega-navy text-sipega-navy hover:text-white rounded-xl text-[11px] font-black transition self-start sm:self-auto">
                <span>📷</span>
                <span>{{ $user->profile_photo_url ? 'Ubah Foto Profil' : 'Pasang Foto Profil' }}</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-8">

            <!-- 1. Skor Performa & Warna Pribadi (Visibility Refinement) -->
            @php
                $perfData = $user->performance_breakdown ?? ['breakdown' => ['attendance' => 0, 'agenda' => 0, 'task' => 0]];
                $breakdown = $perfData['breakdown'] ?? ['attendance' => 0, 'agenda' => 0, 'task' => 0];
                $displayScore = (float) ($user->performance_score ?? $perfData['score'] ?? 0);
                
                $perfColor = $user->performance_color ?? ($perfData['color'] ?? 'Merah');
                $statusColor = 'red'; $label = 'Perlu Pembinaan'; $icon = '⚠️';

                if ($perfColor == 'Biru') { $statusColor = 'blue'; $label = 'Sangat Baik'; $icon = '💎'; }
                elseif ($perfColor == 'Hijau') { $statusColor = 'green'; $label = 'Disiplin / Baik'; $icon = '✅'; }
                elseif ($perfColor == 'Kuning') { $statusColor = 'yellow'; $label = 'Cukup / Perlu Perhatian'; $icon = '🔔'; }
                
                $colorClasses = [
                    'blue' => ['bg' => 'bg-blue-600', 'text' => 'text-blue-600', 'light' => 'bg-blue-50', 'border' => 'border-blue-200'],
                    'red' => ['bg' => 'bg-red-600', 'text' => 'text-red-600', 'light' => 'bg-red-50', 'border' => 'border-red-200'],
                    'yellow' => ['bg' => 'bg-yellow-500', 'text' => 'text-yellow-600', 'light' => 'bg-yellow-50', 'border' => 'border-yellow-200'],
                    'green' => ['bg' => 'bg-green-600', 'text' => 'text-green-600', 'light' => 'bg-green-50', 'border' => 'border-green-200'],
                ][$statusColor];
            @endphp
            
            <div class="relative group">
                <div class="absolute -inset-1 bg-gray-200 rounded-[3rem] blur opacity-25 group-hover:opacity-40 transition"></div>
                
                <div class="relative bg-white shadow-2xl sm:rounded-[3rem] overflow-hidden border border-gray-100">
                    <div class="p-8 md:p-12">
                        <div class="flex flex-col md:flex-row items-center gap-10">
                            <!-- Left: Massive Circular Score -->
                            <div class="relative flex-shrink-0">
                                <svg class="w-48 h-48 transform -rotate-90">
                                    <circle cx="96" cy="96" r="88" stroke="currentColor" stroke-width="12" fill="transparent" class="text-gray-100" />
                                    <circle cx="96" cy="96" r="88" stroke="currentColor" stroke-width="12" fill="transparent" 
                                        stroke-dasharray="{{ 552.92 }}" 
                                        stroke-dashoffset="{{ 552.92 * (1 - min(100, max(0, $displayScore))/100) }}" 
                                        class="{{ $colorClasses['text'] }} transition-all duration-1000 ease-out" />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-5xl font-black text-sipega-navy">{{ number_format($displayScore, 1) }}</span>
                                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Skor Akhir</span>
                                </div>
                            </div>

                            <!-- Middle: Details & Breakdown -->
                            <div class="flex-grow text-center md:text-left">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                                    <div class="inline-flex items-center gap-2 {{ $colorClasses['light'] }} {{ $colorClasses['text'] }} px-4 py-2 rounded-full border {{ $colorClasses['border'] }} self-center md:self-auto">
                                         <span class="text-lg">{{ $icon }}</span>
                                         <span class="text-xs font-black uppercase tracking-widest">{{ $perfColor }}: {{ $label }}</span>
                                    </div>
                                    <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2.5 self-center sm:self-auto bg-slate-50 hover:bg-slate-100 border border-gray-200/80 px-3 py-1.5 rounded-2xl transition">
                                        @if($user->profile_photo_url)
                                            <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" style="width: 34px; height: 34px; border-radius: 10px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <span style="display: none; width: 34px; height: 34px; border-radius: 10px; background: #0f1e38; color: #fff; align-items: center; justify-content: center; font-weight: 900; font-size: 12px;">{{ $user->initials }}</span>
                                        @else
                                            <span style="width: 34px; height: 34px; border-radius: 10px; background: #0f1e38; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 12px;">{{ $user->initials }}</span>
                                        @endif
                                        <div class="text-left leading-tight">
                                            <span class="block text-[11px] font-black text-sipega-navy">{{ $user->name }}</span>
                                            <span class="block text-[9px] font-bold text-gray-400">{{ $user->gugus_mutu ?? ($user->position ?? 'Profil Pegawai') }}</span>
                                        </div>
                                    </a>
                                </div>
                                <h3 class="text-3xl font-black text-sipega-navy mb-6 leading-tight">Analisis Performa<br><span class="text-gray-400 text-lg font-bold italic tracking-normal">Berdasarkan SIPEGA Weighted Point System</span></h3>

                                <!-- Breakdown Grid -->
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="bg-gray-50 p-4 rounded-3xl border border-gray-100">
                                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Absensi</p>
                                        <p class="text-xl font-black text-sipega-navy">{{ $breakdown['attendance'] }}<span class="text-[10px] text-gray-300">/40</span></p>
                                    </div>
                                    <div class="bg-gray-50 p-4 rounded-3xl border border-gray-100">
                                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Agenda</p>
                                        <p class="text-xl font-black text-sipega-navy">{{ $breakdown['agenda'] }}<span class="text-[10px] text-gray-300">/30</span></p>
                                    </div>
                                    <div class="bg-gray-50 p-4 rounded-3xl border border-gray-100">
                                        <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-1">Penugasan</p>
                                        <p class="text-xl font-black text-sipega-navy">{{ $breakdown['task'] }}<span class="text-[10px] text-gray-300">/30</span></p>
                                    </div>
                                </div>
                                @php $wlSummary = $perfData['workload'] ?? []; @endphp
                                @if(!empty($wlSummary) && (($wlSummary['dl_days'] ?? 0) > 0 || ($wlSummary['meetings_attended'] ?? 0) > 0 || ($wlSummary['applied_bonus'] ?? 0) > 0))
                                    <div class="mt-3 flex flex-wrap items-center justify-center md:justify-start gap-2 text-[10px] font-bold text-slate-600">
                                        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100">🚗 DL: {{ $wlSummary['dl_days'] ?? 0 }} hari</span>
                                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">📅 Rapat: {{ $wlSummary['meetings_attended'] ?? 0 }}x</span>
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">⚖️ Kredit Beban Kerja: +{{ number_format($wlSummary['applied_bonus'] ?? 0, 1) }}</span>
                                    </div>
                                @endif
                                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Update Terakhir: {{ now('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
                                    <a href="{{ route('performance.daily') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-sipega-navy hover:bg-sipega-orange text-white text-[10px] font-black uppercase tracking-wider rounded-xl transition">
                                        <span>📈 Nilai Dari Hari ke Hari</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1.1. INFORMASI STATUS PERFORMA HARI INI & GRAFIK MINI TREN HARIAN -->
            @php
                $todayPerf = $todayPerformance ?? ['score' => 0, 'color' => 'Kuning', 'is_holiday' => false, 'breakdown' => ['attendance' => 0, 'agenda' => 0, 'task' => 0]];
                $todayBreakdown = $todayPerf['breakdown'] ?? ['attendance' => 0, 'agenda' => 0, 'task' => 0];
                $isHolidayToday = !empty($todayPerf['is_holiday']);
                $agendaDoneToday = $todayAgenda && $todayAgenda->submitted_at && $todayAgenda->realization_submitted_at;
                $agendaPlanOnlyToday = $todayAgenda && $todayAgenda->submitted_at && !$todayAgenda->realization_submitted_at;
            @endphp
            <div class="bg-white rounded-[2.5rem] shadow-xl border border-gray-100 p-6 sm:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-100">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-blue-100 text-blue-800">
                            Status &amp; Tren Performa Harian
                        </span>
                        <h3 class="text-lg font-black text-sipega-navy mt-1">
                            Kondisi Hari Ini ({{ now('Asia/Makassar')->translatedFormat('l, d F Y') }})
                        </h3>
                    </div>
                    <a href="{{ route('performance.daily') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-sipega-navy text-sipega-navy hover:text-white text-xs font-black rounded-xl transition">
                        <span>Rekap &amp; Grafik Lengkap</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                @if($isHolidayToday)
                    <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-xs font-bold text-sky-900 flex items-center gap-3">
                        <span class="text-xl">🏝️</span>
                        <span>Hari ini adalah hari libur / akhir pekan. Tidak ada pemotongan skor performa harian pada hari non-kerja.</span>
                    </div>
                @else
                    <!-- 3 Kartu Status Aksi Hari Ini -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="p-4 rounded-2xl border {{ $todayBreakdown['attendance'] >= 40 ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50/70 border-amber-200' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase text-gray-500">1. Presensi Hari Ini</span>
                                <span class="text-xs font-black {{ $todayBreakdown['attendance'] >= 40 ? 'text-emerald-700' : 'text-amber-700' }}">{{ $todayBreakdown['attendance'] }}/40</span>
                            </div>
                            <p class="text-xs font-bold text-sipega-navy mt-1.5">
                                @if($todayLog && $todayLog->check_in)
                                    Masuk pukul {{ substr($todayLog->check_in, 0, 5) }} WITA
                                @elseif($todayLog && $todayLog->status)
                                    Status: {{ $todayLog->status }}
                                @else
                                    Belum ada catatan pelanggaran hari ini
                                @endif
                            </p>
                        </div>

                        @php
                            $isDlToday = !empty($todayPerf['is_dl']);
                            $isExcusedToday = !empty($todayPerf['is_excused']);
                            $agendaProtected = $agendaDoneToday || $isDlToday || $isExcusedToday;
                        @endphp
                        <div class="p-4 rounded-2xl border {{ $agendaProtected ? 'bg-emerald-50/70 border-emerald-200' : ($agendaPlanOnlyToday ? 'bg-amber-50/70 border-amber-200' : 'bg-rose-50/70 border-rose-200') }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase text-gray-500">2. Agenda Harian</span>
                                <span class="text-xs font-black {{ $agendaProtected ? 'text-emerald-700' : ($agendaPlanOnlyToday ? 'text-amber-700' : 'text-rose-700') }}">{{ $todayBreakdown['agenda'] }}/30</span>
                            </div>
                            <p class="text-xs font-bold text-sipega-navy mt-1.5">
                                @if($agendaDoneToday)
                                    ✓ Rencana &amp; realisasi sudah dikirim
                                @elseif($isDlToday)
                                    🚗 Dinas Luar aktif — komponen agenda terlindungi
                                @elseif($isExcusedToday)
                                    📋 Cuti / Izin resmi — tidak wajib isi agenda
                                @elseif($agendaPlanOnlyToday)
                                    ⏳ Baru rencana — kirim realisasi sore ini
                                @else
                                    ⚠️ Belum mengisi agenda hari ini
                                @endif
                            </p>
                            @if(!$agendaDoneToday && !$isDlToday && !$isExcusedToday)
                                <a href="{{ route('agenda.index') }}" class="inline-block mt-2 text-[10px] font-black text-sipega-orange hover:underline">
                                    Lengkapi Agenda Sekarang &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="p-4 rounded-2xl border {{ $todayBreakdown['task'] >= 30 ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/70 border-rose-200' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase text-gray-500">3. Penugasan / DL / Rapat</span>
                                <span class="text-xs font-black {{ $todayBreakdown['task'] >= 30 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $todayBreakdown['task'] }}/30</span>
                            </div>
                            <p class="text-xs font-bold text-sipega-navy mt-1.5">
                                @if($todayBreakdown['task'] >= 30)
                                    ✓ {{ $todayPerf['task_note'] ?? 'Penugasan / laporan aman' }}
                                @else
                                    ⚠️ {{ $todayPerf['task_note'] ?? 'Ada kewajiban penugasan / rapat yang belum terpenuhi' }}
                                @endif
                            </p>
                            @if($todayBreakdown['task'] < 30)
                                @if(($todayPerf['task_issue_type'] ?? null) === 'meeting')
                                    <a href="{{ route('attendance.index') }}" class="inline-block mt-2 text-[10px] font-black text-sipega-orange hover:underline">
                                        Buka Presensi Rapat &rarr;
                                    </a>
                                @else
                                    <a href="{{ route('travel-reports.index') }}" class="inline-block mt-2 text-[10px] font-black text-sipega-orange hover:underline">
                                        Kirim Laporan Perjadin &rarr;
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Grafik Mini Tren Harian (Maks. 14 Hari Kerja Terakhir) -->
                <div class="pt-4 border-t border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">
                            Grafik Mini Tren Harian ({{ $dailyTimeline['period_label'] ?? now('Asia/Makassar')->translatedFormat('F Y') }})
                        </p>
                        <div class="flex items-center gap-2 text-[9px] font-bold text-gray-500">
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-600"></span>Biru</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Hijau</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Kuning</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Merah</span>
                        </div>
                    </div>

                    @if(!empty($miniChartDays))
                        <div class="flex items-end gap-2 bg-slate-50/70 rounded-2xl p-3 border border-gray-100 overflow-x-auto" style="height: 120px;">
                            @foreach($miniChartDays as $cd)
                                @php
                                    $miniScore = max(0, min(100, (float) $cd['daily_score']));
                                    $miniPx = (int) round((max(8, $miniScore) / 100) * 68);
                                    $mHex = match($cd['daily_color']) {
                                        'Biru' => '#2563eb',
                                        'Hijau' => '#10b981',
                                        'Kuning' => '#f59e0b',
                                        default => '#ef4444',
                                    };
                                @endphp
                                <div class="flex flex-col items-center flex-1 justify-end" style="min-width: 28px; height: 100%;" title="{{ $cd['date_label'] }}: {{ $cd['daily_score'] }} ({{ $cd['note'] }})">
                                    <span style="font-size: 9px; font-weight: 800; color: #475569; margin-bottom: 3px; line-height: 1;">{{ number_format($cd['daily_score'], 0) }}</span>
                                    <div style="width: 20px; height: {{ $miniPx }}px; background: {{ $mHex }}; border-radius: 5px 5px 2px 2px;"></div>
                                    <span style="font-size: 9px; font-weight: 700; color: #94a3b8; margin-top: 4px; line-height: 1;">{{ \Carbon\Carbon::parse($cd['date'])->format('d') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-gray-400 italic">Belum ada grafik hari kerja aktif yang tercatat pada bulan ini.</p>
                    @endif
                </div>
            </div>

            @if(\App\Models\Setting::get('is_tukin_active') !== '0')
            @php
                $tukin = $user->calculateMonthlyTukin();
            @endphp

            <!-- Tukin Estimation Card (New) -->
            <div class="bg-gradient-to-r from-sipega-navy to-[#002244] overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 text-white relative group transition-all hover:scale-[1.01]">
                <div class="flex flex-col md:flex-row justify-between items-center gap-6 relative z-10">
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-[0.3em] text-sipega-orange mb-2">Estimasi Tunjangan Kinerja (Tukin) - {{ $tukin['month'] }}</h3>
                        <p class="text-4xl font-black">Rp {{ number_format($tukin['net_tukin'], 0, ',', '.') }}</p>
                        <div class="mt-4 flex flex-wrap gap-4 text-[10px] items-center">
                            <span class="bg-white/10 px-3 py-1 rounded-full border border-white/20">Base: Rp {{ number_format($tukin['base_tukin'], 0, ',', '.') }}</span>
                            @if($tukin['attendance_penalty_amount'] > 0)
                                <span class="text-red-300 font-bold bg-red-500/20 px-3 py-1 rounded-full border border-red-500/30">📉 Potongan Absen ({{ $tukin['attendance_penalty_minutes'] }}m): -Rp {{ number_format($tukin['attendance_penalty_amount'], 0, ',', '.') }}</span>
                            @endif
                            @if($tukin['performance_penalty_amount'] > 0)
                                <span class="text-orange-300 font-bold bg-orange-500/20 px-3 py-1 rounded-full border border-orange-500/30">📊 Potongan Kinerja ({{ $tukin['performance_penalty_percent'] }}%): -Rp {{ number_format($tukin['performance_penalty_amount'], 0, ',', '.') }}</span>
                            @endif
                            @if($tukin['attendance_penalty_amount'] == 0 && $tukin['performance_penalty_amount'] == 0)
                                <span class="text-green-300 font-bold bg-green-500/20 px-3 py-1 rounded-full border border-green-500/30">⭐ Performa Sempurna: Tanpa Potongan</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-5xl opacity-20">💰</span>
                    </div>
                </div>
                <!-- Interactive Pattern -->
                <div class="absolute top-0 right-0 p-4 opacity-5 pointer-events-none text-8xl font-black rotate-12">TUKIN</div>
            </div>
            @endif

            <!-- 1.3. PUSAT UNDUH LAPORAN HARIAN & SLIP TUKIN (FILTER BULAN & TAHUN) -->
            <x-report-slip-picker :current-user-id="$user->id" :default-month="$myAttendanceSummary['target_month'] ?? now('Asia/Makassar')->format('Y-m')" />

            <!-- 1.4. Log Kehadiran Pribadi (Sesuai Log Masing-Masing) -->
            <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 md:p-10 border border-gray-100 relative group">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6 border-b border-gray-100 pb-5">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest mb-2 border border-blue-100">
                            <span>⏱️ Log Presensi Mesin</span>
                            <span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span>
                            <span>{{ $myAttendanceSummary['month_label'] ?? now('Asia/Makassar')->translatedFormat('F Y') }}</span>
                        </div>
                        <h3 class="text-2xl md:text-3xl font-black text-sipega-navy tracking-tight">Data Kehadiran Saya</h3>
                        <p class="text-xs text-gray-500 font-medium mt-0.5">Riwayat jam kedatangan dan kepulangan resmi hasil sinkronisasi log mesin / portal Kehadiran Kemendikdasmen.</p>
                    </div>
                    <div class="shrink-0">
                        <a href="{{ route('attendance.recap', $user->id) }}" class="inline-flex items-center gap-2 px-5 py-3 bg-sipega-navy hover:bg-black text-white text-[10px] font-black uppercase tracking-widest rounded-2xl shadow-lg transition transform hover:-translate-y-0.5">
                            <span>Lihat Rekap Seluruh Bulan</span>
                            <svg class="w-3.5 h-3.5 text-sipega-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                        </a>
                    </div>
                </div>

                <!-- Monthly Quick KPI Cards -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <p class="text-[9px] font-black uppercase text-gray-400 tracking-wider">Total Hari Hadir</p>
                        <p class="text-2xl font-black text-sipega-navy mt-0.5">
                            {{ $myAttendanceSummary['total_present'] ?? 0 }} <span class="text-xs font-bold text-gray-400">Hari</span>
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl {{ ($myAttendanceSummary['total_tl_minutes'] ?? 0) > 0 ? 'bg-red-50/60 border border-red-100' : 'bg-slate-50 border border-slate-100' }}">
                        <p class="text-[9px] font-black uppercase text-gray-400 tracking-wider">Terlambat (TL)</p>
                        <p class="text-2xl font-black {{ ($myAttendanceSummary['total_tl_minutes'] ?? 0) > 0 ? 'text-red-600' : 'text-emerald-600' }} mt-0.5">
                            {{ $myAttendanceSummary['total_tl_minutes'] ?? 0 }} <span class="text-xs font-bold text-gray-400">Menit</span>
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl {{ ($myAttendanceSummary['total_psw_minutes'] ?? 0) > 0 ? 'bg-orange-50/60 border border-orange-100' : 'bg-slate-50 border border-slate-100' }}">
                        <p class="text-[9px] font-black uppercase text-gray-400 tracking-wider">Pulang Cepat (PSW)</p>
                        <p class="text-2xl font-black {{ ($myAttendanceSummary['total_psw_minutes'] ?? 0) > 0 ? 'text-orange-600' : 'text-emerald-600' }} mt-0.5">
                            {{ $myAttendanceSummary['total_psw_minutes'] ?? 0 }} <span class="text-xs font-bold text-gray-400">Menit</span>
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <p class="text-[9px] font-black uppercase text-gray-400 tracking-wider">Tugas Luar / DL</p>
                        <p class="text-2xl font-black text-emerald-600 mt-0.5">
                            {{ $myAttendanceSummary['total_dl'] ?? 0 }} <span class="text-xs font-bold text-gray-400">Hari</span>
                        </p>
                    </div>
                </div>

                <!-- Recent Logs Table -->
                @if(isset($myAttendanceSummary['recent_logs']) && count($myAttendanceSummary['recent_logs']) > 0)
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Log Kehadiran Terakhir (Maks. 10 Hari):</p>
                        <span class="text-[10px] font-bold text-gray-400">Batas Masuk: 07:30 WITA | Pulang: 16:00 WITA (Jumat 16:30)</span>
                    </div>

                    <div class="overflow-x-auto rounded-2xl border border-gray-100">
                        <table class="w-full text-left text-xs divide-y divide-gray-100">
                            <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4 text-center">Scan Masuk</th>
                                    <th class="py-3 px-4 text-center">Scan Pulang</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                    <th class="py-3 px-4 text-center">TL (Menit)</th>
                                    <th class="py-3 px-4 text-center">PSW (Menit)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 font-medium">
                                @foreach($myAttendanceSummary['recent_logs'] as $log)
                                <tr class="hover:bg-slate-50/60 transition {{ in_array($log->status, ['DL', 'Tugas Luar (ST)']) ? 'bg-emerald-50/20' : '' }}">
                                    <td class="py-3 px-4 font-bold text-sipega-navy">
                                        {{ \Carbon\Carbon::parse($log->date)->translatedFormat('l, d F Y') }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-blue-700">
                                        {{ $log->check_in ? substr($log->check_in, 0, 8) : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono font-bold text-purple-700">
                                        {{ $log->check_out ? substr($log->check_out, 0, 8) : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider
                                            {{ in_array($log->status, ['DL', 'Tugas Luar (ST)']) ? 'bg-emerald-100 text-emerald-800' : 
                                               ($log->status === 'Alpa' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ in_array($log->status, ['DL', 'Tugas Luar (ST)']) ? 'Dinas Luar' : ($log->status ?: 'Hadir') }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($log->tl_minutes > 0)
                                        <span class="bg-red-100 text-red-700 px-2 py-0.5 rounded-full font-bold text-[10px]">
                                            +{{ $log->tl_minutes }}m
                                        </span>
                                        @else
                                        <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($log->psw_minutes > 0)
                                        <span class="bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-bold text-[10px]">
                                            -{{ $log->psw_minutes }}m
                                        </span>
                                        @else
                                        <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @else
                <div class="flex flex-col items-center justify-center p-8 bg-slate-50 rounded-2xl border border-dashed border-gray-200 text-center">
                    <span class="text-4xl mb-2 opacity-50">📂</span>
                    <p class="text-xs font-black uppercase tracking-wider text-sipega-navy">Belum Ada Riwayat Log Kehadiran</p>
                    <p class="text-[11px] text-gray-400 font-medium mt-1 max-w-md">Log transaksi kehadiran Anda belum tercatat atau belum diimpor oleh Administrator dari portal kehadiran.</p>
                </div>
                @endif
            </div>

            <!-- 1.5. Agenda Rapat & Pribadi (NEW) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Agenda Rapat (Mentions & Target_type all) -->
                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 border border-gray-100 relative">
                    <div class="absolute top-0 right-0 bg-sipega-orange text-white text-[10px] font-black px-4 py-2 rounded-bl-3xl rounded-tr-[3rem] uppercase tracking-widest">
                        Agenda Instansi / Rapat
                    </div>
                    <h3 class="text-2xl font-black text-sipega-navy mb-6 flex items-center gap-3">📅 Jadwal Rapat</h3>
                    
                    @if(isset($upcomingMeetings) && $upcomingMeetings->count() > 0)
                        <div class="space-y-4">
                            @foreach($upcomingMeetings as $meeting)
                                <div class="p-4 rounded-3xl bg-blue-50 border border-blue-100 hover:shadow-md transition">
                                    <div class="flex justify-between items-start mb-2">
                                        <h4 class="font-black text-blue-900 text-sm">{{ $meeting->title }}</h4>
                                        <span class="text-xs font-bold text-blue-600 bg-blue-100 px-2 py-1 rounded-full">{{ \Carbon\Carbon::parse($meeting->date)->format('d/m/Y') }}</span>
                                    </div>
                                    <p class="text-xs text-blue-700 font-medium flex items-center gap-2 mb-1">
                                        ⏱️ {{ \Carbon\Carbon::parse($meeting->start_time)->format('H:i') }} WITA
                                    </p>
                                    <p class="text-[10px] text-blue-500 font-bold uppercase tracking-widest flex items-center gap-1">
                                        📍 {{ $meeting->location_name }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center p-6 text-gray-400 bg-gray-50 rounded-3xl border border-dashed border-gray-200">
                            <span class="text-4xl mb-2 opacity-50">🏝️</span>
                            <p class="text-xs font-bold uppercase tracking-widest text-center">Belum ada agenda rapat terdekat.</p>
                        </div>
                    @endif
                </div>

                <!-- Agenda Pribadi (Daily Agenda) -->
                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 border border-gray-100 relative">
                    <div class="absolute top-0 right-0 bg-sipega-navy text-white text-[10px] font-black px-4 py-2 rounded-bl-3xl rounded-tr-[3rem] uppercase tracking-widest">
                        Rencana / Agenda Pribadi
                    </div>
                    <h3 class="text-2xl font-black text-sipega-navy mb-6 flex items-center gap-3">📝 Agenda Hari Ini</h3>
                    
                    @if($todayAgenda && $todayAgenda->items->count() > 0)
                        <div class="space-y-3">
                            @foreach($todayAgenda->items as $idx => $item)
                                <div class="flex items-start gap-3 p-3 rounded-2xl bg-gray-50 border border-gray-100">
                                    <div class="w-6 h-6 rounded-full {{ $item->status == 'completed' ? 'bg-green-100 text-green-600' : ($item->status == 'progress' ? 'bg-orange-100 text-orange-600' : 'bg-gray-200 text-gray-500') }} flex justify-center items-center text-[10px] font-black shrink-0 mt-0.5">
                                        {{ $idx + 1 }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-800 leading-tight">{{ $item->plan_description }}</p>
                                        <span class="text-[9px] font-black uppercase tracking-widest {{ $item->status == 'completed' ? 'text-green-500' : ($item->status == 'progress' ? 'text-orange-500' : 'text-gray-400') }}">
                                            Status: {{ ucfirst($item->status) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center p-6 text-gray-400 bg-red-50 rounded-3xl border border-dashed border-red-200">
                            <span class="text-4xl mb-2 opacity-50">⚠️</span>
                            <p class="text-xs font-bold uppercase tracking-widest text-red-500 text-center">Anda belum menyusun agenda pribadi hari ini. Segera buat prioritas Kerja Anda.</p>
                            <a href="{{ route('agenda.index') }}" class="mt-4 bg-red-500 text-white px-4 py-2 rounded-full text-[10px] font-black uppercase tracking-widest hover:bg-red-600 transition">Buat Agenda</a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- 2. Status Kerja Hari Ini (Agenda & Realisasi) -->
            <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-10 relative group">
                <div class="flex flex-col md:flex-row justify-between items-center gap-8">
                    <div class="md:w-3/5">
                        <h3 class="text-3xl font-black mb-3 text-sipega-navy flex items-center gap-3">📝 Status Agenda Kerja</h3>
                        <p class="text-gray-500 font-medium text-sm leading-relaxed mb-6">Pantau rincian kegiatan dan evaluasi harian Anda secara terpisah di menu Agenda.</p>
                        
                        @if($todayAgenda)
                            <div class="p-4 rounded-3xl border-2 {{ $todayAgenda->realization_submitted_at ? 'bg-green-50 border-green-100 text-green-700' : 'bg-orange-50 border-orange-100 text-orange-700' }} flex items-center gap-4 transition-all group-hover:shadow-md">
                                <span class="text-2xl">{{ $todayAgenda->realization_submitted_at ? '✅' : '⏳' }}</span>
                                <div>
                                    <p class="text-sm font-black uppercase tracking-tight">{{ $todayAgenda->realization_submitted_at ? 'Tuntas & Terverifikasi' : 'Rencana Terkirim, Menunggu Realisasi' }}</p>
                                    <p class="text-[10px] font-bold opacity-75">Update terakhir: {{ \Carbon\Carbon::parse($todayAgenda->updated_at)->format('H:i') }} WITA</p>
                                </div>
                            </div>
                        @else
                            <div class="p-4 rounded-3xl bg-red-50 border-2 border-red-100 text-red-700 flex items-center gap-4">
                                <span class="text-2xl">⚠️</span>
                                <div>
                                    <p class="text-sm font-black uppercase tracking-tight">Belum Ada Agenda Hari Ini</p>
                                    <p class="text-[10px] font-bold opacity-75 italic">Wajib submit rencana sebelum 09:00 WITA</p>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="md:w-1/3 w-full">
                        <a href="{{ route('agenda.index') }}" class="block text-center bg-sipega-navy hover:bg-black text-white font-black py-5 px-8 rounded-3xl shadow-2xl transition hover:-translate-y-2 transform active:scale-95 text-lg uppercase tracking-widest">
                            KELOLA AGENDA 🚀
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3. Grid Menu Akses Cepat lainnya -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                
                <!-- Quick Attendance -->
                <div class="bg-gradient-to-br from-blue-700 to-blue-900 overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 text-white hover:rotate-1 transition-transform cursor-pointer" onclick="window.location='{{ route('attendance.index') }}'">
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-3xl">📍</div>
                        <span class="text-[10px] font-black uppercase tracking-widest bg-white/10 px-3 py-1 rounded-full border border-white/20">Presensi</span>
                    </div>
                    <h4 class="text-2xl font-black mb-1">Daftar Hadir</h4>
                    <p class="text-blue-100 text-xs font-bold opacity-80 mb-6">Presensi rapat GPS & QR Code.</p>
                    <div class="mt-auto flex items-center gap-2 font-black text-xs uppercase tracking-widest text-orange-400 group-hover:gap-4 transition-all">
                        BUKA MENU PRESENSI ➜
                    </div>
                </div>

                <!-- Quick Assignments -->
                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-8 border border-gray-100 group hover:-rotate-1 transition-transform cursor-pointer" onclick="window.location='{{ route('letters.index') }}'">
                    <div class="flex justify-between items-start mb-6">
                        <div class="w-14 h-14 rounded-2xl bg-gray-50 flex items-center justify-center text-3xl shadow-inner italic font-black text-sipega-navy">ST</div>
                        <span class="text-[10px] font-black uppercase tracking-widest bg-gray-100 text-gray-500 px-3 py-1 rounded-full border border-gray-200">{{ $myAssignmentsCount }} Dokumen</span>
                    </div>
                    <h4 class="text-2xl font-black mb-1 text-sipega-navy">SK & Surat Tugas</h4>
                    <p class="text-gray-400 text-xs font-bold mb-6">Unduh ST & Unggah LHDL Mandiri.</p>
                    <div class="mt-auto flex items-center gap-2 font-black text-xs uppercase tracking-widest text-sipega-navy opacity-50">
                        AKSES DOKUMEN ➜
                    </div>
                </div>

            </div>

            <!-- 4. Wall of Fame (Community) -->
            <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] p-10 border-t-[8px] border-sipega-orange">
                <h3 class="text-2xl font-black mb-8 text-sipega-navy flex items-center gap-3 italic">🏆 Wall of Fame : Bulan Ini</h3>
                <div class="grid grid-cols-5 gap-4">
                    @foreach($top5Highest as $top)
                    <div class="flex flex-col items-center">
                        <div class="w-16 h-16 rounded-3xl bg-gray-50 border-2 border-green-500 p-1 mb-2 shadow-lg transition hover:scale-110">
                            <div class="w-full h-full rounded-2xl bg-gradient-to-br from-green-500 to-green-700 flex items-center justify-center text-white font-black text-lg">
                                {{ substr($top->name, 0, 1) }}
                            </div>
                        </div>
                        <p class="text-[8px] font-black uppercase text-gray-500 text-center leading-tight">{{ explode(' ', $top->name)[0] }}</p>
                        <p class="text-[10px] font-bold text-green-600">{{ number_format($top->performance_score, 0) }}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Footer Quick Drive -->
            <div class="bg-sipega-navy p-10 rounded-[3rem] shadow-2xl flex flex-col md:flex-row justify-between items-center gap-6 overflow-hidden">
                <div class="text-center md:text-left flex flex-col md:flex-row items-center gap-4">
                    <!-- Google Drive Icon (Vector SVG) -->
                    <div class="w-16 h-16 rounded-2xl bg-white/10 p-2.5 flex items-center justify-center shrink-0 border border-white/10 shadow-inner">
                        <svg class="w-11 h-11 drop-shadow" viewBox="0 0 87.3 78" xmlns="http://www.w3.org/2000/svg">
                            <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                            <path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
                            <path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
                            <path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
                            <path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
                            <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 justify-center md:justify-start">
                            <h3 class="text-2xl font-black text-white">SIPEGA-Drive</h3>
                            @if(!empty($user->drive_folder_link))
                                <span class="bg-emerald-500/20 text-emerald-400 text-[10px] font-black px-2.5 py-0.5 rounded-full border border-emerald-500/30 uppercase tracking-wider">
                                    Aktif
                                </span>
                            @endif
                        </div>
                        <p class="text-white/50 text-xs font-bold tracking-widest uppercase mt-1">
                            Cloud Locker Dinas Anda &bull; 
                            @if(!empty($user->drive_folder_link))
                                <span class="text-emerald-300 font-semibold lowercase">folder pribadi pegawai terhubung</span>
                            @else
                                <span class="text-amber-300 font-semibold lowercase">klik untuk hubungkan folder Anda</span>
                            @endif
                        </p>
                    </div>
                </div>
                @php
                    $targetDriveLink = !empty($user->drive_folder_link) ? $user->drive_folder_link : route('drive.my_folder');
                @endphp
                <a href="{{ $targetDriveLink }}" target="_blank" rel="noopener noreferrer" class="bg-white hover:bg-sipega-orange hover:text-white text-sipega-navy font-black py-4 px-10 rounded-full shadow-2xl transition transform active:scale-95 text-sm uppercase tracking-widest whitespace-nowrap flex items-center gap-2">
                    <span>AKSES CLOUD FOLDER</span>
                    <span>➜</span>
                </a>
            </div>

        </div>
    </div>
</x-app-layout>
