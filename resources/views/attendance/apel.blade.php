<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2">
            <div>
                <h2 class="font-semibold text-xl text-sipega-navy leading-tight font-sans tracking-wide">
                    {{ __('Daftar Hadir Apel / Upacara') }} 🇮🇩
                </h2>
                <p class="text-[11px] font-bold text-gray-500 mt-0.5">
                    Buat cepat daftar hadir apel pagi, apel sore, atau upacara dalam hitungan detik.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('attendance.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-gray-200 hover:border-sipega-navy text-sipega-navy rounded-2xl text-[11px] font-black uppercase tracking-wider shadow-sm transition">
                    <span>📅</span>
                    <span>Rapat / Kegiatan</span>
                </a>
                <div id="mobileApelScannerBadge" class="hidden md:hidden">
                    <span class="bg-sipega-orange text-white text-[10px] font-black px-3 py-1 rounded-full uppercase animate-pulse">Scanner Ready</span>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-2xl text-xs font-bold text-emerald-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <span>✓ {{ session('success') }}</span>
                    @if($lastCreatedMeeting)
                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                            <a href="{{ route('admin.meetings.qr', $lastCreatedMeeting->id) }}" target="_blank" class="px-3 py-1.5 bg-sipega-navy hover:bg-black text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                                📱 Tampilkan QR
                            </a>
                            <a href="{{ route('admin.meetings.print-qr', $lastCreatedMeeting->id) }}" target="_blank" class="px-3 py-1.5 bg-white border border-sipega-navy text-sipega-navy hover:bg-sipega-navy hover:text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                                🖨️ Cetak Barcode
                            </a>
                            <a href="{{ route('admin.meetings.download-attendance', $lastCreatedMeeting->id) }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition">
                                📄 PDF
                            </a>
                        </div>
                    @endif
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
                            Ada <b>{{ $totalPendingApprovals }}</b> usulan status peserta apel/upacara yang menunggu keputusan Anda.
                        </p>
                    </div>
                    <button type="button" onclick="switchApelTab('riwayat')" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow transition cursor-pointer">
                        Tinjau Sekarang →
                    </button>
                </div>
            @endif

            <!-- Sub-Menu Tab Navigasi -->
            <div class="bg-white rounded-3xl shadow-lg p-2 border border-gray-100 flex flex-wrap gap-2" role="tablist" aria-label="Sub Menu Apel dan Upacara">
                @if($isCommittee)
                <button
                    type="button"
                    data-apel-tab="buat"
                    onclick="switchApelTab('buat')"
                    class="apel-tab-btn flex-1 min-w-[140px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>⚡</span>
                    <span>Buat Cepat</span>
                </button>
                @endif
                <button
                    type="button"
                    data-apel-tab="presensi"
                    onclick="switchApelTab('presensi')"
                    class="apel-tab-btn flex-1 min-w-[140px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>📸</span>
                    <span>Presensi</span>
                </button>
                <button
                    type="button"
                    data-apel-tab="riwayat"
                    onclick="switchApelTab('riwayat')"
                    class="apel-tab-btn flex-1 min-w-[160px] flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-black uppercase tracking-wider transition cursor-pointer"
                >
                    <span>📜</span>
                    <span>Daftar Apel / Upacara</span>
                    <span class="apel-tab-badge px-2 py-0.5 rounded-full text-[9px] font-black bg-gray-200 text-gray-700">{{ $availableMeetings->count() }}</span>
                    @if($canApproveParticipants && $totalPendingApprovals > 0)
                        <span class="w-2 h-2 rounded-full bg-orange-500 animate-pulse" title="{{ $totalPendingApprovals }} menunggu persetujuan"></span>
                    @endif
                </button>
            </div>

            <!-- TAB 1 (DEFAULT PETUGAS): BUAT CEPAT 1-KLIK -->
            @if($isCommittee)
            <div id="apelPanel_buat" class="apel-tab-panel bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-sipega-orange p-6 md:p-8 space-y-6">
                <div class="flex flex-wrap justify-between items-start gap-3 pb-5 border-b border-gray-100">
                    <div>
                        <h3 class="text-lg md:text-xl font-black text-sipega-navy italic uppercase tracking-tighter">
                            ⚡ Buat Daftar Hadir Apel / Upacara
                        </h3>
                        <p class="text-xs text-gray-500 font-medium mt-1">
                            Pilih template 1-klik di bawah, semua kolom terisi otomatis. Langsung klik <b>Buat &amp; Tampilkan QR</b>.
                        </p>
                    </div>
                    <button type="button" onclick="openApelLocationModal()" class="text-[10px] bg-sipega-navy text-white hover:bg-black px-4 py-2 rounded-full font-black uppercase shadow-md transition cursor-pointer">
                        + Tambah Lokasi
                    </button>
                </div>

                <!-- Ketentuan Presensi Apel & Upacara -->
                <div class="bg-sky-50 border border-sky-200 rounded-2xl px-4 py-3 flex items-start gap-2.5 text-[11px] font-bold text-sky-900">
                    <span class="text-base leading-none mt-0.5">ℹ️</span>
                    <p>
                        <b>Ketentuan:</b> Selama jam absen masih buka, pegawai dapat presensi dengan <b>skor penuh (100 / tanpa potongan terlambat)</b>.
                        Pegawai yang sedang <b>Dinas Luar (DL)</b> otomatis dikecualikan &amp; tidak dipenalti (sama seperti rapat).
                    </p>
                </div>

                <!-- TEMPLATE CEPAT 1-KLIK -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <span class="text-[10px] font-black uppercase text-sipega-navy tracking-widest">🎯 Pilih Template Cepat:</span>
                        <span class="text-[10px] font-bold text-gray-400">Hari ini: {{ $todayLabel }}</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        @foreach($presets as $preset)
                            <button
                                type="button"
                                data-preset-key="{{ $preset['key'] }}"
                                onclick="applyApelPreset('{{ $preset['key'] }}')"
                                class="apel-preset-btn flex flex-col items-start p-4 rounded-2xl border-2 border-gray-100 bg-gray-50/70 hover:border-sipega-orange hover:bg-orange-50/40 text-left transition cursor-pointer group"
                            >
                                <span class="text-2xl mb-1.5 group-hover:scale-110 transition-transform">{{ $preset['icon'] }}</span>
                                <span class="text-xs font-black text-sipega-navy uppercase tracking-tight">{{ $preset['label'] }}</span>
                                <span class="text-[10px] font-bold text-gray-400 mt-0.5">{{ $preset['sub'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if($lastApel)
                <div class="bg-blue-50/60 border border-blue-100 rounded-2xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[9px] font-black uppercase tracking-widest text-blue-700">🔁 Terakhir Dibuat</p>
                        <p class="text-xs font-black text-sipega-navy truncate">{{ $lastApel->title }}</p>
                        <p class="text-[10px] font-bold text-blue-700/80">
                            {{ \Carbon\Carbon::parse($lastApel->date)->format('d/m/Y') }} • {{ substr((string) $lastApel->start_time, 0, 5) }} WITA • {{ $lastApel->location_name }}
                        </p>
                    </div>
                    <form action="{{ route('admin.meetings.duplicate-today', $lastApel->id) }}" method="POST" class="flex items-center gap-2 shrink-0">
                        @csrf
                        <input type="hidden" name="open_qr" value="1">
                        <button type="submit" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow transition cursor-pointer whitespace-nowrap">
                            ⚡ Duplikat Hari Ini + QR
                        </button>
                    </form>
                </div>
                @endif

                <!-- FORM SIMPEL -->
                <form id="quickApelForm" action="{{ route('admin.meetings.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <!-- Jenis Kegiatan: Apel / Upacara -->
                    <div class="grid grid-cols-2 gap-3">
                        <label id="apel_cat_label_apel" class="flex items-center justify-center gap-2 p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-orange-50/40">
                            <input type="radio" name="category" value="apel" class="hidden" {{ ($defaultPreset['category'] ?? 'apel') === 'apel' ? 'checked' : '' }} onchange="updateApelCategoryStyle('apel')">
                            <span class="text-lg">📣</span>
                            <span class="text-xs font-black uppercase tracking-wider">Apel</span>
                        </label>
                        <label id="apel_cat_label_upacara" class="flex items-center justify-center gap-2 p-3.5 border-2 rounded-2xl cursor-pointer transition-all hover:bg-red-50/40">
                            <input type="radio" name="category" value="upacara" class="hidden" {{ ($defaultPreset['category'] ?? 'apel') === 'upacara' ? 'checked' : '' }} onchange="updateApelCategoryStyle('upacara')">
                            <span class="text-lg">🇮🇩</span>
                            <span class="text-xs font-black uppercase tracking-wider">Upacara</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2 space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Judul Kegiatan</label>
                            <input type="text" name="title" id="apel_title" value="{{ old('title', $defaultPreset['title']) }}" required placeholder="Apel Pagi - {{ $todayLabel }}" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full focus:border-sipega-orange transition-all">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Tanggal</label>
                            <input type="date" name="date" id="apel_date" value="{{ old('date', $todayDate) }}" required class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full focus:border-sipega-orange transition-all" onchange="refreshApelTitleDate()">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Jam Mulai</label>
                            <input type="time" name="start_time" id="apel_start_time" value="{{ old('start_time', $defaultPreset['start_time']) }}" required class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-sipega-orange italic">Buka Absen</label>
                            <input type="time" name="open_time" id="apel_open_time" value="{{ old('open_time', $defaultPreset['open_time']) }}" class="border-2 border-orange-50 rounded-2xl p-3.5 text-sm font-bold w-full bg-orange-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-red-500 italic">Tutup Absen</label>
                            <input type="time" name="close_time" id="apel_close_time" value="{{ old('close_time', $defaultPreset['close_time']) }}" class="border-2 border-red-50 rounded-2xl p-3.5 text-sm font-bold w-full bg-red-50/30">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="md:col-span-2 space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Lokasi Pelaksanaan</label>
                            @if($locations->count() > 0)
                                <select name="location_name" id="apel_location_select" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-white" onchange="syncApelCoords(this, 'apel_lat_input', 'apel_lng_input')">
                                    @foreach($locations as $loc)
                                        <option
                                            value="{{ $loc->name }}"
                                            data-lat="{{ $loc->latitude }}"
                                            data-lng="{{ $loc->longitude }}"
                                            {{ ($defaultLocation && $defaultLocation->id === $loc->id) ? 'selected' : '' }}
                                        >
                                            {{ $loc->name }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="location_name" id="apel_location_select" value="{{ old('location_name', 'Halaman Kantor / Lapangan') }}" placeholder="Contoh: Halaman Kantor BPMP Kaltim" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full">
                                <p class="text-[10px] font-bold text-amber-600 mt-1">Belum ada titik GPS tersimpan. Anda tetap bisa langsung menyimpan, atau klik <b>+ Tambah Lokasi</b> untuk geofence akurat.</p>
                            @endif
                        </div>
                        <div class="space-y-1">
                            <label class="text-[9px] font-black uppercase text-gray-400">Radius GPS (Meter)</label>
                            <div class="relative">
                                <input type="number" name="geofence_radius" id="apel_radius_input" value="{{ old('geofence_radius', $defaultRadius) }}" min="20" max="5000" class="border-2 border-orange-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-orange-50/20 focus:border-sipega-orange">
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-[9px] font-black text-sipega-orange uppercase">M</span>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="lat" id="apel_lat_input" value="{{ $defaultLocation?->latitude ?? '' }}">
                    <input type="hidden" name="lng" id="apel_lng_input" value="{{ $defaultLocation?->longitude ?? '' }}">

                    <!-- OPSI LANJUTAN (COLLAPSED DEFAULT AGAR MUDAH & RINGKAS) -->
                    <div class="border border-gray-200 rounded-2xl overflow-hidden">
                        <button type="button" onclick="toggleApelAdvanced(this)" class="w-full flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 text-[11px] font-black text-sipega-navy uppercase tracking-wider transition cursor-pointer">
                            <span>⚙️ Opsi Lanjutan <span class="text-gray-400 font-bold normal-case">(Default: Seluruh Pegawai • Luring QR + GPS)</span></span>
                            <span id="apelAdvancedArrow">▾</span>
                        </button>
                        <div id="apelAdvancedPanel" class="hidden p-5 space-y-5 bg-white border-t border-gray-100">
                            <div class="space-y-1">
                                <label class="text-[9px] font-black uppercase text-gray-400">Uraian / Keterangan / Pembina (Opsional)</label>
                                <input type="text" name="agenda" id="apel_agenda" value="{{ old('agenda', $defaultPreset['agenda']) }}" placeholder="Contoh: Pembina Apel: Kepala Balai" class="border-2 border-gray-100 rounded-2xl p-3.5 text-xs font-bold w-full">
                            </div>

                            <!-- Mode Pelaksanaan -->
                            <div>
                                <label class="text-[10px] font-black uppercase text-sipega-navy mb-2 block tracking-widest">📡 Mode Pelaksanaan:</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <label id="apel_mode_lbl_luring" class="flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition">
                                        <input type="radio" name="mode" value="luring" checked class="hidden" onchange="toggleApelMode('luring')">
                                        <span class="text-[11px] font-black uppercase">🏢 Luring</span>
                                        <span class="text-[9px] text-gray-400 font-bold">QR + GPS</span>
                                    </label>
                                    <label id="apel_mode_lbl_hybrid" class="flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition">
                                        <input type="radio" name="mode" value="hybrid" class="hidden" onchange="toggleApelMode('hybrid')">
                                        <span class="text-[11px] font-black uppercase">🔀 Hybrid</span>
                                        <span class="text-[9px] text-gray-400 font-bold">QR + Redeem</span>
                                    </label>
                                    <label id="apel_mode_lbl_daring" class="flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition">
                                        <input type="radio" name="mode" value="daring" class="hidden" onchange="toggleApelMode('daring')">
                                        <span class="text-[11px] font-black uppercase">💻 Daring</span>
                                        <span class="text-[9px] text-gray-400 font-bold">Redeem Code</span>
                                    </label>
                                </div>
                                <div id="apel_online_fields" class="hidden mt-3 grid grid-cols-1 md:grid-cols-3 gap-3 bg-emerald-50/60 p-4 rounded-2xl border border-emerald-100">
                                    <div class="md:col-span-2 space-y-1">
                                        <label class="text-[9px] font-black uppercase text-emerald-800">Link Meeting (Opsional)</label>
                                        <input type="url" name="meeting_link" placeholder="https://zoom.us/j/..." class="border-2 border-emerald-100 rounded-xl p-3 text-xs font-bold w-full bg-white">
                                    </div>
                                    <div class="space-y-1">
                                        <label class="text-[9px] font-black uppercase text-emerald-800">Masa Aktif Kode</label>
                                        <select name="redeem_ttl_minutes" class="border-2 border-emerald-100 rounded-xl p-3 text-xs font-bold w-full bg-white">
                                            <option value="0">Ikuti Jam Buka/Tutup</option>
                                            <option value="15">15 Menit</option>
                                            <option value="30">30 Menit</option>
                                            <option value="60">60 Menit</option>
                                            <option value="120">2 Jam</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Target Peserta -->
                            <div>
                                <label class="text-[10px] font-black uppercase text-sipega-navy mb-2 block tracking-widest">👥 Peserta Wajib:</label>
                                <div class="grid grid-cols-2 gap-3 mb-3">
                                    <label id="apel_target_lbl_all" class="flex items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition">
                                        <input type="radio" name="target_type" value="All" checked class="hidden" onchange="toggleApelTarget('All')">
                                        <span class="text-xs font-black uppercase">Seluruh Pegawai</span>
                                    </label>
                                    <label id="apel_target_lbl_specific" class="flex items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition">
                                        <input type="radio" name="target_type" value="Specific" class="hidden" onchange="toggleApelTarget('Specific')">
                                        <span class="text-xs font-black uppercase">Peserta Tertentu</span>
                                    </label>
                                </div>
                                <div id="apel_user_selection_area" class="hidden space-y-2 bg-gray-50 p-4 rounded-2xl border border-gray-100 max-h-56 overflow-y-auto">
                                    <input type="text" placeholder="Cari nama pegawai..." oninput="filterApelCreateUsers(this.value)" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold bg-white">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                        @foreach($allUsers as $u)
                                        <label class="apel-create-user-item flex items-center gap-2.5 p-2.5 bg-white rounded-xl hover:bg-orange-50 cursor-pointer border border-gray-100" data-search="{{ mb_strtolower($u->name . ' ' . ($u->position ?? '')) }}">
                                            <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="rounded text-sipega-orange focus:ring-sipega-orange">
                                            <div class="flex flex-col min-w-0">
                                                <span class="text-[11px] font-black text-sipega-navy uppercase leading-none truncate">{{ $u->name }}</span>
                                                <span class="text-[9px] font-bold text-gray-400 truncate">{{ $u->position ?? 'Pegawai SIPEGA' }}</span>
                                            </div>
                                        </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TOMBOL AKSI UTAMA -->
                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <button type="submit" name="open_qr" value="1" class="flex-[2] bg-sipega-orange hover:bg-orange-600 text-white font-black py-4 px-6 rounded-2xl shadow-xl shadow-orange-200/70 transition-all hover:scale-[1.01] uppercase tracking-widest text-xs cursor-pointer">
                            🚀 Buat &amp; Tampilkan QR Sekarang
                        </button>
                        <button type="submit" name="open_qr" value="0" class="flex-1 bg-sipega-navy hover:bg-black text-white font-black py-4 px-6 rounded-2xl shadow-lg transition-all uppercase tracking-widest text-xs cursor-pointer">
                            💾 Simpan Saja
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <!-- TAB 2: PRESENSI (QR SCAN & REDEEM CODE) -->
            <div id="apelPanel_presensi" class="apel-tab-panel hidden grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-blue-600 p-8">
                    <h3 class="text-xl font-extrabold mb-3 text-sipega-navy">📍 Scan Presensi Apel / Upacara</h3>
                    <p class="text-gray-600 mb-5 text-xs font-medium leading-relaxed">Arahkan kamera ke QR Code yang ditampilkan petugas apel/upacara di lapangan atau layar (pastikan GPS HP aktif).</p>
                    <div onclick="startApelScanner()" class="p-6 border-4 border-dashed border-blue-200 rounded-3xl flex flex-col items-center justify-center bg-blue-50/50 hover:border-sipega-orange hover:bg-orange-50 transition-all cursor-pointer group shadow-inner">
                        <span class="text-5xl mb-3 group-hover:scale-110 transition-transform">📸</span>
                        <p class="text-sipega-navy font-black text-xs uppercase tracking-widest group-hover:text-sipega-orange">Aktifkan Kamera Scanner</p>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-emerald-600 p-8 flex flex-col justify-between">
                    <div>
                        <h3 class="text-xl font-extrabold mb-3 text-sipega-navy">🔑 Redeem Code (Hybrid / Daring)</h3>
                        <p class="text-gray-600 mb-5 text-xs font-medium leading-relaxed">Jika apel atau upacara berlangsung secara <b>Daring</b> atau <b>Hybrid</b>, masukkan kode dari petugas tanpa GPS.</p>
                    </div>
                    <form action="{{ route('attendance.redeem-code') }}" method="POST" class="space-y-3">
                        @csrf
                        <input
                            type="text"
                            name="redeem_code"
                            id="apel_redeem_code_input"
                            value="{{ old('redeem_code') }}"
                            maxlength="16"
                            autocomplete="off"
                            required
                            placeholder="CONTOH: ABCD-EFGH"
                            class="w-full border-2 border-emerald-200 rounded-2xl p-4 text-center text-lg font-black tracking-[0.2em] uppercase text-sipega-navy bg-emerald-50/40 focus:border-emerald-600 focus:ring-emerald-600"
                        >
                        <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black py-4 rounded-2xl shadow-lg transition uppercase tracking-widest text-xs cursor-pointer">
                            Klaim Kehadiran ✓
                        </button>
                    </form>
                </div>
            </div>

            <!-- TAB 3: RIWAYAT & KELOLA DAFTAR HADIR APEL / UPACARA -->
            <div id="apelPanel_riwayat" class="apel-tab-panel hidden bg-white overflow-hidden shadow-2xl sm:rounded-3xl border-t-[10px] border-sipega-navy p-6 md:p-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
                    <h3 class="text-xl font-extrabold text-sipega-navy">📜 Riwayat Apel &amp; Upacara</h3>
                    <div class="flex flex-wrap items-center gap-1.5" id="apelCategoryFilters">
                        <button type="button" data-cat-filter="all" onclick="filterApelByCategory('all')" class="apel-cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-sipega-navy text-white transition cursor-pointer">Semua</button>
                        <button type="button" data-cat-filter="apel" onclick="filterApelByCategory('apel')" class="apel-cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer">📣 Apel</button>
                        <button type="button" data-cat-filter="upacara" onclick="filterApelByCategory('upacara')" class="apel-cat-filter-btn px-3 py-1.5 rounded-xl text-[10px] font-black uppercase bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer">🇮🇩 Upacara</button>
                    </div>
                </div>

                @if($availableMeetings->count() > 0)
                <div class="mb-4">
                    <input
                        type="text"
                        id="apelSearchInput"
                        oninput="applyApelFilters()"
                        placeholder="🔍 Cari judul apel/upacara atau lokasi..."
                        class="w-full border-2 border-gray-100 rounded-2xl px-4 py-2.5 text-xs font-bold focus:border-sipega-orange focus:ring-0 bg-gray-50/60"
                    >
                </div>
                @endif

                <div class="space-y-4" id="apelCardsList">
                    @forelse($availableMeetings as $meeting)
                    @php
                        $cat = strtolower((string) ($meeting->category ?? 'apel'));
                        $catBadgeClass = $cat === 'upacara' ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-sipega-orange';
                        $catBadgeLabel = $cat === 'upacara' ? '🇮🇩 UPACARA' : '📣 APEL';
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
                    <div class="apel-card-item p-5 bg-gray-50 border border-gray-100 rounded-3xl hover:border-sipega-orange transition-all" data-category="{{ $cat }}" data-search="{{ mb_strtolower($meeting->title . ' ' . ($meeting->location_name ?? '')) }}">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-black text-gray-800 text-base uppercase italic tracking-tighter truncate">{{ $meeting->title }}</h4>
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    <span class="text-[9px] {{ $catBadgeClass }} px-2 py-0.5 rounded-md font-black uppercase">{{ $catBadgeLabel }}</span>
                                    <span class="text-[9px] bg-sipega-navy/5 text-sipega-navy px-2 py-0.5 rounded-md font-bold uppercase">📅 {{ \Carbon\Carbon::parse($meeting->date)->format('d/m/Y') }}</span>
                                    <span class="text-[9px] bg-sipega-navy/5 text-sipega-navy px-2 py-0.5 rounded-md font-bold uppercase">🕒 {{ substr((string) $meeting->start_time, 0, 5) }} WITA</span>
                                    <span class="text-[9px] {{ $modeBadgeClass }} px-2 py-0.5 rounded-md font-black uppercase">{{ $modeBadgeText }}</span>
                                    <span class="text-[9px] bg-white border border-gray-200 text-gray-700 px-2 py-0.5 rounded-md font-bold uppercase">📍 {{ $meeting->location_name ?? 'Belum diatur' }}</span>
                                    @if($openShort || $closeShort)
                                        <span class="text-[9px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md font-black uppercase">
                                            ⏱ {{ $openShort ?? '—' }}–{{ $closeShort ?? '—' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-nowrap items-center gap-1.5 shrink-0">
                                @if($isCommittee)
                                    <form action="{{ route('admin.meetings.duplicate-today', $meeting->id) }}" method="POST" class="inline" onsubmit="return confirm('Duplikat kegiatan ini untuk hari ini?')">
                                        @csrf
                                        <button type="submit" class="px-2.5 h-9 flex items-center justify-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-600 hover:text-white rounded-xl text-[10px] font-black uppercase transition cursor-pointer" title="Duplikat untuk Hari Ini">
                                            <span>🔁</span>
                                            <span class="hidden sm:inline">Ulang</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.meetings.qr', $meeting->id) }}" target="_blank" class="w-9 h-9 flex items-center justify-center bg-sipega-navy text-white rounded-xl shadow-sm hover:bg-black transition cursor-pointer" title="Tampilkan QR / Redeem">
                                        <span class="text-base">📱</span>
                                    </a>
                                    <a href="{{ route('admin.meetings.print-qr', $meeting->id) }}" target="_blank" class="w-9 h-9 flex items-center justify-center bg-white border border-sipega-navy text-sipega-navy rounded-xl shadow-sm hover:bg-sipega-navy hover:text-white transition cursor-pointer" title="Cetak Barcode">
                                        <span class="text-base">🖨️</span>
                                    </a>
                                    <button type="button" onclick="openApelEditModal({{ $meeting->id }})" class="w-9 h-9 flex items-center justify-center bg-orange-50 text-sipega-orange rounded-xl border border-orange-200 hover:bg-sipega-orange hover:text-white transition shadow-sm cursor-pointer" title="Edit">
                                        <span class="text-base">✏️</span>
                                    </button>
                                    @if(auth()->user()->role === 'Admin')
                                    <form action="{{ route('admin.meetings.destroy', $meeting->id) }}" method="POST" class="inline" onsubmit="return confirm('⚠️ Hapus daftar hadir ini secara permanen?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="w-9 h-9 flex items-center justify-center bg-red-50 text-red-600 rounded-xl border border-red-200 hover:bg-red-600 hover:text-white transition shadow-sm cursor-pointer" title="Hapus">
                                            <span class="text-base">🗑️</span>
                                        </button>
                                    </form>
                                    @endif
                                @endif
                                <a href="{{ route('admin.meetings.download-attendance', $meeting->id) }}" class="w-9 h-9 flex items-center justify-center bg-blue-600 text-white rounded-xl shadow-sm hover:bg-blue-800 transition cursor-pointer" title="Unduh Daftar Hadir PDF">
                                    <span class="text-base">📄</span>
                                </a>
                            </div>
                        </div>

                        <!-- Bar Ringkasan & Toggle Detail -->
                        <div class="mt-3 pt-3 border-t border-gray-200/80 flex flex-wrap items-center justify-between gap-2">
                            @if($mCounts)
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-black uppercase">
                                    <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700">Target: {{ $mCounts['invited'] }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-700">✓ Hadir: {{ $mCounts['hadir'] }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800">⚠ Belum: {{ $mCounts['absent_total'] }}</span>
                                    @if(($mCounts['dl'] ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-lg bg-sky-100 text-sky-800">🧳 DL: {{ $mCounts['dl'] }}</span>
                                    @endif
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
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Detail Apel / Upacara</span>
                            @endif

                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($meeting->agenda)
                                    <button type="button" onclick="toggleApelPanel('apelInfoPanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl bg-white border border-gray-200 hover:border-sipega-orange text-gray-700 text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                        📌 Keterangan <span data-arrow>▾</span>
                                    </button>
                                @endif
                                @if($isCommittee && $meeting->supportsRedeemCode())
                                    @php
                                        $formattedCode = $meeting->formattedRedeemCode();
                                        $codeExpired = $meeting->redeem_expires_at && now('Asia/Makassar')->greaterThan($meeting->redeem_expires_at);
                                    @endphp
                                    <button type="button" onclick="toggleApelPanel('apelRedeemPanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl {{ $codeExpired ? 'bg-rose-50 border-rose-300 text-rose-700' : 'bg-emerald-50 border-emerald-300 text-emerald-700' }} border hover:bg-emerald-600 hover:text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer">
                                        🔑 Redeem Code <span data-arrow>▾</span>
                                    </button>
                                @endif
                                @if($mSummary)
                                    <button type="button" onclick="toggleApelPanel('apelAbsencePanel_{{ $meeting->id }}', this)" class="px-2.5 py-1.5 rounded-xl bg-sipega-navy hover:bg-black text-white text-[10px] font-black uppercase tracking-wider transition cursor-pointer shadow-sm">
                                        📋 Peserta ({{ $mCounts['absent_total'] }}) <span data-arrow>{{ $autoOpenPanel ? '▴' : '▾' }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if($meeting->agenda)
                            <div id="apelInfoPanel_{{ $meeting->id }}" class="hidden mt-3 bg-white border border-gray-100 rounded-2xl p-4">
                                <p class="text-[10px] font-black text-sipega-orange uppercase tracking-widest mb-1">Uraian / Keterangan:</p>
                                <p class="text-sm text-gray-600 font-bold leading-relaxed">{{ $meeting->agenda }}</p>
                            </div>
                        @endif

                        @if($isCommittee && $meeting->supportsRedeemCode())
                            <div id="apelRedeemPanel_{{ $meeting->id }}" class="hidden mt-3 bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div>
                                    <p class="text-[9px] font-black text-emerald-700 uppercase tracking-widest">🔑 Redeem Code ({{ $meeting->modeLabel() }})</p>
                                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                        <span class="text-lg font-black tracking-[0.2em] text-sipega-navy bg-white border border-emerald-200 px-3 py-1 rounded-xl select-all">
                                            {{ $formattedCode ?: 'BELUM TERBIT' }}
                                        </span>
                                        @if($formattedCode)
                                            <button type="button" onclick="copyApelRedeemCode('{{ $formattedCode }}', this)" class="px-3 py-1.5 bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-xl text-[10px] font-black uppercase transition cursor-pointer">
                                                Salin
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                <form action="{{ route('admin.meetings.redeem-code.rotate', $meeting->id) }}" method="POST" class="flex flex-wrap items-center gap-2 shrink-0">
                                    @csrf
                                    <select name="ttl_minutes" class="border border-emerald-200 rounded-xl pl-3 pr-8 py-2 text-[10px] font-bold bg-white text-gray-700">
                                        <option value="0">Ikuti Jam Apel</option>
                                        <option value="15">15 Menit</option>
                                        <option value="30">30 Menit</option>
                                        <option value="60">60 Menit</option>
                                    </select>
                                    <button type="submit" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow cursor-pointer">
                                        ↻ Ganti Kode
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if($mSummary)
                            <div id="apelAbsencePanel_{{ $meeting->id }}" class="{{ $autoOpenPanel ? '' : 'hidden' }} mt-3 space-y-4">
                                @if($canApproveParticipants && $pendingRows->isNotEmpty())
                                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h5 class="text-xs font-black text-amber-900 uppercase tracking-wider">⏳ Persetujuan Pimpinan ({{ $pendingRows->count() }} Usulan)</h5>
                                                <p class="text-[10px] text-amber-800">Tinjau usulan status dari petugas untuk peserta yang tidak scan.</p>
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
                                                        <p class="text-[10px] text-gray-600 mt-0.5">Keterangan: <b>{{ $pRow->remark ?: '-' }}</b></p>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        <form action="{{ route('admin.meetings.participants.approve', $meeting->id) }}" method="POST">
                                                            @csrf
                                                            <input type="hidden" name="participant_id" value="{{ $pRow->participant->id }}">
                                                            <input type="hidden" name="decision" value="approved">
                                                            <button type="submit" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[10px] font-black cursor-pointer">✓ Setujui</button>
                                                        </form>
                                                        <form action="{{ route('admin.meetings.participants.approve', $meeting->id) }}" method="POST" class="flex items-center gap-1">
                                                            @csrf
                                                            <input type="hidden" name="participant_id" value="{{ $pRow->participant->id }}">
                                                            <input type="hidden" name="decision" value="rejected">
                                                            <input type="text" name="approval_note" placeholder="Alasan..." class="w-24 border border-gray-200 rounded-lg px-2 py-1 text-[10px]">
                                                            <button type="submit" class="px-2.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[10px] font-black cursor-pointer">✕ Tolak</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($absentRows->isEmpty())
                                    <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-center text-xs font-bold text-emerald-800">
                                        ✓ Seluruh peserta sudah melakukan scan kehadiran.
                                    </div>
                                @else
                                    <form action="{{ route('admin.meetings.participants.submit', $meeting->id) }}" method="POST" class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                                        @csrf
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <h5 class="text-xs font-black text-sipega-navy uppercase tracking-wider">Peserta Belum Scan ({{ $absentRows->count() }} Orang)</h5>
                                                <p class="text-[10px] text-gray-500">Tetapkan status (Izin / Tanpa Keterangan / Hadir manual) untuk diajukan ke Pimpinan.</p>
                                            </div>
                                            <button type="submit" class="px-4 py-2 bg-sipega-orange hover:bg-orange-600 text-white rounded-xl text-[10px] font-black uppercase tracking-wider shadow cursor-pointer">
                                                📨 Ajukan ke Pimpinan
                                            </button>
                                        </div>
                                        <div class="overflow-x-auto max-h-96 overflow-y-auto border border-slate-100 rounded-xl">
                                            <table class="w-full text-left text-[11px]">
                                                <thead class="bg-slate-50 text-[9px] font-black uppercase text-slate-500 sticky top-0">
                                                    <tr>
                                                        <th class="p-2.5">Nama Peserta</th>
                                                        <th class="p-2.5">Status Saat Ini</th>
                                                        <th class="p-2.5 w-40">Usulan Status</th>
                                                        <th class="p-2.5">Keterangan</th>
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
                                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-amber-100 text-amber-800">⏳ {{ $row->proposed_status }}</span>
                                                                @elseif($row->status === 'Izin')
                                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-blue-100 text-blue-700">✓ Izin</span>
                                                                @elseif($row->status === 'Tanpa Keterangan')
                                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-rose-100 text-rose-700">✗ Alpa</span>
                                                                @elseif($row->status === 'Hadir')
                                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-emerald-100 text-emerald-700">✓ Hadir</span>
                                                                @else
                                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-black bg-slate-100 text-slate-600">Belum Scan</span>
                                                                @endif
                                                            </td>
                                                            <td class="p-2.5">
                                                                <select name="participants[{{ $row->user_id }}][proposed_status]" class="w-full rounded-lg border-slate-200 text-[10px] font-bold py-1.5 px-2">
                                                                    <option value="">-- Biarkan --</option>
                                                                    <option value="Izin" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Izin') ? 'selected' : '' }}>Izin</option>
                                                                    <option value="Tanpa Keterangan" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Tanpa Keterangan') ? 'selected' : '' }}>Tanpa Keterangan</option>
                                                                    <option value="Hadir" {{ ($row->approval_status === 'pending' && $row->proposed_status === 'Hadir') ? 'selected' : '' }}>Hadir (Manual)</option>
                                                                </select>
                                                            </td>
                                                            <td class="p-2.5">
                                                                <input type="text" name="participants[{{ $row->user_id }}][remark]" value="{{ $row->remark }}" maxlength="255" placeholder="Dinas luar, sakit, dll..." class="w-full rounded-lg border-slate-200 text-[10px] py-1.5 px-2">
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
                    </div>
                    @empty
                    <div class="text-center py-12 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-200 space-y-3">
                        <span class="text-4xl block">🇮🇩</span>
                        <p class="text-gray-500 text-xs font-bold uppercase tracking-widest">Belum ada daftar hadir apel atau upacara.</p>
                        @if($isCommittee)
                            <button type="button" onclick="switchApelTab('buat')" class="px-5 py-2.5 bg-sipega-orange hover:bg-orange-600 text-white rounded-xl text-[11px] font-black uppercase tracking-wider shadow cursor-pointer">
                                ⚡ Buat Apel / Upacara Pertama
                            </button>
                        @endif
                    </div>
                    @endforelse
                    <div id="apelNoFilterMatch" class="hidden text-center py-8 bg-gray-50 rounded-3xl border-2 border-dashed border-gray-200">
                        <p class="text-gray-500 text-xs font-bold uppercase tracking-wider">Tidak ada apel/upacara yang cocok dengan filter.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: TAMBAH LOKASI -->
    <div id="apelLocationModal" class="fixed inset-0 bg-sipega-navy/90 backdrop-blur-md z-[100] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-lg shadow-2xl overflow-hidden relative border-t-[10px] border-sipega-orange p-8">
            <button type="button" onclick="closeApelLocationModal()" class="absolute top-6 right-6 w-10 h-10 flex items-center justify-center bg-gray-50 text-gray-400 rounded-full hover:bg-red-50 hover:text-red-500 cursor-pointer">
                <span class="text-xl font-bold">✕</span>
            </button>
            <h3 class="text-xl font-black text-sipega-navy italic uppercase mb-6">📍 Tambah Lokasi Apel / Upacara</h3>
            <div class="space-y-4">
                <div>
                    <label class="text-[10px] font-black uppercase text-gray-400 mb-1 block">Nama Lokasi</label>
                    <input type="text" id="apel_loc_name" placeholder="E.g. Lapangan Utama BPMP Kaltim" class="w-full border-2 border-gray-100 rounded-2xl p-4 text-sm font-bold bg-gray-50/50">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-gray-400 mb-1 block">Latitude</label>
                        <input type="text" id="apel_loc_lat" placeholder="-0.123456" class="w-full border-2 border-gray-100 rounded-2xl p-4 text-xs font-black bg-orange-50/20">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-gray-400 mb-1 block">Longitude</label>
                        <input type="text" id="apel_loc_lng" placeholder="117.123456" class="w-full border-2 border-gray-100 rounded-2xl p-4 text-xs font-black bg-orange-50/20">
                    </div>
                </div>
                <button type="button" id="detectApelLocBtn" onclick="detectApelCurrentLocation()" class="w-full bg-sipega-navy text-white font-black py-3.5 rounded-2xl hover:bg-black transition uppercase tracking-widest text-[10px] cursor-pointer">
                    🎯 Ambil Lokasi Saya Sekarang
                </button>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeApelLocationModal()" class="flex-1 bg-gray-100 text-gray-600 font-black py-4 rounded-2xl uppercase text-[10px] cursor-pointer">Batal</button>
                    <button type="button" id="saveApelLocBtn" onclick="saveApelNewLocation()" class="flex-[2] bg-sipega-orange text-white font-black py-4 rounded-2xl shadow-lg uppercase text-[11px] cursor-pointer">Simpan Lokasi 💾</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: QR SCANNER -->
    <div id="apelScannerModal" class="fixed inset-0 bg-black/90 backdrop-blur-md z-[110] hidden flex flex-col items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-[3rem] overflow-hidden shadow-2xl relative">
            <div class="bg-sipega-navy p-6 text-white text-center">
                <h3 class="text-lg font-black uppercase tracking-tighter italic">Scanner Apel / Upacara</h3>
                <p class="text-[9px] opacity-70 font-bold uppercase tracking-widest">Arahkan Kamera ke QR Code Petugas</p>
            </div>
            <div id="apelReader" class="w-full aspect-square bg-black"></div>
            <div class="p-8 text-center bg-gray-50 border-t border-gray-100">
                <div id="apelScannerStatus" class="mb-4 text-xs font-bold text-gray-500 italic">Mencari Kamera...</div>
                <button type="button" onclick="stopApelScanner()" class="w-full bg-red-600 text-white font-black py-4 rounded-2xl shadow-xl hover:bg-black transition uppercase tracking-widest text-[10px] cursor-pointer">
                    BATAL / TUTUP KAMERA ✕
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL: EDIT APEL / UPACARA -->
    @if($isCommittee)
    <div id="editApelModal" class="fixed inset-0 bg-sipega-navy/80 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[2.5rem] w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl p-8 border-t-[10px] border-sipega-navy">
            <h3 class="text-2xl font-black text-sipega-navy mb-6 italic uppercase tracking-tighter">✏️ Edit Apel / Upacara</h3>
            <form id="editApelForm" method="POST" class="space-y-5">
                @csrf @method('PUT')
                <input type="hidden" name="sync_participants" value="1">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Jenis</label>
                        <select name="category" id="edit_apel_category" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-white">
                            <option value="apel">📣 Apel</option>
                            <option value="upacara">🇮🇩 Upacara</option>
                        </select>
                    </div>
                    <div class="md:col-span-2 space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Judul Kegiatan</label>
                        <input type="text" name="title" id="edit_apel_title" required class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full">
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="col-span-2 md:col-span-1 space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Tanggal</label>
                        <input type="date" name="date" id="edit_apel_date" required class="border-2 border-gray-100 rounded-2xl p-3.5 text-xs font-bold w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Mulai</label>
                        <input type="time" name="start_time" id="edit_apel_start_time" required class="border-2 border-gray-100 rounded-2xl p-3.5 text-xs font-bold w-full">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-sipega-orange">Buka</label>
                        <input type="time" name="open_time" id="edit_apel_open_time" class="border-2 border-orange-50 rounded-2xl p-3.5 text-xs font-bold w-full bg-orange-50/30">
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-red-500">Tutup</label>
                        <input type="time" name="close_time" id="edit_apel_close_time" class="border-2 border-red-50 rounded-2xl p-3.5 text-xs font-bold w-full bg-red-50/30">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Mode</label>
                        <select name="mode" id="edit_apel_mode" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-white" onchange="toggleEditApelMode(this.value)">
                            <option value="luring">🏢 Luring (QR + GPS)</option>
                            <option value="hybrid">🔀 Hybrid (QR + Redeem Code)</option>
                            <option value="daring">💻 Daring (Redeem Code)</option>
                        </select>
                    </div>
                    <div class="space-y-1" id="edit_apel_link_wrapper">
                        <label class="text-[9px] font-black uppercase text-emerald-700">Link Meeting (Opsional)</label>
                        <input type="url" name="meeting_link" id="edit_apel_meeting_link" placeholder="https://zoom.us/j/..." class="border-2 border-emerald-100 rounded-2xl p-3.5 text-xs font-bold w-full bg-emerald-50/30">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2 space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Lokasi</label>
                        @if($locations->count() > 0)
                            <select name="location_name" id="edit_apel_location" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-white" onchange="syncApelCoords(this, 'edit_apel_lat', 'edit_apel_lng')">
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->name }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" name="location_name" id="edit_apel_location" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full">
                        @endif
                    </div>
                    <div class="space-y-1">
                        <label class="text-[9px] font-black uppercase text-gray-400">Radius (m)</label>
                        <input type="number" name="geofence_radius" id="edit_apel_radius" class="border-2 border-orange-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-orange-50/20">
                    </div>
                </div>
                <input type="hidden" name="lat" id="edit_apel_lat">
                <input type="hidden" name="lng" id="edit_apel_lng">
                <div class="space-y-1">
                    <label class="text-[9px] font-black uppercase text-gray-400">Uraian / Keterangan</label>
                    <input type="text" name="agenda" id="edit_apel_agenda" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full">
                </div>
                <div class="space-y-2">
                    <label class="text-[9px] font-black uppercase text-gray-400">Target Peserta</label>
                    <select name="target_type" id="edit_apel_target_type" class="border-2 border-gray-100 rounded-2xl p-3.5 text-sm font-bold w-full bg-white" onchange="toggleEditApelTarget(this.value)">
                        <option value="All">Seluruh Pegawai</option>
                        <option value="Specific">Peserta Tertentu</option>
                    </select>
                    <div id="edit_apel_user_area" class="hidden max-h-48 overflow-y-auto bg-gray-50 p-3 rounded-2xl border border-gray-100 grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach($allUsers as $u)
                        <label class="flex items-center gap-2 p-2 bg-white rounded-xl border border-gray-100 text-[11px] font-bold cursor-pointer">
                            <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="edit-apel-user-checkbox rounded text-sipega-orange">
                            <span class="truncate">{{ $u->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeApelEditModal()" class="flex-1 bg-gray-100 text-gray-600 font-black py-4 rounded-2xl uppercase text-[10px] cursor-pointer">Batal</button>
                    <button type="submit" class="flex-[2] bg-sipega-navy text-white font-black py-4 rounded-2xl shadow-xl uppercase text-[10px] cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @push('scripts')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        const APEL_IS_COMMITTEE = {{ $isCommittee ? 'true' : 'false' }};
        const APEL_PRESETS = @json($presets);
        const APEL_MEETINGS = @json($availableMeetings);
        const APEL_DEFAULT_PRESET_KEY = @json($defaultPreset['key']);

        let apelCategoryFilter = 'all';
        let apelQrInstance = null;
        let apelIsScanning = false;

        function formatIndoDate(dateStr) {
            if (!dateStr) return '';
            const parts = dateStr.split('-').map(Number);
            if (parts.length !== 3) return dateStr;
            const d = new Date(parts[0], parts[1] - 1, parts[2]);
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return `${days[d.getDay()]}, ${String(d.getDate()).padStart(2, '0')} ${months[d.getMonth()]} ${d.getFullYear()}`;
        }

        function applyApelPreset(key) {
            const preset = APEL_PRESETS.find(p => p.key === key);
            if (!preset) return;

            const dateVal = document.getElementById('apel_date')?.value || '';
            const dateLabel = formatIndoDate(dateVal);
            const prefix = preset.title.split(' - ')[0];

            const titleEl = document.getElementById('apel_title');
            if (titleEl) titleEl.value = dateLabel ? `${prefix} - ${dateLabel}` : preset.title;
            const startEl = document.getElementById('apel_start_time');
            if (startEl) startEl.value = preset.start_time;
            const openEl = document.getElementById('apel_open_time');
            if (openEl) openEl.value = preset.open_time;
            const closeEl = document.getElementById('apel_close_time');
            if (closeEl) closeEl.value = preset.close_time;
            const agendaEl = document.getElementById('apel_agenda');
            if (agendaEl) agendaEl.value = preset.agenda;

            const radio = document.querySelector(`input[name="category"][value="${preset.category}"]`);
            if (radio) radio.checked = true;
            updateApelCategoryStyle(preset.category);

            document.querySelectorAll('.apel-preset-btn').forEach(btn => {
                const active = btn.dataset.presetKey === key;
                btn.classList.toggle('border-sipega-orange', active);
                btn.classList.toggle('bg-orange-50', active);
                btn.classList.toggle('shadow-md', active);
                btn.classList.toggle('border-gray-100', !active);
                btn.classList.toggle('bg-gray-50/70', !active);
            });
        }

        function refreshApelTitleDate() {
            const titleEl = document.getElementById('apel_title');
            const dateEl = document.getElementById('apel_date');
            if (!titleEl || !dateEl || !dateEl.value) return;
            if (titleEl.value.includes(' - ')) {
                const prefix = titleEl.value.split(' - ')[0];
                titleEl.value = `${prefix} - ${formatIndoDate(dateEl.value)}`;
            }
        }

        function updateApelCategoryStyle(cat) {
            const apelLbl = document.getElementById('apel_cat_label_apel');
            const upacaraLbl = document.getElementById('apel_cat_label_upacara');
            if (apelLbl) {
                const active = cat === 'apel';
                apelLbl.classList.toggle('border-sipega-orange', active);
                apelLbl.classList.toggle('bg-orange-50', active);
                apelLbl.classList.toggle('text-sipega-navy', active);
                apelLbl.classList.toggle('border-gray-100', !active);
                apelLbl.classList.toggle('text-gray-400', !active);
            }
            if (upacaraLbl) {
                const active = cat === 'upacara';
                upacaraLbl.classList.toggle('border-red-500', active);
                upacaraLbl.classList.toggle('bg-red-50', active);
                upacaraLbl.classList.toggle('text-red-700', active);
                upacaraLbl.classList.toggle('border-gray-100', !active);
                upacaraLbl.classList.toggle('text-gray-400', !active);
            }
        }

        function toggleApelAdvanced(btn) {
            const panel = document.getElementById('apelAdvancedPanel');
            const arrow = document.getElementById('apelAdvancedArrow');
            if (!panel) return;
            const willOpen = panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !willOpen);
            if (arrow) arrow.innerText = willOpen ? '▴' : '▾';
        }

        function toggleApelMode(mode) {
            ['luring', 'hybrid', 'daring'].forEach(m => {
                const lbl = document.getElementById('apel_mode_lbl_' + m);
                if (!lbl) return;
                const active = m === mode;
                lbl.classList.toggle('border-sipega-orange', active && m === 'luring');
                lbl.classList.toggle('bg-orange-50/40', active && m === 'luring');
                lbl.classList.toggle('border-purple-500', active && m === 'hybrid');
                lbl.classList.toggle('bg-purple-50/40', active && m === 'hybrid');
                lbl.classList.toggle('border-emerald-500', active && m === 'daring');
                lbl.classList.toggle('bg-emerald-50/40', active && m === 'daring');
                lbl.classList.toggle('border-gray-100', !active);
            });
            const online = document.getElementById('apel_online_fields');
            if (online) online.classList.toggle('hidden', mode === 'luring');
        }

        function toggleApelTarget(target) {
            const allLbl = document.getElementById('apel_target_lbl_all');
            const specLbl = document.getElementById('apel_target_lbl_specific');
            const area = document.getElementById('apel_user_selection_area');
            if (allLbl) {
                allLbl.classList.toggle('border-sipega-navy', target === 'All');
                allLbl.classList.toggle('bg-sipega-navy/5', target === 'All');
                allLbl.classList.toggle('border-gray-100', target !== 'All');
            }
            if (specLbl) {
                specLbl.classList.toggle('border-sipega-orange', target === 'Specific');
                specLbl.classList.toggle('bg-orange-50/40', target === 'Specific');
                specLbl.classList.toggle('border-gray-100', target !== 'Specific');
            }
            if (area) area.classList.toggle('hidden', target !== 'Specific');
        }

        function filterApelCreateUsers(q) {
            const needle = (q || '').toLowerCase().trim();
            document.querySelectorAll('.apel-create-user-item').forEach(el => {
                const hay = el.dataset.search || '';
                el.classList.toggle('hidden', needle !== '' && !hay.includes(needle));
            });
        }

        function syncApelCoords(select, latId, lngId) {
            if (!select || select.tagName !== 'SELECT') return;
            const opt = select.options[select.selectedIndex];
            const latEl = document.getElementById(latId);
            const lngEl = document.getElementById(lngId);
            if (latEl) latEl.value = opt?.dataset?.lat || '';
            if (lngEl) lngEl.value = opt?.dataset?.lng || '';
        }

        function switchApelTab(tab, updateUrl = true) {
            const allowed = APEL_IS_COMMITTEE ? ['buat', 'presensi', 'riwayat'] : ['presensi', 'riwayat'];
            if (!allowed.includes(tab)) {
                tab = allowed[0];
            }
            ['buat', 'presensi', 'riwayat'].forEach(t => {
                const p = document.getElementById('apelPanel_' + t);
                if (p) p.classList.toggle('hidden', t !== tab);
            });
            document.querySelectorAll('.apel-tab-btn').forEach(btn => {
                const active = btn.dataset.apelTab === tab;
                btn.classList.toggle('bg-sipega-navy', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('shadow-md', active);
                btn.classList.toggle('bg-gray-50', !active);
                btn.classList.toggle('text-gray-600', !active);
                const badge = btn.querySelector('.apel-tab-badge');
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
                window.history.replaceState({}, '', url.toString());
            }
        }

        function toggleApelPanel(panelId, btn) {
            const panel = document.getElementById(panelId);
            if (!panel) return;
            const willOpen = panel.classList.contains('hidden');
            panel.classList.toggle('hidden', !willOpen);
            const arrow = btn ? btn.querySelector('[data-arrow]') : null;
            if (arrow) arrow.innerText = willOpen ? '▴' : '▾';
        }

        function filterApelByCategory(cat) {
            apelCategoryFilter = cat;
            document.querySelectorAll('.apel-cat-filter-btn').forEach(b => {
                const active = b.dataset.catFilter === cat;
                b.classList.toggle('bg-sipega-navy', active);
                b.classList.toggle('text-white', active);
                b.classList.toggle('bg-gray-100', !active);
                b.classList.toggle('text-gray-600', !active);
            });
            applyApelFilters();
        }

        function applyApelFilters() {
            const searchEl = document.getElementById('apelSearchInput');
            const q = searchEl ? searchEl.value.toLowerCase().trim() : '';
            const cards = document.querySelectorAll('#apelCardsList .apel-card-item');
            let visible = 0;
            cards.forEach(c => {
                const catOk = apelCategoryFilter === 'all' || c.dataset.category === apelCategoryFilter;
                const txtOk = q === '' || (c.dataset.search || '').includes(q);
                const show = catOk && txtOk;
                c.classList.toggle('hidden', !show);
                if (show) visible++;
            });
            const empty = document.getElementById('apelNoFilterMatch');
            if (empty) empty.classList.toggle('hidden', cards.length === 0 || visible > 0);
        }

        function copyApelRedeemCode(code, btn) {
            if (!code) return;
            const done = () => {
                const orig = btn.innerText;
                btn.innerText = 'Tersalin ✓';
                setTimeout(() => { btn.innerText = orig; }, 2000);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(done).catch(() => prompt('Salin Redeem Code:', code));
            } else {
                prompt('Salin Redeem Code:', code);
            }
        }

        // Modal Lokasi
        function openApelLocationModal() {
            document.getElementById('apelLocationModal')?.classList.remove('hidden');
        }
        function closeApelLocationModal() {
            document.getElementById('apelLocationModal')?.classList.add('hidden');
        }
        function detectApelCurrentLocation() {
            const btn = document.getElementById('detectApelLocBtn');
            if (!navigator.geolocation) return alert('Browser Anda tidak mendukung GPS.');
            btn.disabled = true;
            btn.innerText = '⏳ Mendeteksi...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    document.getElementById('apel_loc_lat').value = pos.coords.latitude;
                    document.getElementById('apel_loc_lng').value = pos.coords.longitude;
                    btn.innerText = '✅ Lokasi Terdeteksi';
                    btn.disabled = false;
                },
                (err) => {
                    alert('Gagal mendeteksi lokasi: ' + err.message);
                    btn.innerText = '🎯 Ambil Lokasi Saya Sekarang';
                    btn.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
        async function saveApelNewLocation() {
            const name = document.getElementById('apel_loc_name').value;
            const lat = document.getElementById('apel_loc_lat').value;
            const lng = document.getElementById('apel_loc_lng').value;
            if (!name || !lat || !lng) return alert('Lengkapi nama lokasi, latitude, dan longitude.');
            const btn = document.getElementById('saveApelLocBtn');
            btn.disabled = true;
            btn.innerText = 'Menyimpan...';
            try {
                const res = await fetch("{{ route('admin.locations.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ name, latitude: lat, longitude: lng })
                });
                const json = await res.json();
                if (json.success) {
                    alert('✅ ' + json.message);
                    window.location.reload();
                } else {
                    alert('❌ ' + (json.message || 'Gagal menyimpan lokasi.'));
                    btn.disabled = false;
                    btn.innerText = 'Simpan Lokasi 💾';
                }
            } catch (e) {
                alert('Koneksi gagal saat menyimpan lokasi.');
                btn.disabled = false;
                btn.innerText = 'Simpan Lokasi 💾';
            }
        }

        // Modal Edit
        function openApelEditModal(id) {
            const m = APEL_MEETINGS.find(item => item.id == id);
            if (!m) return;
            const form = document.getElementById('editApelForm');
            form.action = `{{ url('/') }}/admin/meetings/${id}`;
            document.getElementById('edit_apel_category').value = (m.category || 'apel').toLowerCase();
            document.getElementById('edit_apel_title').value = m.title || '';
            document.getElementById('edit_apel_date').value = m.date || '';
            document.getElementById('edit_apel_start_time').value = (m.start_time || '').substring(0, 5);
            document.getElementById('edit_apel_open_time').value = (m.open_time || '').substring(0, 5);
            document.getElementById('edit_apel_close_time').value = (m.close_time || '').substring(0, 5);
            const mode = (m.mode || 'luring').toLowerCase();
            document.getElementById('edit_apel_mode').value = mode;
            document.getElementById('edit_apel_meeting_link').value = m.meeting_link || '';
            toggleEditApelMode(mode);
            const locEl = document.getElementById('edit_apel_location');
            if (locEl) locEl.value = m.location_name || '';
            document.getElementById('edit_apel_lat').value = m.gps_lat || '';
            document.getElementById('edit_apel_lng').value = m.gps_lng || '';
            document.getElementById('edit_apel_radius').value = m.geofence_radius || 150;
            document.getElementById('edit_apel_agenda').value = m.agenda || '';
            const target = m.target_type || 'All';
            document.getElementById('edit_apel_target_type').value = target;
            toggleEditApelTarget(target);
            const invitedIds = (m.participants || []).map(p => Number(p.user_id));
            document.querySelectorAll('.edit-apel-user-checkbox').forEach(cb => {
                cb.checked = invitedIds.includes(Number(cb.value));
            });
            document.getElementById('editApelModal')?.classList.remove('hidden');
        }
        function closeApelEditModal() {
            document.getElementById('editApelModal')?.classList.add('hidden');
        }
        function toggleEditApelMode(mode) {
            const w = document.getElementById('edit_apel_link_wrapper');
            if (w) w.classList.toggle('hidden', mode === 'luring');
        }
        function toggleEditApelTarget(target) {
            const area = document.getElementById('edit_apel_user_area');
            if (area) area.classList.toggle('hidden', target !== 'Specific');
        }

        // QR Scanner
        function getApelDeviceId() {
            let id = localStorage.getItem('sipega_id');
            if (!id) {
                id = 'WEB-' + Math.random().toString(36).substring(2, 10);
                localStorage.setItem('sipega_id', id);
            }
            return id;
        }
        function getApelPosition() {
            return new Promise((resolve, reject) => {
                if (!("geolocation" in navigator)) return reject(new Error('GPS tidak didukung browser.'));
                navigator.geolocation.getCurrentPosition(
                    resolve,
                    (err) => {
                        if (err && err.code === 1) return reject(err);
                        navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: false, timeout: 10000, maximumAge: 30000 });
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            });
        }
        async function startApelScanner() {
            const modal = document.getElementById('apelScannerModal');
            const status = document.getElementById('apelScannerStatus');
            modal.classList.remove('hidden');
            status.innerText = 'Menyiapkan Kamera & GPS...';
            if (apelQrInstance) {
                try { await apelQrInstance.stop(); } catch (e) {}
            }
            apelQrInstance = new Html5Qrcode('apelReader');
            const cfg = { fps: 15, qrbox: { width: 250, height: 250 }, aspectRatio: 1.0 };
            try {
                await apelQrInstance.start({ facingMode: 'environment' }, cfg, onApelScanSuccess);
                status.innerText = 'Kamera Aktif. Arahkan ke QR Code.';
            } catch (e) {
                try {
                    await apelQrInstance.start({ facingMode: 'user' }, cfg, onApelScanSuccess);
                    status.innerText = 'Kamera Depan Aktif. Silakan Scan.';
                } catch (err2) {
                    alert('Kamera tidak dapat diakses. Periksa izin browser.');
                    stopApelScanner();
                }
            }
        }
        async function stopApelScanner() {
            if (apelQrInstance && apelQrInstance.isScanning) {
                try { await apelQrInstance.stop(); apelQrInstance.clear(); } catch (e) {}
            }
            document.getElementById('apelScannerModal')?.classList.add('hidden');
        }
        async function onApelScanSuccess(decodedText) {
            if (apelIsScanning) return;
            apelIsScanning = true;
            try {
                const data = JSON.parse(decodedText);
                if (!data.id || !data.token) throw new Error('Format QR tidak valid.');
                await stopApelScanner();
                let pos;
                try {
                    pos = await getApelPosition();
                } catch (geoErr) {
                    alert('❌ Gagal mendeteksi GPS. Aktifkan lokasi HP Anda.');
                    apelIsScanning = false;
                    return startApelScanner();
                }
                const res = await fetch("{{ route('attendance.check-in') }}", {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        meeting_id: data.id,
                        token: data.token,
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        accuracy: Number.isFinite(pos.coords.accuracy) ? pos.coords.accuracy : 0,
                        device_id: getApelDeviceId()
                    })
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok && json.success) {
                    alert('✅ BERHASIL: ' + json.message);
                    return window.location.reload();
                }
                alert('❌ GAGAL: ' + (json.message || 'Presensi ditolak.'));
                apelIsScanning = false;
                startApelScanner();
            } catch (e) {
                alert('⚠️ QR Code bukan milik sistem resmi SIPEGA.');
                apelIsScanning = false;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (APEL_IS_COMMITTEE) {
                updateApelCategoryStyle((document.querySelector('input[name="category"]:checked') || {}).value || 'apel');
                toggleApelMode('luring');
                toggleApelTarget('All');
                const activePresetBtn = document.querySelector(`.apel-preset-btn[data-preset-key="${APEL_DEFAULT_PRESET_KEY}"]`);
                if (activePresetBtn) {
                    activePresetBtn.classList.add('border-sipega-orange', 'bg-orange-50', 'shadow-md');
                    activePresetBtn.classList.remove('border-gray-100', 'bg-gray-50/70');
                }
            }

            const params = new URLSearchParams(window.location.search);
            const paramTab = params.get('tab');
            const hasRedeemOld = {{ old('redeem_code') !== null ? 'true' : 'false' }};
            const hasPending = {{ ($canApproveParticipants && $totalPendingApprovals > 0) ? 'true' : 'false' }};
            const hasCreated = {{ session()->has('created_meeting_id') ? 'true' : 'false' }};

            let initialTab = APEL_IS_COMMITTEE ? 'buat' : 'presensi';
            if (paramTab && ['buat', 'presensi', 'riwayat'].includes(paramTab)) {
                initialTab = paramTab;
            } else if (hasRedeemOld) {
                initialTab = 'presensi';
            } else if (hasPending || hasCreated) {
                initialTab = 'riwayat';
            }
            switchApelTab(initialTab, false);

            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            if (isMobile) {
                document.getElementById('mobileApelScannerBadge')?.classList.remove('hidden');
            }
        });
    </script>
    @endpush
</x-app-layout>
