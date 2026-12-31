<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2">
            <h2 class="font-semibold text-xl text-sipega-navy leading-tight font-sans tracking-wide">
                {{ __('Daftar Hadir Kegiatan') }} 📅
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('attendance.apel') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-sipega-orange hover:bg-orange-600 text-white rounded-2xl text-[11px] font-black uppercase tracking-wider shadow-md transition">
                    <span>🇮🇩</span>
                    <span>Apel / Upacara</span>
                </a>
                @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
                <a href="{{ route('attendance.import.index') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl text-[11px] font-black uppercase tracking-wider shadow-md transition">
                    <svg class="w-4 h-4 text-emerald-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                    <span>Import Log Mesin</span>
                </a>
                @endif
                <div id="mobileScannerBadge" class="hidden md:hidden">
                    <span class="bg-sipega-orange text-white text-[10px] font-black px-3 py-1 rounded-full uppercase animate-pulse">Auto-Scanner Ready</span>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-2xl text-xs font-bold text-emerald-800 shadow-sm">
                    ✓ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-2xl text-xs font-bold text-rose-800 shadow-sm">
                    ⚠ {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-2xl text-xs text-rose-800 shadow-sm space-y-1">
                    @foreach($errors->all() as $err)
                        <div class="font-bold">• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            @if($canApproveParticipants && $totalPendingApprovals > 0)
                <div class="bg-amber-50 border-2 border-amber-300 rounded-3xl p-5 flex flex-wrap items-center justify-between gap-3 shadow-sm">
                    <div>
                        <p class="text-xs font-black text-amber-900 uppercase tracking-wider">⏳ Menunggu Persetujuan Pimpinan</p>
                        <p class="text-xs text-amber-800 font-medium mt-0.5">
                            Ada <b>{{ $totalPendingApprovals }}</b> usulan status peserta rapat (Izin / Tanpa Keterangan / Hadir) dari panitia yang menunggu keputusan Anda.
                        </p>
                    </div>
                    <button type="button" onclick="switchAttendanceTab('riwayat')" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow transition cursor-pointer">
                        Tinjau Sekarang →
                    </button>
                </div>
            @endif

            <!-- Sub-Menu Navigasi (Hanya tampilkan bagian yang dibutuhkan) -->
            <div class="bg-white rounded-3xl shadow-lg p-2 border border-gray-100 flex flex-wrap gap-2" role="tablist" aria-label="Sub Menu Daftar Hadir">
                <button
                    type="button"
                    data-att-tab="presensi"
                    onclick="switchAttendanceTab('presensi')"
                    class="att-tab-btn flex-1 min-w-[140px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>📸</span>
                    <span>Presensi</span>
                </button>
                <button
                    type="button"
                    data-att-tab="riwayat"
                    onclick="switchAttendanceTab('riwayat')"
                    class="att-tab-btn flex-1 min-w-[150px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>📜</span>
                    <span>Daftar Kegiatan</span>
                    <span class="att-tab-badge px-2 py-0.5 rounded-full text-[9px] font-black bg-gray-200 text-gray-700">{{ $availableMeetings->count() }}</span>
                    @if($canApproveParticipants && $totalPendingApprovals > 0)
                        <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse" title="{{ $totalPendingApprovals }} menunggu persetujuan"></span>
                    @endif
                </button>
                @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
                <button
                    type="button"
                    data-att-tab="buat"
                    onclick="switchAttendanceTab('buat')"
                    class="att-tab-btn flex-1 min-w-[140px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>＋</span>
                    <span>Buat Kegiatan</span>
                </button>
                @endif
            </div>

            <!-- SUB-MENU 1: Check-in Section (QR Luring/Hybrid & Redeem Code Daring/Hybrid) -->
            <div id="tabPanel_presensi" class="att-tab-panel grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-blue-600 p-8">
                    <h3 class="text-xl font-extrabold mb-3 text-sipega-navy">📍 Scan Presensi Luring</h3>
                    <p class="text-gray-600 mb-5 text-xs font-medium leading-relaxed">Gunakan kamera scanner untuk kegiatan mode <b>Luring</b> atau peserta hadir di lokasi pada mode <b>Hybrid</b> (memerlukan GPS aktif).</p>
                    <div onclick="startScanner()" class="p-6 border-4 border-dashed border-blue-200 rounded-3xl flex flex-col items-center justify-center bg-blue-50/50 hover:border-sipega-orange hover:bg-orange-50 transition-all cursor-pointer group shadow-inner">
                        <span class="text-5xl mb-3 group-hover:scale-110 transition-transform">📸</span>
                        <p class="text-sipega-navy font-black text-xs uppercase tracking-widest group-hover:text-sipega-orange">Aktifkan Kamera Scanner</p>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-emerald-600 p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-xl font-extrabold mb-3 text-sipega-navy">🔑 Redeem Code Daring</h3>
                        <p class="text-gray-600 mb-5 text-xs font-medium leading-relaxed">Khusus kegiatan mode <b>Daring</b> dan <b>Hybrid</b>. Masukkan kode yang dibagikan panitia tanpa perlu scan QR atau GPS.</p>
                    </div>
                    <form action="{{ route('attendance.redeem-code') }}" method="POST" class="space-y-3">
                        @csrf
                        <input
                            type="text"
                            name="redeem_code"
                            id="redeem_code_input"
                            value="{{ old('redeem_code') }}"
                            maxlength="16"
                            autocomplete="off"
                            required
                            placeholder="CONTOH: ABCD-EFGH"
                            class="w-full border-2 border-emerald-200 rounded-2xl p-4 text-center text-lg font-black tracking-[0.2em] uppercase text-sipega-navy bg-emerald-50/40 focus:border-emerald-600 focus:ring-emerald-600"
                        >
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black py-4 rounded-2xl shadow-lg transition uppercase tracking-widest text-xs cursor-pointer">
                            Klaim Kehadiran Daring ✓
                        </button>
                    </form>
                </div>
            </div>

            <!-- SUB-MENU 3: Admin/Operator Create New Meeting -->
            @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
            <div id="tabPanel_buat" class="att-tab-panel hidden bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-sipega-orange p-6 md:p-8">
                <div class="flex flex-wrap justify-between items-center gap-3 pb-5 border-b border-gray-100">
                    <h3 class="text-lg md:text-xl font-black text-sipega-navy italic uppercase tracking-tighter">
                        🚀 Daftarkan Kegiatan/Rapat Baru
                    </h3>
                    <button type="button" onclick="openLocationModal()" class="text-[10px] bg-sipega-navy text-white hover:bg-black px-4 py-2 rounded-full font-black uppercase shadow-md transition cursor-pointer">+ Master Lokasi</button>
                </div>
                <form id="createMeetingForm" action="{{ route('admin.meetings.store') }}" method="POST" class="space-y-6 mt-6">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Judul Kegiatan</label>
                            <input type="text" name="title" placeholder="E.g. Rapat Koordinasi Bulanan" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full focus:border-sipega-orange transition-all">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Tanggal</label>
                            <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full focus:border-sipega-orange transition-all">
                        </div>
                    </div>

                    <!-- Target Peserta Pilihan -->
                    <div class="bg-gray-50/50 p-6 rounded-[2rem] border border-gray-100">
                        <label class="text-[10px] font-black uppercase text-sipega-navy mb-4 block tracking-widest">🎯 Target Undangan Peserta:</label>
                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <label class="relative flex items-center justify-center p-4 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white group" id="label_all">
                                <input type="radio" name="target_type" value="All" checked class="hidden" onchange="toggleUserSelection('All')">
                                <span class="text-xs font-black uppercase text-gray-400 group-hover:text-sipega-navy">Seluruh Pegawai</span>
                            </label>
                            <label class="relative flex items-center justify-center p-4 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white group" id="label_specific">
                                <input type="radio" name="target_type" value="Specific" class="hidden" onchange="toggleUserSelection('Specific')">
                                <span class="text-xs font-black uppercase text-gray-400 group-hover:text-sipega-navy">Undangan Tertentu</span>
                            </label>
                        </div>

                        <!-- User Selection (Hidden by Default) -->
                        <div id="user_selection_area" class="hidden space-y-3 bg-white p-6 rounded-2xl border border-gray-100 max-h-60 overflow-y-auto shadow-inner">
                            <p class="text-[9px] font-black text-sipega-orange uppercase mb-2">Pilih Pegawai Yang Diundang:</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                @foreach($allUsers as $u)
                                <label class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl hover:bg-orange-50 cursor-pointer transition-colors border border-transparent hover:border-orange-200">
                                    <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="rounded text-sipega-orange focus:ring-sipega-orange">
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-black text-sipega-navy uppercase leading-none">{{ $u->name }}</span>
                                        <span class="text-[9px] font-bold text-gray-400">{{ $u->position ?? 'Pegawai SIPEGA' }}</span>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Jam Mulai</label>
                            <input type="time" name="start_time" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-sipega-orange italic">Open Absen</label>
                            <input type="time" name="open_time" class="border-2 border-orange-50 rounded-2xl p-4 text-sm font-bold w-full bg-orange-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-red-500 italic">Close Absen</label>
                            <input type="time" name="close_time" class="border-2 border-red-50 rounded-2xl p-4 text-sm font-bold w-full bg-red-50/30">
                        </div>
                    </div>
                    <!-- Mode Pelaksanaan Kegiatan -->
                    <div class="bg-gray-50/50 p-6 rounded-[2rem] border border-gray-100">
                        <label class="text-[10px] font-black uppercase text-sipega-navy mb-3 block tracking-widest">📡 Mode Pelaksanaan Kegiatan:</label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="relative flex flex-col items-center justify-center p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white" id="label_mode_luring">
                                <input type="radio" name="mode" value="luring" checked class="hidden" onchange="toggleMeetingMode('luring')">
                                <span class="text-xs font-black uppercase text-gray-500">🏢 Luring</span>
                                <span class="text-[9px] text-gray-400 font-bold mt-0.5 text-center">QR + GPS</span>
                            </label>
                            <label class="relative flex flex-col items-center justify-center p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white" id="label_mode_daring">
                                <input type="radio" name="mode" value="daring" class="hidden" onchange="toggleMeetingMode('daring')">
                                <span class="text-xs font-black uppercase text-gray-500">💻 Daring</span>
                                <span class="text-[9px] text-gray-400 font-bold mt-0.5 text-center">Redeem Code</span>
                            </label>
                            <label class="relative flex flex-col items-center justify-center p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white" id="label_mode_hybrid">
                                <input type="radio" name="mode" value="hybrid" class="hidden" onchange="toggleMeetingMode('hybrid')">
                                <span class="text-xs font-black uppercase text-gray-500">🔀 Hybrid</span>
                                <span class="text-[9px] text-gray-400 font-bold mt-0.5 text-center">QR + Redeem Code</span>
                            </label>
                        </div>

                        <div id="create_online_fields" class="hidden mt-4 grid grid-cols-1 md:grid-cols-3 gap-4 bg-emerald-50/60 p-4 rounded-2xl border border-emerald-100">
                            <div class="md:col-span-2 space-y-1">
                                <label class="text-[9px] font-black uppercase text-emerald-800">Link Meeting (Zoom / GMeet - Opsional)</label>
                                <input type="url" name="meeting_link" placeholder="https://zoom.us/j/... atau https://meet.google.com/..." class="border-2 border-emerald-100 rounded-2xl p-3.5 text-xs font-bold w-full bg-white focus:border-emerald-500">
                            </div>
                            <div class="space-y-1">
                                <label class="text-[9px] font-black uppercase text-emerald-800">Masa Aktif Redeem Code</label>
                                <select name="redeem_ttl_minutes" class="border-2 border-emerald-100 rounded-2xl p-3.5 text-xs font-bold w-full bg-white focus:border-emerald-500">
                                    <option value="0">Ikuti Jam Buka/Tutup</option>
                                    <option value="15">15 Menit</option>
                                    <option value="30">30 Menit</option>
                                    <option value="60">60 Menit</option>
                                    <option value="120">2 Jam</option>
                                </select>
                            </div>
                            <p class="md:col-span-3 text-[10px] font-bold text-emerald-700">✓ Redeem Code unik akan dibuat otomatis saat kegiatan disimpan (hanya untuk mode Daring &amp; Hybrid).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1" id="create_location_wrapper">
                            <label class="text-[9px] font-black uppercase text-gray-400">Tempat Rapat <span id="create_location_hint" class="text-emerald-600 hidden">(Opsional untuk Daring)</span></label>
                            <select name="location_name" id="location_select" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full bg-white" onchange="syncCoordinates(this, 'lat_input', 'lng_input')">
                                <option value="">-- Pilih Tempat Kegiatan --</option>
                                @foreach($locations as $loc)
                                <option value="{{ $loc->name }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Uraian / Agenda Rapat</label>
                            <input type="text" name="agenda" placeholder="Agenda Rapat..." required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="create_gps_wrapper">
                        <input type="text" name="lat" id="lat_input" placeholder="Lat" class="border-2 border-gray-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-gray-50" readonly title="Koordinat otomatis dari Lokasi">
                        <input type="text" name="lng" id="lng_input" placeholder="Lng" class="border-2 border-gray-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-gray-50" readonly title="Koordinat otomatis dari Lokasi">
                        <div class="relative">
                            <input type="number" name="geofence_radius" value="100" placeholder="Radius (Meter)" class="border-2 border-orange-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-orange-50/20 focus:border-sipega-orange" title="Jarak maksimal pegawai dari titik lokasi">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-[8px] font-black text-sipega-orange uppercase">Meter</span>
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-sipega-navy text-white font-black py-5 rounded-[2rem] shadow-xl hover:bg-black transition-all hover:scale-[1.01] uppercase tracking-[0.2em] text-[11px]">
                        Publish Kegiatan SIPEGA 💾
                    </button>
                </form>
            </div>
            @endif

            <!-- SUB-MENU 2: History & Minutes Section -->
            <div id="tabPanel_riwayat" class="att-tab-panel hidden bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-sipega-navy p-6 md:p-8">
                <div id="riwayat-kegiatan" class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
                    <h3 class="text-xl font-extrabold text-sipega-navy">📜 Riwayat & Dokumentasi Kegiatan</h3>
                    <div class="flex flex-wrap items-center gap-1.5" id="meetingModeFilters">
                        <button type="button" data-mode-filter="all" onclick="filterMeetingsByMode('all', this)" class="mode-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-sipega-navy text-white transition cursor-pointer">Semua</button>
                        <button type="button" data-mode-filter="luring" onclick="filterMeetingsByMode('luring', this)" class="mode-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer">Luring</button>
                        <button type="button" data-mode-filter="daring" onclick="filterMeetingsByMode('daring', this)" class="mode-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer">Daring</button>
                        <button type="button" data-mode-filter="hybrid" onclick="filterMeetingsByMode('hybrid', this)" class="mode-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer">Hybrid</button>
                    </div>
                </div>

                @if($availableMeetings->count() > 0)
                <div class="mb-4">
                    <input
                        type="text"
                        id="meetingSearchInput"
                        oninput="applyMeetingFilters()"
                        placeholder="🔍 Cari judul kegiatan atau lokasi..."
                        class="w-full border-2 border-gray-100 rounded-2xl px-4 py-2.5 text-xs font-bold focus:border-sipega-orange focus:ring-0 bg-gray-50/60"
                    >
                </div>
                @endif
                
                <div class="space-y-4" id="meetingCardsList">
                    @forelse($availableMeetings as $meeting)
                    @php
                        $meetingMode = strtolower((string) ($meeting->mode ?? 'luring'));
                        $modeBadgeClass = match($meetingMode) {
                            'daring' => 'bg-emerald-100 text-emerald-700',
                            'hybrid' => 'bg-purple-100 text-purple-700',
                            default => 'bg-slate-200 text-slate-700',
                        };
                        $modeBadgeText = match($meetingMode) {
                            'daring' => '💻 DARING',
                            'hybrid' => '🔀 HYBRID',
                            default => '🏢 LURING',
                        };
                        $openShort = $meeting->open_time ? substr(trim((string) $meeting->open_time), 0, 5) : null;
                        $closeShort = $meeting->close_time ? substr(trim((string) $meeting->close_time), 0, 5) : null;
                        $mSummary = ($isCommittee && isset($meetingSummaries[$meeting->id])) ? $meetingSummaries[$meeting->id] : null;
                        $mCounts = $mSummary['counts'] ?? null;
                        $absentRows = $mSummary['absent_rows'] ?? collect();
                        $pendingRows = $mSummary['pending_approval_rows'] ?? collect();
                        $autoOpenPanel = $canApproveParticipants && $mCounts && $mCounts['pending_approval'] > 0;
                    @endphp
                    <div class="meeting-card-item p-5 bg-gray-50 border border-gray-100 rounded-3xl group hover:border-sipega-orange transition-all relative" data-mode="{{ $meetingMode }}" data-search="{{ mb_strtolower($meeting->title . ' ' . ($meeting->location_name ?? '')) }}">
                        <!-- Header Row: Judul + Meta + Tombol Aksi 1 Baris -->
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-black text-gray-800 text-base uppercase italic tracking-tighter truncate">{{ $meeting->title }}</h4>
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    <span class="text-[9px] bg-sipega-navy/5 text-sipega-navy px-2 py-0.5 rounded-md font-bold uppercase tracking-wider">📅 {{ \Carbon\Carbon::parse($meeting->date)->format('d/m/Y') }}</span>
                                    <span class="text-[9px] bg-sipega-navy/5 text-sipega-navy px-2 py-0.5 rounded-md font-bold uppercase">🕒 {{ substr((string) $meeting->start_time, 0, 5) }} WITA</span>
                                    <span class="text-[9px] {{ $modeBadgeClass }} px-2 py-0.5 rounded-md font-black uppercase">{{ $modeBadgeText }}</span>
                                    <span class="text-[9px] bg-orange-100 text-sipega-orange px-2 py-0.5 rounded-md font-black uppercase">📍 {{ $meeting->location_name ?? 'Lokasi Belum Diatur' }}</span>
                                    @if($meeting->meeting_link && $meeting->supportsRedeemCode())
                                        <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener" class="text-[9px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-md font-black uppercase hover:bg-blue-200 transition">🔗 Link Meeting</a>
                                    @endif
                                    @if($openShort || $closeShort)
                                        <span class="text-[9px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md font-black uppercase">
                                            ⏱ {{ $openShort ?? '—' }}–{{ $closeShort ?? '—' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-nowrap items-center gap-1.5 shrink-0">
                                <!-- Admin Actions -->
                                @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
                                    <a href="{{ route('admin.meetings.qr', $meeting->id) }}" target="_blank" class="w-9 h-9 flex items-center justify-center bg-sipega-navy text-white rounded-xl shadow-sm hover:bg-black transition cursor-pointer" title="QR / Layar Redeem">
                                        <span class="text-base">📱</span>
                                    </a>
                                    <a href="{{ route('admin.meetings.print-qr', $meeting->id) }}" target="_blank" class="w-9 h-9 flex items-center justify-center bg-white border border-sipega-navy text-sipega-navy rounded-xl shadow-sm hover:bg-sipega-navy hover:text-white transition cursor-pointer" title="Cetak Barcode">
                                        <span class="text-base">🖨️</span>
                                    </a>
                                    <button type="button" onclick="openEditModal({{ $meeting->id }})" class="w-9 h-9 flex items-center justify-center bg-orange-50 text-sipega-orange rounded-xl border border-orange-200 hover:bg-sipega-orange hover:text-white transition shadow-sm cursor-pointer" title="Edit">
                                        <span class="text-base">✏️</span>
                                    </button>
                                    @if(auth()->user()->role === 'Admin')
                                    <form action="{{ route('admin.meetings.destroy', $meeting->id) }}" method="POST" class="inline" onsubmit="return confirm('⚠️ SIPEGA: Hapus kegiatan ini secara permanen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-9 h-9 flex items-center justify-center bg-red-50 text-red-600 rounded-xl border border-red-200 hover:bg-red-600 hover:text-white transition shadow-sm cursor-pointer" title="Hapus">
                                            <span class="text-base">🗑️</span>
                                        </button>
                                    </form>
                                    @endif
                                @endif
                                
                                <a href="{{ route('admin.meetings.download-attendance', $meeting->id) }}" class="w-9 h-9 flex items-center justify-center bg-blue-600 text-white rounded-xl shadow-sm hover:bg-blue-800 transition cursor-pointer" title="Absensi PDF">
                                    <span class="text-base">📄</span>
                                </a>
                                @if($meeting->minutes_text)
                                    <a href="{{ route('admin.meetings.download-minutes', $meeting->id) }}" class="w-9 h-9 flex items-center justify-center bg-green-600 text-white rounded-xl shadow-sm hover:bg-green-800 transition cursor-pointer" title="Notulensi PDF">
                                        <span class="text-base">📝</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Compact Bar: Ringkasan + Tombol Show/Hide Panel -->
                        <div class="mt-3 pt-3 border-t border-gray-200/80 flex flex-wrap items-center justify-between gap-2">
                            @if($mCounts)
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-black uppercase">
                                    <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700">Undangan: {{ $mCounts['invited'] }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-700">✓ Hadir: {{ $mCounts['hadir'] }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800">⚠ Belum: {{ $mCounts['absent_total'] }}</span>
                                    @if($mCounts['izin'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-blue-100 text-blue-700">Izin: {{ $mCounts['izin'] }}</span>
                                    @endif
                                    @if($mCounts['alpa'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-rose-100 text-rose-700">Alpa: {{ $mCounts['alpa'] }}</span>
                                    @endif
                                    @if($mCounts['pending_approval'] > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-orange-500 text-white animate-pulse">⏳ Menunggu: {{ $mCounts['pending_approval'] }}</span>
                                    @endif
                                </div>
                            @else
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Detail Kegiatan</span>
                            @endif

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" onclick="toggleMeetingPanel('agendaPanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl bg-white border border-gray-200 hover:border-sipega-orange text-gray-700 text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                    📌 Agenda <span data-arrow>▾</span>
                                </button>
                                @if($isCommittee && $meeting->supportsRedeemCode())
                                    @php
                                        $formattedCode = $meeting->formattedRedeemCode();
                                        $codeExpired = $meeting->redeem_expires_at && now('Asia/Makassar')->greaterThan($meeting->redeem_expires_at);
                                    @endphp
                                    <button type="button" onclick="toggleMeetingPanel('redeemPanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl {{ $codeExpired ? 'bg-rose-50 border-rose-300 text-rose-700' : 'bg-emerald-50 border-emerald-300 text-emerald-700' }} border hover:bg-emerald-600 hover:text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                        🔑 Redeem Code <span data-arrow>▾</span>
                                    </button>
                                @endif
                                @if($mSummary)
                                    <button type="button" onclick="toggleMeetingPanel('absencePanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl bg-sipega-navy hover:bg-black text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer shadow-sm">
                                        📋 Peserta ({{ $mCounts['absent_total'] }}) <span data-arrow>{{ $autoOpenPanel ? '▴' : '▾' }}</span>
                                    </button>
                                @endif
                                @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
                                    <button type="button" onclick="toggleMeetingPanel('minutesPanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl bg-white border border-gray-200 hover:border-sipega-navy text-gray-700 text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                        📝 Notulensi{{ $meeting->minutes_text ? ' •' : '' }} <span data-arrow>▾</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Collapsible: Agenda & Keputusan (Default Hidden) -->
                        <div id="agendaPanel_{{ $meeting->id }}" class="hidden mt-3 bg-white border border-gray-100 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-sipega-orange uppercase tracking-widest mb-1">Agenda & Keputusan:</p>
                            <p class="text-sm text-gray-600 font-bold leading-relaxed">{{ $meeting->agenda }}</p>
                        </div>

                        <!-- Collapsible: Redeem Code (Default Hidden, Hanya Daring/Hybrid) -->
                        @if($isCommittee && $meeting->supportsRedeemCode())
                            <div id="redeemPanel_{{ $meeting->id }}" class="hidden mt-3 bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div>
                                    <p class="text-[9px] font-black text-emerald-700 uppercase tracking-widest">🔑 Redeem Code Presensi ({{ $meeting->modeLabel() }})</p>
                                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                        <span class="text-lg font-black tracking-[0.2em] text-sipega-navy bg-white border border-emerald-200 px-3 py-1 rounded-xl select-all" id="redeemDisplay_{{ $meeting->id }}">
                                            {{ $formattedCode ?: 'BELUM TERBIT' }}
                                        </span>
                                        @if($formattedCode)
                                            <button type="button" onclick="copyRedeemCode('{{ $formattedCode }}', this)" class="px-3 py-1.5 bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-xl text-[10px] font-black uppercase transition cursor-pointer">
                                                Salin
                                            </button>
                                        @endif
                                    </div>
                                    <p class="text-[10px] mt-1.5 font-bold {{ $codeExpired ? 'text-rose-600' : 'text-emerald-700' }}">
                                        @if($meeting->redeem_expires_at)
                                            {{ $codeExpired ? '⚠ Kedaluwarsa pada ' : '⏳ Berlaku hingga ' }}{{ $meeting->redeem_expires_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                                        @else
                                            🕒 Berlaku mengikuti jam buka/tutup rapat
                                        @endif
                                    </p>
                                </div>
                                <form action="{{ route('admin.meetings.redeem-code.rotate', $meeting->id) }}" method="POST" class="flex flex-wrap items-center gap-2 shrink-0">
                                    @csrf
                                    <select name="ttl_minutes" class="border border-emerald-200 rounded-xl pl-3 pr-8 py-2 min-w-[140px] text-[10px] font-bold bg-white text-gray-700">
                                        <option value="0">Ikuti Jam Rapat</option>
                                        <option value="15">15 Menit</option>
                                        <option value="30">30 Menit</option>
                                        <option value="60">60 Menit</option>
                                        <option value="120">2 Jam</option>
                                    </select>
                                    <button type="submit" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow cursor-pointer whitespace-nowrap">
                                        ↻ Ganti Kode
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- Collapsible: Daftar Peserta Undangan yang Belum Scan / Tidak Hadir -->
                        @if($mSummary)
                            <div id="absencePanel_{{ $meeting->id }}" class="{{ $autoOpenPanel ? '' : 'hidden' }} mt-3 space-y-4">
                                    <!-- PANEL PERSETUJUAN PIMPINAN -->
                                    @if($canApproveParticipants && $pendingRows->isNotEmpty())
                                        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h5 class="text-xs font-black text-amber-900 uppercase tracking-wider">⏳ Persetujuan Pimpinan ({{ $pendingRows->count() }} Usulan)</h5>
                                                    <p class="text-[10px] text-amber-800">Tinjau usulan status dari panitia untuk peserta yang tidak scan kehadiran.</p>
                                                </div>
                                                <form action="{{ route('admin.meetings.participants.approve', $meeting->id) }}" method="POST" onsubmit="return confirm('Setujui seluruh {{ $pendingRows->count() }} usulan status peserta ini?');">
                                                    @csrf
                                                    <input type="hidden" name="action" value="approve_all">
                                                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[10px] font-black uppercase shadow cursor-pointer">
                                                        ✓ Setujui Semua
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="space-y-2">
                                                @foreach($pendingRows as $pRow)
                                                    <div class="bg-white border border-amber-200 rounded-xl p-3 flex flex-col md:flex-row md:items-center justify-between gap-2">
                                                        <div class="min-w-0">
                                                            <div class="flex flex-wrap items-center gap-1.5">
                                                                <span class="text-xs font-black text-sipega-navy">{{ $pRow->user->name }}</span>
                                                                <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ $pRow->proposed_status === 'Izin' ? 'bg-blue-100 text-blue-700' : ($pRow->proposed_status === 'Hadir' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700') }}">
                                                                    Usulan: {{ $pRow->proposed_status }}
                                                                </span>
                                                            </div>
                                                            <p class="text-[10px] text-gray-600 mt-0.5">
                                                                Keterangan: <b>{{ $pRow->remark ?: '-' }}</b>
                                                                @if($pRow->submitter)
                                                                    • Diajukan oleh {{ $pRow->submitter->name }}
                                                                @endif
                                                            </p>
                                                        </div>
                                                        <div class="flex items-center gap-1.5 shrink-0">
                                                            <form action="{{ route('admin.meetings.participants.approve', $meeting->id) }}" method="POST" class="flex items-center gap-1">
                                                                @csrf
                                                                <input type="hidden" name="participant_id" value="{{ $pRow->participant->id }}">
                                                                <input type="hidden" name="decision" value="approved">
                                                                <button type="submit" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-black cursor-pointer">✓ Setujui</button>
                                                            </form>
                                                            <form action="{{ route('admin.meetings.participants.approve', $meeting->id) }}" method="POST" class="flex items-center gap-1">
                                                                @csrf
                                                                <input type="hidden" name="participant_id" value="{{ $pRow->participant->id }}">
                                                                <input type="hidden" name="decision" value="rejected">
                                                                <input type="text" name="approval_note" placeholder="Alasan tolak..." class="w-28 border border-gray-200 rounded-lg px-2 py-1 text-[10px]">
                                                                <button type="submit" class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[10px] font-black cursor-pointer">✕ Tolak</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- FORM PANITIA: BERI STATUS UNTUK PESERTA YANG TIDAK SCAN -->
                                    @if($absentRows->isEmpty())
                                        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-center text-xs font-bold text-emerald-800">
                                            ✓ Seluruh peserta undangan sudah melakukan scan kehadiran.
                                        </div>
                                    @else
                                        <form action="{{ route('admin.meetings.participants.submit', $meeting->id) }}" method="POST" class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                                            @csrf
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <h5 class="text-xs font-black text-sipega-navy uppercase tracking-wider">Peserta Undangan Belum Scan / Tidak Hadir ({{ $absentRows->count() }} Orang)</h5>
                                                    <p class="text-[10px] text-gray-500">Pilih status (<b>Izin</b> / <b>Tanpa Keterangan</b> / <b>Hadir</b> manual/daring) dan alasan untuk diajukan ke Pimpinan. Baris yang dibiarkan kosong tidak ikut diajukan.</p>
                                                </div>
                                                <button type="submit" class="px-4 py-2 bg-sipega-orange hover:bg-orange-600 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow cursor-pointer">
                                                    📨 Ajukan Status ke Pimpinan
                                                </button>
                                            </div>

                                            <div class="overflow-x-auto max-h-96 overflow-y-auto border border-slate-100 rounded-xl">
                                                <table class="w-full text-left text-[11px]">
                                                    <thead class="bg-slate-50 text-[9px] font-black uppercase text-slate-500 sticky top-0">
                                                        <tr>
                                                            <th class="p-2.5">Nama Peserta</th>
                                                            <th class="p-2.5">Status Saat Ini</th>
                                                            <th class="p-2.5 w-40">Status Usulan Panitia</th>
                                                            <th class="p-2.5">Alasan / Keterangan</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @foreach($absentRows as $row)
                                                            <tr class="hover:bg-slate-50/70">
                                                                <td class="p-2.5">
                                                                    <div class="font-bold text-sipega-navy">{{ $row->user->name }}</div>
                                                                    <div class="text-[9px] text-gray-400">{{ $row->user->position ?: ($row->user->role ?? '-') }}</div>
                                                                </td>
                                                                <td class="p-2.5 whitespace-nowrap">
                                                                    @if($row->approval_status === 'pending')
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-amber-100 text-amber-800" title="Diajukan ke pimpinan">
                                                                            ⏳ Menunggu: {{ $row->proposed_status }}
                                                                        </span>
                                                                    @elseif($row->approval_status === 'rejected')
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-rose-100 text-rose-700" title="{{ $row->approval_note }}">
                                                                            ✕ Ditolak Pimpinan
                                                                        </span>
                                                                        @if($row->approval_note)
                                                                            <div class="text-[9px] text-rose-600 mt-0.5">{{ $row->approval_note }}</div>
                                                                        @endif
                                                                    @elseif($row->status === 'Izin')
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-blue-100 text-blue-700">✓ Izin</span>
                                                                    @elseif($row->status === 'Tanpa Keterangan')
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-rose-100 text-rose-700">✗ Tanpa Keterangan</span>
                                                                    @elseif($row->status === 'Hadir')
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-emerald-100 text-emerald-700">✓ Hadir (Manual)</span>
                                                                    @else
                                                                        <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-slate-100 text-slate-600">Belum Scan</span>
                                                                    @endif
                                                                    @if($row->approval_status === 'approved' && $row->approver)
                                                                        <div class="text-[8px] text-gray-400 mt-0.5">Oleh {{ $row->approver->name }}</div>
                                                                    @endif
                                                                </td>
                                                                <td class="p-2.5">
                                                                    <select name="participants[{{ $row->user_id }}][proposed_status]" class="w-full rounded-lg border-slate-200 text-[10px] font-bold py-1.5 px-2 focus:border-sipega-orange focus:ring-sipega-orange">
                                                                        <option value="">-- Biarkan --</option>
                                                                        <option value="Izin" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Izin') ? 'selected' : '' }}>Izin</option>
                                                                        <option value="Tanpa Keterangan" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Tanpa Keterangan') ? 'selected' : '' }}>Tanpa Keterangan (Alpa)</option>
                                                                        <option value="Hadir" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Hadir') ? 'selected' : '' }}>Hadir (Manual/Daring)</option>
                                                                    </select>
                                                                </td>
                                                                <td class="p-2.5">
                                                                    <input
                                                                        type="text"
                                                                        name="participants[{{ $row->user_id }}][remark]"
                                                                        value="{{ $row->remark }}"
                                                                        maxlength="255"
                                                                        placeholder="Mis: Dinas luar, sakit, hadir Zoom, tanpa kabar..."
                                                                        class="w-full rounded-lg border-slate-200 text-[10px] py-1.5 px-2 focus:border-sipega-orange focus:ring-sipega-orange"
                                                                    >
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                        @endif

                        <!-- Collapsible: Operator Write Minutes (Default Hidden) -->
                        @if(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']))
                        <div id="minutesPanel_{{ $meeting->id }}" class="hidden mt-3 bg-white border border-gray-100 rounded-2xl p-4">
                            <form action="{{ route('admin.meetings.minutes', $meeting->id) }}" method="POST">
                                @csrf
                                <label class="text-[10px] font-black text-gray-400 uppercase mb-2 block">Tulis/Perbarui Notulensi Rapat:</label>
                                <textarea name="minutes" rows="3" class="w-full border-2 border-gray-100 rounded-2xl p-3 text-sm font-medium focus:border-sipega-orange focus:ring-0" placeholder="Hasil keputusan rapat...">{{ $meeting->minutes_text }}</textarea>
                                <button type="submit" class="mt-2 bg-sipega-navy text-white font-black py-2 px-5 rounded-xl text-[10px] uppercase tracking-widest hover:bg-sipega-orange transition cursor-pointer">SIMPAN NOTULENSI ✔</button>
                            </form>
                        </div>
                        @endif
                    </div>
                    @empty
                    <div class="text-center py-12 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-100">
                        <span class="text-4xl mb-2 block">📭</span>
                        <p class="text-gray-400 italic text-sm font-medium uppercase tracking-widest text-[10px]">Belum ada kegiatan/rapat terdaftar.</p>
                    </div>
                    @endforelse
                    <div id="meetingNoFilterMatch" class="hidden text-center py-8 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-200">
                        <p class="text-gray-500 text-xs font-bold uppercase tracking-wider">Tidak ada kegiatan yang cocok dengan filter.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: ADD LOCATION -->
    <div id="locationModal" class="fixed inset-0 bg-sipega-navy/90 backdrop-blur-md z-[100] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[3rem] w-full max-w-lg shadow-2xl overflow-hidden relative border-t-[12px] border-sipega-orange">
            <!-- Close Button -->
            <button onclick="closeLocationModal()" class="absolute top-6 right-6 w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-400 rounded-full hover:bg-red-50 hover:text-red-500 transition-all z-10 cursor-pointer">
                <span class="text-xl font-bold">✕</span>
            </button>

            <div class="p-10">
                <div class="flex items-center gap-4 mb-8">
                    <div class="w-14 h-14 bg-orange-50 rounded-2xl flex items-center justify-center text-3xl">📍</div>
                    <div>
                        <h3 class="text-2xl font-black text-sipega-navy leading-none italic uppercase">Master Lokasi</h3>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Tambahkan Titik Koordinat Presensi</p>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="group">
                        <label class="text-[10px] font-black uppercase text-gray-400 mb-2 block tracking-widest ml-1">Nama Tempat / Gedung</label>
                        <input type="text" id="loc_name" placeholder="E.g. Aula Utama Lantai 3" class="w-full border-2 border-gray-100 rounded-2xl p-5 text-sm font-bold focus:border-sipega-orange focus:ring-0 transition-all bg-gray-50/50">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="group">
                            <label class="text-[10px] font-black uppercase text-gray-400 mb-2 block tracking-widest ml-1">Latitude</label>
                            <input type="text" id="loc_lat" placeholder="-0.123456" class="w-full border-2 border-gray-100 rounded-2xl p-5 text-xs font-black bg-orange-50/20 focus:border-sipega-orange focus:ring-0 transition-all">
                        </div>
                        <div class="group">
                            <label class="text-[10px] font-black uppercase text-gray-400 mb-2 block tracking-widest ml-1">Longitude</label>
                            <input type="text" id="loc_lng" placeholder="117.123456" class="w-full border-2 border-gray-100 rounded-2xl p-5 text-xs font-black bg-orange-50/20 focus:border-sipega-orange focus:ring-0 transition-all">
                        </div>
                    </div>

                    <button type="button" onclick="detectCurrentLocation()" class="w-full flex items-center justify-center gap-3 bg-sipega-navy text-white font-black py-4 rounded-2xl hover:bg-black transition-all uppercase tracking-widest text-[10px] border-b-4 border-sipega-orange">
                        <span>🎯</span> AMBIL LOKASI SAYA SEKARANG
                    </button>

                    <div class="bg-blue-50/50 p-4 rounded-2xl border border-blue-100 flex gap-3 items-start">
                        <span class="text-blue-500 mt-0.5 italic font-black text-xs">ℹ️</span>
                        <p class="text-[9px] text-blue-700 font-bold leading-relaxed">* Titik ini akan menjadi pusat lingkaran (geofence) SIPEGA. Pastikan angka koordinat akurat agar pegawai tidak gagal presensi.</p>
                    </div>

                    <div class="flex gap-4 pt-4">
                        <button type="button" onclick="closeLocationModal()" class="flex-1 bg-gray-100 text-gray-500 font-black py-5 rounded-2xl hover:bg-gray-200 transition-all uppercase tracking-widest text-[10px] cursor-pointer">Batal</button>
                        <button type="button" onclick="saveNewLocation()" class="flex-[2] bg-sipega-orange text-white font-black py-5 rounded-2xl shadow-xl shadow-orange-200 hover:bg-orange-600 hover:-translate-y-1 transition-all uppercase tracking-widest text-[11px] cursor-pointer">Simpan Master 💾</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- MODAL: QR SCANNER -->
    <div id="scannerModal" class="fixed inset-0 bg-black/90 backdrop-blur-md z-[110] hidden flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-[3rem] overflow-hidden shadow-2xl relative">
            <div class="bg-sipega-navy p-6 text-white text-center">
                <h3 class="text-lg font-black uppercase tracking-tighter italic">SIPEGA Mobile Scanner</h3>
                <p class="text-[9px] opacity-70 font-bold uppercase tracking-widest">Arahkan Kamera ke QR Code Rapat</p>
            </div>
            
            <div id="reader" class="w-full aspect-square bg-black"></div>
            
            <div class="p-8 text-center bg-gray-50 border-t border-gray-100">
                <div id="scannerStatus" class="mb-4 text-xs font-bold text-gray-500 italic">Mencari Kamera...</div>
                <button onclick="stopScanner()" class="w-full bg-red-600 text-white font-black py-4 rounded-2xl shadow-xl hover:bg-black transition uppercase tracking-widest text-[10px]">
                    BATAL / TUTUP CAMERA ✕
                </button>
            </div>
        </div>
        <p class="mt-8 text-white/40 text-[9px] font-bold uppercase tracking-[0.4em]">Integrated SIPEGA Geo-Fencing System</p>
    </div>

    <!-- MODAL: EDIT MEETING -->
    <div id="editMeetingModal" class="fixed inset-0 bg-sipega-navy/80 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl p-8 md:p-10 border-t-[10px] border-sipega-navy">
            <h3 class="text-2xl font-black text-sipega-navy mb-6 italic uppercase tracking-tighter">✏️ Edit Kegiatan SIPEGA</h3>
            <form id="editMeetingForm" method="POST" class="space-y-6">
                @csrf @method('PUT')
                <input type="hidden" name="sync_participants" value="1">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Judul Kegiatan</label>
                        <input type="text" name="title" id="edit_title" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Tanggal</label>
                        <input type="date" name="date" id="edit_date" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Jam Mulai</label>
                        <input type="time" name="start_time" id="edit_start_time" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-sipega-orange italic">Open Absen</label>
                        <input type="time" name="open_time" id="edit_open_time" class="border-2 border-orange-50 rounded-2xl p-4 text-sm font-bold w-full bg-orange-50/30">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-red-500 italic">Close Absen</label>
                        <input type="time" name="close_time" id="edit_close_time" class="border-2 border-red-50 rounded-2xl p-4 text-sm font-bold w-full bg-red-50/30">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Mode Kegiatan</label>
                        <select name="mode" id="edit_mode" class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full bg-white focus:border-sipega-navy" onchange="toggleEditMeetingMode(this.value)">
                            <option value="luring">🏢 Luring (QR + GPS)</option>
                            <option value="daring">💻 Daring (Redeem Code)</option>
                            <option value="hybrid">🔀 Hybrid (QR + Redeem Code)</option>
                        </select>
                    </div>
                    <div class="space-y-1" id="edit_meeting_link_wrapper">
                        <label class="text-[9px] font-black uppercase text-emerald-700">Link Meeting (Opsional)</label>
                        <input type="url" name="meeting_link" id="edit_meeting_link" placeholder="https://zoom.us/j/..." class="border-2 border-emerald-100 rounded-2xl p-4 text-xs font-bold w-full bg-emerald-50/30 focus:border-emerald-600">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Tempat Kegiatan</label>
                        <select name="location_name" id="edit_location_select" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full bg-white transition-all focus:border-sipega-navy" onchange="syncCoordinates(this, 'edit_lat', 'edit_lng')">
                            <option value="">-- Pilih Tempat --</option>
                            @foreach($locations as $loc)
                            <option value="{{ $loc->name }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Agenda Dasar</label>
                        <input type="text" name="agenda" id="edit_agenda" required class="border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold w-full">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="edit_gps_wrapper">
                    <input type="text" name="lat" id="edit_lat" placeholder="Computed Lat" class="border-2 border-gray-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-gray-50" readonly>
                    <input type="text" name="lng" id="edit_lng" placeholder="Computed Lng" class="border-2 border-gray-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-gray-50" readonly>
                    <div class="relative">
                        <input type="number" name="geofence_radius" id="edit_radius" placeholder="Radius (Meter)" class="border-2 border-orange-100 rounded-2xl p-4 text-[10px] font-bold w-full bg-orange-50/20">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-[8px] font-black text-sipega-orange uppercase">Meter</span>
                    </div>
                </div>
                <!-- Target Peserta Pilihan (Edit) -->
                <div class="bg-gray-50/70 p-5 rounded-3xl border border-gray-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <label class="text-[10px] font-black uppercase text-sipega-navy tracking-widest">🎯 Target Undangan Peserta:</label>
                        <span id="edit_selected_count" class="hidden text-[9px] font-black uppercase px-2.5 py-0.5 rounded-full bg-orange-100 text-sipega-orange">0 dipilih</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <label class="relative flex items-center justify-center p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white" id="edit_label_all">
                            <input type="radio" name="target_type" value="All" id="edit_target_all" class="hidden" onchange="toggleEditUserSelection('All')">
                            <span class="text-xs font-black uppercase text-gray-500">Seluruh Pegawai</span>
                        </label>
                        <label class="relative flex items-center justify-center p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-white" id="edit_label_specific">
                            <input type="radio" name="target_type" value="Specific" id="edit_target_specific" class="hidden" onchange="toggleEditUserSelection('Specific')">
                            <span class="text-xs font-black uppercase text-gray-500">Undangan Tertentu</span>
                        </label>
                    </div>

                    <div id="edit_user_selection_area" class="hidden space-y-2.5 bg-white p-4 rounded-2xl border border-gray-100 shadow-inner">
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" id="edit_user_search" placeholder="Cari nama / jabatan pegawai..." oninput="filterEditUsers(this.value)" class="flex-1 min-w-[160px] border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:border-sipega-orange focus:ring-0">
                            <button type="button" onclick="setAllEditUsers(true)" class="px-2.5 py-2 bg-gray-100 hover:bg-gray-200 text-sipega-navy rounded-xl text-[9px] font-black uppercase cursor-pointer">Pilih Semua</button>
                            <button type="button" onclick="setAllEditUsers(false)" class="px-2.5 py-2 bg-gray-100 hover:bg-rose-100 text-gray-600 hover:text-rose-700 rounded-xl text-[9px] font-black uppercase cursor-pointer">Reset</button>
                        </div>
                        <div class="max-h-52 overflow-y-auto grid grid-cols-1 md:grid-cols-2 gap-2 pr-1" id="edit_user_checkbox_list">
                            @foreach($allUsers as $u)
                            <label class="edit-user-item flex items-center gap-2.5 p-2.5 bg-gray-50 rounded-xl hover:bg-orange-50 cursor-pointer transition-colors border border-transparent hover:border-orange-200" data-search="{{ mb_strtolower($u->name . ' ' . ($u->position ?? '')) }}">
                                <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="edit-user-checkbox rounded text-sipega-orange focus:ring-sipega-orange" onchange="updateEditSelectedCount()">
                                <div class="flex flex-col min-w-0">
                                    <span class="text-[11px] font-black text-sipega-navy uppercase leading-tight truncate">{{ $u->name }}</span>
                                    <span class="text-[9px] font-bold text-gray-400 truncate">{{ $u->position ?? 'Pegawai SIPEGA' }}</span>
                                </div>
                            </label>
                            @endforeach
                        </div>
                        <p class="text-[9px] font-bold text-gray-400">* Peserta yang sudah presensi atau memiliki status persetujuan tidak akan terhapus otomatis.</p>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-100 text-gray-500 font-black py-4 rounded-2xl hover:bg-gray-200 transition uppercase tracking-widest text-[10px] cursor-pointer">BATAL</button>
                    <button type="submit" class="flex-[2] bg-sipega-navy text-white font-black py-4 rounded-2xl shadow-xl hover:bg-black transition uppercase tracking-widest text-[10px] cursor-pointer">SIMPAN PERUBAHAN 🏁</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        let html5QrCode = null;

        async function startScanner() {
            const modal = document.getElementById('scannerModal');
            const status = document.getElementById('scannerStatus');
            
            modal.classList.remove('hidden');
            status.innerText = "Menyiapkan Kamera & GPS...";
            status.className = "mb-4 text-xs font-bold text-sipega-navy animate-pulse uppercase";

            // Permintaan izin GPS dengan akurasi tinggi agar lokasi tidak memakai cache lama
            if ("geolocation" in navigator) {
                navigator.geolocation.getCurrentPosition(
                    () => console.log("SIPEGA: GPS Ready"),
                    (err) => console.warn("SIPEGA: GPS Permission Denied"),
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            }

            // Pastikan instance lama dibersihkan jika ada
            if (html5QrCode) {
                try {
                    await html5QrCode.stop();
                } catch (e) {
                    console.log("Cleaning up old scanner instance");
                }
            }

            html5QrCode = new Html5Qrcode("reader");
            const config = { 
                fps: 15, 
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };

            try {
                // Mencoba memulai dengan kamera belakang (environment)
                await html5QrCode.start(
                    { facingMode: "environment" }, 
                    config, 
                    onScanSuccess
                );
                status.innerText = "Kamera Aktif. Silakan arahkan ke QR Code.";
                status.className = "mb-4 text-xs font-bold text-green-600 uppercase";
            } catch (err) {
                console.error("Scanner Error:", err);
                
                // Fallback: Jika environment gagal, coba gunakan kamera apa saja yang tersedia
                try {
                    await html5QrCode.start(
                        { facingMode: "user" }, 
                        config, 
                        onScanSuccess
                    );
                    status.innerText = "Kamera Depan Aktif. Silakan Scan.";
                } catch (fallbackErr) {
                    status.innerText = "Gagal Akses Kamera.";
                    status.className = "mb-4 text-xs font-bold text-red-600 uppercase";
                    alert("❌ SIPEGA: Kamera tidak dapat diakses. Mohon periksa izin browser atau segarkan halaman.");
                    stopScanner();
                }
            }
        }

        async function stopScanner() {
            const modal = document.getElementById('scannerModal');
            if (html5QrCode && html5QrCode.isScanning) {
                try {
                    await html5QrCode.stop();
                    html5QrCode.clear();
                } catch (err) {
                    console.error("SIPEGA: Error stopping scanner", err);
                }
            }
            modal.classList.add('hidden');
        }

        let isProcessingScan = false;

        function getPositionWithFallback() {
            return new Promise((resolve, reject) => {
                if (!("geolocation" in navigator)) {
                    return reject(new Error('Browser tidak mendukung GPS/Geolocation.'));
                }
                navigator.geolocation.getCurrentPosition(
                    resolve,
                    (err) => {
                        // Jika ditolak user (PERMISSION_DENIED = 1), langsung gagalkan
                        if (err && err.code === 1) {
                            return reject(err);
                        }
                        // Fallback untuk sinyal GPS lemah di dalam gedung/aula
                        navigator.geolocation.getCurrentPosition(
                            resolve,
                            reject,
                            { enableHighAccuracy: false, timeout: 10000, maximumAge: 30000 }
                        );
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            });
        }

        function getStableWebDeviceId() {
            let storedDeviceId = localStorage.getItem('sipega_id');
            if (!storedDeviceId) {
                storedDeviceId = 'WEB-' + Math.random().toString(36).substring(2, 10);
                localStorage.setItem('sipega_id', storedDeviceId);
            }
            return storedDeviceId;
        }

        async function onScanSuccess(decodedText, decodedResult) {
            if (isProcessingScan) return;
            isProcessingScan = true;
            console.log("SIPEGA Decoded:", decodedText);

            try {
                const data = JSON.parse(decodedText);
                if (!data.id || !data.token) throw new Error("Format QR SIPEGA Tidak Valid.");

                await stopScanner();
                const statusEl = document.getElementById('scannerStatus');
                if (statusEl) statusEl.innerText = "Verifikasi Lokasi & Data...";

                let position;
                try {
                    position = await getPositionWithFallback();
                } catch (geoErr) {
                    alert("❌ SIPEGA: Gagal Mendeteksi Lokasi (" + (geoErr.message || 'GPS tidak aktif') + "). Mohon aktifkan GPS HP Anda.");
                    isProcessingScan = false;
                    startScanner();
                    return;
                }

                const acc = Number.isFinite(position.coords.accuracy) ? position.coords.accuracy : 0;
                const checkInData = {
                    meeting_id: data.id,
                    token: data.token,
                    lat: position.coords.latitude,
                    lng: position.coords.longitude,
                    accuracy: acc,
                    device_id: getStableWebDeviceId()
                };

                try {
                    const response = await fetch("{{ route('attendance.check-in') }}", {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(checkInData)
                    });

                    const result = await response.json().catch(() => ({}));
                    if (response.ok && result.success) {
                        alert("✅ BERHASIL: " + result.message);
                        window.location.reload();
                        return;
                    }
                    alert("❌ GAGAL: " + (result.message || ("Permintaan ditolak (HTTP " + response.status + ").")));
                } catch (netErr) {
                    alert("🚫 SIPEGA: Koneksi ke server gagal saat mengirim presensi. Pastikan internet stabil lalu coba scan ulang.");
                }

                isProcessingScan = false;
                startScanner();
            } catch (e) {
                alert("⚠️ SIPEGA: QR Code ini bukan milik sistem resmi SIPEGA.");
                console.error(e);
                isProcessingScan = false;
            }
        }

        // ... existing scripts below ...
        // Data Rapat Global untuk SIPEGA
        window.sipegaMeetings = @json($availableMeetings);

        function syncCoordinates(select, latId, lngId) {
            const option = select.options[select.selectedIndex];
            document.getElementById(latId).value = option.dataset.lat || '';
            document.getElementById(lngId).value = option.dataset.lng || '';
        }

        function openLocationModal() {
            document.getElementById('locationModal').classList.remove('hidden');
        }

        function closeLocationModal() {
            document.getElementById('locationModal').classList.add('hidden');
        }

        function openEditModal(meetingId) {
            console.log('SIPEGA: Mencoba membuka edit untuk ID', meetingId);
            const meeting = window.sipegaMeetings.find(m => m.id == meetingId);
            
            if (!meeting) {
                console.error('SIPEGA: Data rapat tidak ditemukan!');
                return;
            }

            const form = document.getElementById('editMeetingForm');
            const baseUrl = "{{ url('/') }}";
            form.action = `${baseUrl}/admin/meetings/${meetingId}`;
            
            document.getElementById('edit_title').value = meeting.title;
            document.getElementById('edit_date').value = meeting.date;
            document.getElementById('edit_start_time').value = meeting.start_time;
            document.getElementById('edit_open_time').value = meeting.open_time || '';
            document.getElementById('edit_close_time').value = meeting.close_time || '';
            const meetingMode = (meeting.mode || 'luring').toLowerCase();
            document.getElementById('edit_mode').value = meetingMode;
            document.getElementById('edit_meeting_link').value = meeting.meeting_link || '';
            document.getElementById('edit_agenda').value = meeting.agenda;
            document.getElementById('edit_location_select').value = meeting.location_name || '';
            document.getElementById('edit_lat').value = meeting.gps_lat || '';
            document.getElementById('edit_lng').value = meeting.gps_lng || '';
            document.getElementById('edit_radius').value = meeting.geofence_radius || 100;
            toggleEditMeetingMode(meetingMode);

            // Sync target undangan peserta & centang pegawai yang sudah diundang
            const targetType = (meeting.target_type || 'All').toLowerCase() === 'specific' ? 'Specific' : 'All';
            const radioAll = document.getElementById('edit_target_all');
            const radioSpecific = document.getElementById('edit_target_specific');
            if (radioAll && radioSpecific) {
                radioAll.checked = (targetType === 'All');
                radioSpecific.checked = (targetType === 'Specific');
            }
            const invitedIds = new Set((meeting.participants || []).map(p => Number(p.user_id)));
            document.querySelectorAll('.edit-user-checkbox').forEach(cb => {
                cb.checked = invitedIds.has(Number(cb.value));
            });
            const searchInput = document.getElementById('edit_user_search');
            if (searchInput) {
                searchInput.value = '';
                filterEditUsers('');
            }
            updateEditSelectedCount();
            toggleEditUserSelection(targetType);
            
            document.getElementById('editMeetingModal').classList.remove('hidden');
            console.log('SIPEGA: Modal Edit berhasil ditampilkan.');
        }

        function closeEditModal() {
            document.getElementById('editMeetingModal').classList.add('hidden');
        }

        function toggleCreateMeetingForm() {
            const form = document.getElementById('createMeetingForm');
            const btn = document.getElementById('toggleCreateMeetingBtn');
            if (!form) return;
            const isHidden = form.classList.toggle('hidden');
            if (btn) {
                btn.innerText = isHidden ? '＋ Buka Form Kegiatan' : '▲ Tutup Form';
            }
        }

        function toggleMeetingPanel(panelId, btn) {
            const panel = document.getElementById(panelId);
            if (!panel) return;
            const isHidden = panel.classList.toggle('hidden');
            if (btn) {
                const arrow = btn.querySelector('[data-arrow]');
                if (arrow) {
                    arrow.innerText = isHidden ? '▾' : '▴';
                }
                btn.classList.toggle('ring-2', !isHidden);
                btn.classList.toggle('ring-sipega-orange/50', !isHidden);
            }
        }

        function toggleAbsencePanel(meetingId) {
            toggleMeetingPanel('absencePanel_' + meetingId);
        }

        function toggleUserSelection(type) {
            const area = document.getElementById('user_selection_area');
            const labelAll = document.getElementById('label_all');
            const labelSpecific = document.getElementById('label_specific');

            if (type === 'Specific') {
                area.classList.remove('hidden');
                labelSpecific.classList.add('border-sipega-orange', 'bg-orange-50/20');
                labelSpecific.querySelector('span').classList.add('text-sipega-orange');
                labelAll.classList.remove('border-sipega-orange', 'bg-orange-50/20');
                labelAll.querySelector('span').classList.remove('text-sipega-orange');
            } else {
                area.classList.add('hidden');
                labelAll.classList.add('border-sipega-orange', 'bg-orange-50/20');
                labelAll.querySelector('span').classList.add('text-sipega-orange');
                labelSpecific.classList.remove('border-sipega-orange', 'bg-orange-50/20');
                labelSpecific.querySelector('span').classList.remove('text-sipega-orange');
            }
        }

        function toggleEditUserSelection(type) {
            const area = document.getElementById('edit_user_selection_area');
            const countBadge = document.getElementById('edit_selected_count');
            const labelAll = document.getElementById('edit_label_all');
            const labelSpecific = document.getElementById('edit_label_specific');
            if (!area || !labelAll || !labelSpecific) return;

            const isSpecific = type === 'Specific';
            area.classList.toggle('hidden', !isSpecific);
            if (countBadge) countBadge.classList.toggle('hidden', !isSpecific);

            labelSpecific.classList.toggle('border-sipega-orange', isSpecific);
            labelSpecific.classList.toggle('bg-orange-50/30', isSpecific);
            labelSpecific.querySelector('span').classList.toggle('text-sipega-orange', isSpecific);
            labelSpecific.querySelector('span').classList.toggle('text-gray-500', !isSpecific);

            labelAll.classList.toggle('border-sipega-orange', !isSpecific);
            labelAll.classList.toggle('bg-orange-50/30', !isSpecific);
            labelAll.querySelector('span').classList.toggle('text-sipega-orange', !isSpecific);
            labelAll.querySelector('span').classList.toggle('text-gray-500', isSpecific);
        }

        function filterEditUsers(keyword) {
            const q = (keyword || '').toLowerCase().trim();
            document.querySelectorAll('#edit_user_checkbox_list .edit-user-item').forEach(item => {
                const hay = item.dataset.search || '';
                item.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        }

        function setAllEditUsers(checked) {
            document.querySelectorAll('#edit_user_checkbox_list .edit-user-item').forEach(item => {
                if (item.classList.contains('hidden')) return;
                const cb = item.querySelector('.edit-user-checkbox');
                if (cb) cb.checked = checked;
            });
            updateEditSelectedCount();
        }

        function updateEditSelectedCount() {
            const countBadge = document.getElementById('edit_selected_count');
            if (!countBadge) return;
            const total = document.querySelectorAll('.edit-user-checkbox:checked').length;
            countBadge.innerText = `${total} dipilih`;
        }

        function toggleMeetingMode(mode) {
            const modes = ['luring', 'daring', 'hybrid'];
            modes.forEach(m => {
                const lbl = document.getElementById('label_mode_' + m);
                if (!lbl) return;
                const active = m === mode;
                lbl.classList.toggle('border-sipega-orange', active && m === 'luring');
                lbl.classList.toggle('bg-orange-50/30', active && m === 'luring');
                lbl.classList.toggle('border-emerald-500', active && m === 'daring');
                lbl.classList.toggle('bg-emerald-50/40', active && m === 'daring');
                lbl.classList.toggle('border-purple-500', active && m === 'hybrid');
                lbl.classList.toggle('bg-purple-50/40', active && m === 'hybrid');
                const titleSpan = lbl.querySelector('span');
                if (titleSpan) {
                    titleSpan.classList.toggle('text-sipega-navy', active);
                    titleSpan.classList.toggle('text-gray-500', !active);
                }
            });

            const onlineFields = document.getElementById('create_online_fields');
            const gpsWrapper = document.getElementById('create_gps_wrapper');
            const locSelect = document.getElementById('location_select');
            const locHint = document.getElementById('create_location_hint');

            if (onlineFields) {
                onlineFields.classList.toggle('hidden', mode === 'luring');
            }
            if (gpsWrapper) {
                gpsWrapper.classList.toggle('hidden', mode === 'daring');
            }
            if (locSelect) {
                locSelect.required = (mode !== 'daring');
            }
            if (locHint) {
                locHint.classList.toggle('hidden', mode !== 'daring');
            }
        }

        function toggleEditMeetingMode(mode) {
            const linkWrapper = document.getElementById('edit_meeting_link_wrapper');
            const gpsWrapper = document.getElementById('edit_gps_wrapper');
            const locSelect = document.getElementById('edit_location_select');

            if (linkWrapper) {
                linkWrapper.classList.toggle('hidden', mode === 'luring');
            }
            if (gpsWrapper) {
                gpsWrapper.classList.toggle('hidden', mode === 'daring');
            }
            if (locSelect) {
                locSelect.required = (mode !== 'daring');
            }
        }

        function copyRedeemCode(code, btn) {
            if (!code) return;
            const done = () => {
                if (!btn) return;
                const orig = btn.innerText;
                btn.innerText = 'Tersalin ✓';
                setTimeout(() => { btn.innerText = orig; }, 2000);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done).catch(() => {
                    prompt('Salin Redeem Code ini:', code);
                });
            } else {
                prompt('Salin Redeem Code ini:', code);
            }
        }

        const HAS_CREATE_TAB = {{ $isCommittee ? 'true' : 'false' }};
        let currentModeFilter = 'all';

        function switchAttendanceTab(tab, updateUrl = true) {
            const allowedTabs = HAS_CREATE_TAB ? ['presensi', 'riwayat', 'buat'] : ['presensi', 'riwayat'];
            if (!allowedTabs.includes(tab)) {
                tab = 'presensi';
            }

            allowedTabs.forEach(t => {
                const panel = document.getElementById('tabPanel_' + t);
                if (panel) {
                    panel.classList.toggle('hidden', t !== tab);
                }
            });

            document.querySelectorAll('.att-tab-btn').forEach(btn => {
                const active = btn.dataset.attTab === tab;
                btn.classList.toggle('bg-sipega-navy', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-md', active);
                btn.classList.toggle('bg-gray-50', !active);
                btn.classList.toggle('text-gray-600', !active);
                btn.classList.toggle('hover:bg-gray-100', !active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');

                const badge = btn.querySelector('.att-tab-badge');
                if (badge) {
                    badge.classList.toggle('bg-white/20', active);
                    badge.classList.toggle('text-white', active);
                    badge.classList.toggle('bg-gray-200', !active);
                    badge.classList.toggle('text-gray-700', !active);
                }
            });

            if (updateUrl && window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                url.hash = '';
                window.history.replaceState({}, '', url.toString());
            }
        }

        function filterMeetingsByMode(mode, btn) {
            currentModeFilter = mode;
            document.querySelectorAll('.mode-filter-btn').forEach(b => {
                const active = b.dataset.modeFilter === mode;
                b.classList.toggle('bg-sipega-navy', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-gray-100', !active);
                b.classList.toggle('text-gray-600', !active);
            });
            applyMeetingFilters();
        }

        function applyMeetingFilters() {
            const searchEl = document.getElementById('meetingSearchInput');
            const q = searchEl ? searchEl.value.toLowerCase().trim() : '';
            const cards = document.querySelectorAll('#meetingCardsList .meeting-card-item');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardMode = card.dataset.mode || 'luring';
                const cardSearch = card.dataset.search || '';
                const modeMatch = currentModeFilter === 'all' || cardMode === currentModeFilter;
                const textMatch = q === '' || cardSearch.includes(q);
                const show = modeMatch && textMatch;
                card.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });

            const emptyFilter = document.getElementById('meetingNoFilterMatch');
            if (emptyFilter) {
                emptyFilter.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
            }
        }

        // Initialize display
        document.addEventListener('DOMContentLoaded', () => {
            toggleUserSelection('All');
            toggleMeetingMode('luring');

            const urlParams = new URLSearchParams(window.location.search);
            const paramTab = urlParams.get('tab');
            const hasFlash = {{ (session()->has('success') || session()->has('error') || $errors->any()) ? 'true' : 'false' }};
            const hasRedeemOld = {{ old('redeem_code') !== null ? 'true' : 'false' }};
            const hasValidationErrors = {{ $errors->any() ? 'true' : 'false' }};
            const hasPendingApprovals = {{ ($canApproveParticipants && $totalPendingApprovals > 0) ? 'true' : 'false' }};

            let initialTab = 'presensi';
            if (paramTab && ['presensi', 'riwayat', 'buat'].includes(paramTab)) {
                initialTab = paramTab;
            } else if (window.location.hash === '#riwayat-kegiatan') {
                initialTab = 'riwayat';
            } else if (hasRedeemOld) {
                initialTab = 'presensi';
            } else if (hasValidationErrors && HAS_CREATE_TAB) {
                initialTab = 'buat';
            } else if (hasPendingApprovals) {
                initialTab = 'riwayat';
            }

            switchAttendanceTab(initialTab, false);

            // --- AUTO START SCANNER FOR MOBILE (hanya saat tab Presensi aktif) ---
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            const mobileBadge = document.getElementById('mobileScannerBadge');

            if (isMobile) {
                if (mobileBadge) mobileBadge.classList.remove('hidden');
                
                if (initialTab === 'presensi' && !hasFlash) {
                    // Jangan ganggu pengguna jika sedang mengetik redeem code atau berpindah tab
                    setTimeout(() => {
                        const presensiPanel = document.getElementById('tabPanel_presensi');
                        if (!presensiPanel || presensiPanel.classList.contains('hidden')) return;
                        const activeEl = document.activeElement;
                        if (activeEl && activeEl.id === 'redeem_code_input') return;
                        console.log("SIPEGA: Mobile detected, launching auto-scanner...");
                        startScanner();
                    }, 1500);
                }
            }
        });

        async function saveNewLocation() {
            const name = document.getElementById('loc_name').value;
            const lat = document.getElementById('loc_lat').value;
            const lng = document.getElementById('loc_lng').value;

            if (!name || !lat || !lng) return alert('⚠️ SIPEGA: Mohon lengkapi data lokasi (Nama, Lat, Lng).');

            const saveBtn = document.querySelector('#locationModal button[onclick="saveNewLocation()"]');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = 'Memuat...';
            }

            try {
                const response = await fetch("{{ route('admin.locations.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ name: name, latitude: lat, longitude: lng })
                });
                
                const result = await response.json();
                if (result.success) {
                    alert('✅ BERHASIL: ' + result.message);
                    window.location.reload();
                } else {
                    alert('❌ Gagal SIPEGA: ' + (result.message || 'Data tidak valid.'));
                    if (saveBtn) {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = 'Simpan Master 💾';
                    }
                }
            } catch (error) {
                console.error('SIPEGA Location Error:', error);
                alert('🚫 Terjadi kesalahan sistem SIPEGA atau koneksi terputus.');
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = 'Simpan Master 💾';
                }
            }
        }

        function detectCurrentLocation() {
            const latInput = document.getElementById('loc_lat');
            const lngInput = document.getElementById('loc_lng');
            const btn = document.querySelector('button[onclick="detectCurrentLocation()"]');

            if (!navigator.geolocation) {
                return alert('⚠️ Browser Anda tidak mendukung deteksi lokasi.');
            }

            btn.innerHTML = '<span>⏳</span> MENDETEKSI...';
            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    latInput.value = position.coords.latitude;
                    lngInput.value = position.coords.longitude;
                    btn.innerHTML = '<span>✅</span> LOKASI TERDETEKSI';
                    btn.disabled = false;
                    setTimeout(() => {
                        btn.innerHTML = '<span>🎯</span> AMBIL LOKASI SAYA SEKARANG';
                    }, 3000);
                },
                (error) => {
                    alert('❌ Gagal mendeteksi lokasi: ' + error.message);
                    btn.innerHTML = '<span>🎯</span> AMBIL LOKASI SAYA SEKARANG';
                    btn.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    </script>
    @endpush
</x-app-layout>
