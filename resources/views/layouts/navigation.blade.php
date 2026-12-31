<style>
    .sipega-brand-subtitle {
        display: none;
    }
    @media (min-width: 1536px) {
        .sipega-brand-subtitle {
            display: block;
        }
    }
    .glass-nav-shell {
        position: relative;
        z-index: 9999;
        background: linear-gradient(180deg, #0b1528 0%, #0f1e38 100%);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 6px 24px rgba(2, 6, 23, 0.24);
    }
    .sipega-nav-container {
        max-width: 1520px;
        margin: 0 auto;
        padding: 0 1.25rem;
    }
    .sipega-nav-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-height: 76px;
        padding: 8px 0;
        gap: 16px;
    }
    .sipega-nav-left {
        display: flex;
        align-items: center;
        flex: 1 1 0%;
        min-width: 0;
    }
    .glass-pill-dock {
        position: relative;
        z-index: 9999;
        display: none;
        max-width: 100%;
        background: rgba(255, 255, 255, 0.06);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.11);
        border-radius: 9999px;
        padding: 5px;
        margin-left: 18px;
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.09);
    }
    @media (min-width: 640px) {
        .glass-pill-dock {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
        }
    }
    .glass-pill-slider {
        position: absolute;
        left: 0;
        top: 0;
        width: 0;
        height: 0;
        opacity: 0;
        z-index: 0;
        border-radius: 9999px;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.92) 0%, rgba(29, 78, 216, 0.96) 100%);
        border: 1px solid rgba(191, 219, 254, 0.28);
        box-shadow: 0 2px 12px rgba(29, 78, 216, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.22);
        pointer-events: none;
    }
    .glass-pill-slider.is-ready {
        transition: left 0.16s cubic-bezier(0.2, 0.9, 0.3, 1),
                    top 0.16s cubic-bezier(0.2, 0.9, 0.3, 1),
                    width 0.16s cubic-bezier(0.2, 0.9, 0.3, 1),
                    height 0.16s cubic-bezier(0.2, 0.9, 0.3, 1),
                    opacity 0.12s ease;
    }
    .glass-pill-btn {
        position: relative;
        z-index: 1;
        border-radius: 9999px;
        padding: 8px 14px;
        font-size: 13.5px;
        font-weight: 600;
        letter-spacing: -0.005em;
        line-height: 1.25;
        color: rgba(226, 232, 240, 0.8);
        transition: color 0.16s ease, transform 0.14s ease;
    }
    .glass-pill-btn:hover,
    .glass-pill-btn[data-nav-active="true"] {
        color: #ffffff;
    }
    .glass-pill-btn:active {
        transform: scale(0.98);
    }
    .sipega-user-meta {
        display: none;
    }
    @media (min-width: 768px) {
        .sipega-user-meta {
            display: block;
            line-height: 1.25;
        }
    }
    .sipega-user-name {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #f1f5f9;
        max-width: 155px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sipega-user-role {
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: #94a3b8;
        max-width: 155px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .sipega-user-trigger {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 5px 10px 5px 5px;
        border-radius: 9999px;
        transition: background-color 0.16s ease;
    }
    .sipega-user-trigger:hover {
        background-color: rgba(255, 255, 255, 0.08);
    }
    .sipega-user-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        color: #eff6ff;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.38), rgba(30, 64, 175, 0.55));
        border: 1px solid rgba(147, 197, 253, 0.32);
        flex-shrink: 0;
    }
</style>

<nav x-data="{ open: false }" class="glass-nav-shell">
    <!-- Primary Navigation Menu -->
    <div class="sipega-nav-container">
        <div class="sipega-nav-row">
            <div class="sipega-nav-left">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <x-application-logo class="block h-9 w-auto fill-current text-white" />
                        <div class="sipega-brand-subtitle border-l border-white/15 pl-3">
                            <div class="text-white font-bold tracking-tight leading-none" style="font-size: 16px;">SIPEGA</div>
                            <div class="font-medium tracking-wider uppercase mt-0.5" style="font-size: 10px; color: rgba(148, 163, 184, 0.9);">BPMP Kaltim</div>
                        </div>
                    </a>
                </div>

                <!-- Navigation Links (Menu Utama: Executive Glass Pill + Sliding Indicator) -->
                <div id="sipegaPillDock"
                     x-data="glassPillNav()"
                     class="glass-pill-dock">
                    <div id="sipegaPillSlider" class="glass-pill-slider"></div>

                    <!-- 01. HOME (3 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_home'))
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button data-nav-active="{{ request()->routeIs('dashboard', 'home.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('dashboard', 'home.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Home</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-sipega-navy uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-slate-50">
                                <span>01. Home</span>
                                <span class="text-[7px] bg-sipega-navy text-white px-1.5 py-0.5 rounded font-black">BERANDA</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_dashboard', 'menu_home'))
                            <x-dropdown-link :href="route('dashboard')" class="text-[11px] font-bold py-2 text-sipega-navy flex items-center justify-between">
                                <span>Dashboard</span>
                                <span class="text-[8px] bg-sipega-navy text-white px-2 py-0.5 rounded-full font-black">UTAMA</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_notifications', 'menu_home'))
                            <x-dropdown-link :href="route('home.notifications')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>Notifikasi</span>
                                <span class="text-[8px] bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded font-bold">INFO</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_announcements', 'menu_home'))
                            <x-dropdown-link :href="route('home.announcements')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>Pengumuman</span>
                                <span class="text-[8px] bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-bold">RESMI</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 02. ARSIP (5 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_arsip'))
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button data-nav-active="{{ request()->routeIs('arsip.*', 'documents.index') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('arsip.*', 'documents.index') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Arsip</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-sipega-navy uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-slate-50">
                                <span>02. Arsip</span>
                                <span class="text-[7px] bg-sipega-orange text-white px-1.5 py-0.5 rounded font-black">DOKUMEN</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_pribadi', 'menu_arsip'))
                            <x-dropdown-link :href="route('arsip.pribadi')" class="text-[11px] font-bold py-2 text-sipega-navy">Arsip Pribadi</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_surat', 'menu_arsip'))
                            <x-dropdown-link :href="route('arsip.surat')" class="text-[11px] font-bold py-2">Arsip Surat</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_kepegawaian', 'menu_arsip'))
                            <x-dropdown-link :href="route('arsip.kepegawaian')" class="text-[11px] font-bold py-2">Arsip Kepegawaian</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_kedinasan', 'menu_arsip'))
                            <x-dropdown-link :href="route('arsip.kedinasan')" class="text-[11px] font-bold py-2">Arsip Kedinasan</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_pencarian', 'menu_arsip'))
                            <x-dropdown-link :href="route('arsip.pencarian')" class="text-[11px] font-bold py-2 border-t border-gray-50 text-sipega-orange">Pencarian Arsip</x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 03. KINERJA (4 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_kinerja'))
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button data-nav-active="{{ request()->routeIs('agenda.*', 'evidence.*', 'schedules.*', 'performance.daily') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('agenda.*', 'evidence.*', 'schedules.*', 'performance.daily') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Kinerja</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-50 mb-1 bg-slate-50">03. Kinerja (SKP & RHK)</div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_rhk', 'menu_kinerja'))
                            <x-dropdown-link :href="route('agenda.index', ['open_rhk' => 1])" onclick="if(typeof openModal === 'function' && document.getElementById('rhkModal')){ openModal('rhkModal'); event.preventDefault(); }" class="text-[11px] font-bold py-2.5 flex items-center justify-between text-sipega-navy hover:bg-slate-50">
                                <span>Kelola RHK</span>
                                @if(auth()->check())
                                    <span class="text-[9px] font-black bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full">
                                        {{ auth()->user()->rhks->count() }}
                                    </span>
                                @endif
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_agenda', 'menu_kinerja'))
                            <x-dropdown-link :href="route('agenda.index')" class="text-[11px] font-bold py-2.5">Realisasi Agenda</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_evidence', 'menu_kinerja'))
                            <x-dropdown-link :href="route('evidence.index')" class="text-[11px] font-bold py-2.5 text-sipega-navy bg-sipega-orange/5">Bukti Fisik SKP</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_individu', 'menu_kinerja'))
                            <x-dropdown-link :href="route('schedules.index')" class="text-[11px] font-bold py-2.5">Agenda Individu</x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 04. PRESENSI (5 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_presensi'))
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button data-nav-active="{{ request()->routeIs('attendance.daily', 'attendance.log', 'attendance.index', 'attendance.apel', 'attendance.summary', 'admin.meetings.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('attendance.daily', 'attendance.log', 'attendance.index', 'attendance.apel', 'attendance.summary', 'admin.meetings.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Presensi</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-sky-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-sky-50/60">
                                <span>04. Presensi</span>
                                <span class="text-[7px] bg-sky-600 text-white px-1.5 py-0.5 rounded font-black">ABSENSI</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_harian', 'menu_presensi'))
                            <x-dropdown-link :href="route('attendance.daily')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-sky-50">Presensi Harian</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_log', 'menu_presensi'))
                            <x-dropdown-link :href="route('attendance.log')" class="text-[11px] font-bold py-2">Log Presensi</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_meeting', 'menu_presensi'))
                            <x-dropdown-link :href="route('attendance.index')" class="text-[11px] font-bold py-2">Presensi Rapat / Kegiatan</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_apel', 'menu_presensi'))
                            <x-dropdown-link :href="route('attendance.apel')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-orange-50 flex items-center justify-between">
                                <span>Daftar Hadir Apel / Upacara</span>
                                <span class="text-[8px] bg-sipega-orange text-white px-1.5 py-0.5 rounded font-black">APEL</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_rekap', 'menu_presensi'))
                            <x-dropdown-link :href="route('attendance.summary')" class="text-[11px] font-bold py-2 border-t border-gray-50">Rekapitulasi Presensi</x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 05. PRESENSI & KEDINASAN (3 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_presensi_kedinasan'))
                    <x-dropdown align="left" width="64">
                        <x-slot name="trigger">
                            <button title="05. Presensi &amp; Kedinasan"
                                    data-nav-active="{{ request()->routeIs('attendance.recap', 'letters.*', 'travel-reports.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('attendance.recap', 'letters.*', 'travel-reports.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Kedinasan</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-cyan-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-cyan-50/60">
                                <span>05. Presensi &amp; Kedinasan</span>
                                <span class="text-[7px] bg-cyan-600 text-white px-1.5 py-0.5 rounded font-black">DINAS</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_laporan_harian', 'menu_presensi_kedinasan'))
                            <x-dropdown-link :href="route('attendance.recap')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-sky-50 flex items-center justify-between">
                                <span>Laporan Harian (Log Presensi)</span>
                                <span class="text-[8px] bg-blue-600 text-white px-2 py-0.5 rounded-full font-black">LOG</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_letters', 'menu_presensi_kedinasan'))
                            <x-dropdown-link :href="route('letters.index')" class="text-[11px] font-bold py-2">SK &amp; Surat Tugas</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_travel', 'menu_presensi_kedinasan'))
                            <x-dropdown-link :href="route('travel-reports.index')" class="text-[11px] font-bold py-2 text-sipega-navy bg-sipega-orange/5 flex items-center justify-between">
                                <span>Laporan Perjalanan Dinas</span>
                                <span class="text-[8px] bg-sipega-orange text-white px-2 py-0.5 rounded-full font-black">LAPORAN</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 06. TUNJANGAN KINERJA (TUKIN) (6 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_tukin'))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="06. Tunjangan Kinerja (Tukin)"
                                    data-nav-active="{{ request()->routeIs('tukin.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('tukin.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Tukin</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-emerald-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-emerald-50/60">
                                <span>06. Tunjangan Kinerja (Tukin)</span>
                                <span class="text-[7px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">14/2025</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_dashboard', 'menu_tukin'))
                            <x-dropdown-link :href="route('tukin.dashboard')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-emerald-50">Dashboard Tukin</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_perhitungan', 'menu_tukin'))
                                @if(auth()->user() && auth()->user()->role !== 'Pegawai' && auth()->user()->canManageTukin())
                                    <x-dropdown-link :href="route('tukin.index')" class="text-[11px] font-bold py-2 text-emerald-900 bg-emerald-50/70 hover:bg-emerald-100">Perhitungan Tukin</x-dropdown-link>
                                @else
                                    <x-dropdown-link :href="route('tukin.pegawai')" class="text-[11px] font-bold py-2 text-emerald-900 hover:bg-emerald-50">Perhitungan Tukin</x-dropdown-link>
                                @endif
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_komponen', 'menu_tukin'))
                            <x-dropdown-link :href="route('tukin.komponen')" class="text-[11px] font-bold py-2">Komponen Potongan</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_rekapitulasi', 'menu_tukin'))
                            <x-dropdown-link :href="route('tukin.rekapitulasi')" class="text-[11px] font-bold py-2">Rekapitulasi Tukin</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_riwayat', 'menu_tukin'))
                            <x-dropdown-link :href="route('tukin.riwayat')" class="text-[11px] font-bold py-2">Riwayat Tukin</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_laporan', 'menu_tukin'))
                            <x-dropdown-link :href="route('tukin.laporan')" class="text-[11px] font-bold py-2 border-t border-gray-50">Laporan Tukin</x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- 07. TOOLS DIGITAL (2 Submenu) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_tools_digital'))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="07. Tools Digital"
                                    data-nav-active="{{ request()->routeIs('qrcode.*', 'tools.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('qrcode.*', 'tools.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Tools</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-violet-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-violet-50/60">
                                <span>07. Tools Digital</span>
                                <span class="text-[7px] bg-violet-600 text-white px-1.5 py-0.5 rounded font-black">DIGITAL</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_qrcode', 'menu_tools_digital'))
                            <x-dropdown-link :href="route('qrcode.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-violet-50">Pembuat QR Code</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_notulen', 'menu_tools_digital'))
                            <x-dropdown-link :href="route('tools.notulen.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-violet-50">Notulen</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_drive', 'menu_tools_digital'))
                            <x-dropdown-link :href="route('tools.drive')" class="text-[11px] font-bold py-2">Drive Pegawai</x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- MIK (MONITORING IZIN KARYAWAN) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_mik'))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="Monitoring Izin Karyawan"
                                    data-nav-active="{{ request()->routeIs('mik.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('mik.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>MiK</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-[#0070ba] uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-blue-50/70">
                                <span class="flex items-center gap-1.5"><span>🏢</span> Monitoring Izin Karyawan</span>
                                <span class="text-[7px] bg-[#0070ba] text-white px-1.5 py-0.5 rounded font-black">TERTIB</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_dashboard', 'menu_mik'))
                            <x-dropdown-link :href="route('mik.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-blue-50 flex items-center justify-between">
                                <span>Dashboard MiK (Statistik Izin Keluar)</span>
                                <span class="text-[8px] bg-[#0070ba] text-white px-2 py-0.5 rounded-full font-black">UTAMA</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_form_kantor', 'menu_mik'))
                            <x-dropdown-link :href="route('mik.form_kantor')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>Form_Kantor (Izin Keluar Kantor)</span>
                                <span class="text-[8px] bg-sky-100 text-sky-800 px-1.5 py-0.5 rounded font-bold">Kantor</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_form_ruangan', 'menu_mik'))
                            <x-dropdown-link :href="route('mik.form_ruangan')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>Form_Ruangan (Izin Keluar Ruangan)</span>
                                <span class="text-[8px] bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-bold">Ruangan</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_approvals', 'menu_mik') && auth()->user()?->canApproveMik())
                            <x-dropdown-link :href="route('mik.approvals')" class="text-[11px] font-bold py-2 flex items-center justify-between border-t border-gray-50">
                                <span>Persetujuan Izin MiK (Ketua GM / Kasubag / Kepala)</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">APPROVAL</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- CUTI (ADMINISTRASI CUTI ASN) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_cuti'))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="Administrasi Cuti ASN"
                                    data-nav-active="{{ request()->routeIs('leaves.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('leaves.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Cuti</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-amber-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-amber-50/60">
                                <span>Administrasi Cuti ASN</span>
                                <span class="text-[7px] bg-amber-600 text-white px-1.5 py-0.5 rounded font-black">BKN</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_index', 'menu_cuti'))
                            <x-dropdown-link :href="route('leaves.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-amber-50 flex items-center justify-between">
                                <span>Kelola Data Cuti</span>
                                <span class="text-[8px] bg-sipega-orange text-white px-2 py-0.5 rounded-full font-black">CUTI</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_create', 'menu_cuti'))
                            <x-dropdown-link :href="route('leaves.create')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>+ Ajukan Cuti Baru</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">FORM</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_approvals', 'menu_cuti') && auth()->user()?->isPimpinanOrAdmin())
                            <x-dropdown-link :href="route('leaves.approvals')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span>Persetujuan Cuti</span>
                                <span class="text-[8px] bg-blue-600 text-white px-1.5 py-0.5 rounded font-black">APPROVAL</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_balances', 'menu_cuti') && auth()->user() && in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator']))
                            <x-dropdown-link :href="route('leaves.balances')" class="text-[11px] font-bold py-2 text-emerald-800 flex items-center justify-between border-t border-gray-50">
                                <span>Saldo Cuti Satker</span>
                                <span class="text-[8px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-bold">KUOTA</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- PIKET PELAYANAN (ULT & PERPUSTAKAAN) -->
                    @if(\App\Models\Setting::isMenuEnabled('menu_piket'))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="Piket Pelayanan ULT &amp; Perpustakaan"
                                    data-nav-active="{{ request()->routeIs('piket.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('piket.*') ? 'text-white' : 'text-slate-200/80 hover:text-white' }}">
                                <span>Piket</span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-emerald-700 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-emerald-50/50">
                                <span>Piket Pelayanan ULT &amp; Perpus</span>
                                <span class="text-[7px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">TAHUNAN</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_dashboard', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.dashboard')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-emerald-50 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>📊</span> Dashboard Piket</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-2 py-0.5 rounded-full font-black">UTAMA</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_calendar', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.schedules.calendar')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>📅</span> Kalender Piket</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_schedules', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.schedules.index')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>🗓️</span> Pengaturan Jadwal</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_conflicts', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.conflicts.index')" class="text-[11px] font-bold py-2 text-rose-700 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>⚠️</span> Deteksi Konflik</span>
                                <span class="text-[8px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-black">OTOMATIS</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_replacements', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.replacements.index')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>🔄</span> Penggantian Petugas</span>
                                <span class="text-[8px] bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded font-bold">3 Level</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_swaps', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.swaps.index')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>🔀</span> Tukar Jadwal</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_monitoring', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.monitoring.index')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>📡</span> Monitoring &amp; Presensi</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_officers', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.officers.index')" class="text-[11px] font-bold py-2 flex items-center justify-between border-t border-gray-50">
                                <span class="flex items-center gap-2"><span>👥</span> Data Petugas Piket</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_reports', 'menu_piket'))
                            <x-dropdown-link :href="route('piket.reports.index')" class="text-[11px] font-bold py-2 flex items-center justify-between">
                                <span class="flex items-center gap-2"><span>📈</span> Laporan &amp; Rekapitulasi</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif

                    <!-- ADMIN (MUNCUL UNTUK ADMIN, PIMPINAN, KASUBAG, KEPEGAWAIAN, KETUA GM) -->
                    @if(auth()->user() && auth()->user()->role === 'Kasubag')
                    <!-- MENU KHUSUS KASUBAG: SURAT KHUSUS -->
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button title="Surat Khusus (Khusus Level Kasubag)"
                                    data-nav-active="{{ request()->routeIs('special-letters.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('special-letters.*') ? 'text-white' : 'text-slate-200/85 hover:text-white' }}">
                                <span class="flex items-center gap-1.5">
                                    <span style="width:6px;height:6px;border-radius:9999px;background:#10b981;display:inline-block;"></span>
                                    <span>Surat Khusus</span>
                                </span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-emerald-800 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-emerald-50/70">
                                <span>Surat Khusus Kasubag</span>
                                <span class="text-[7px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">DL</span>
                            </div>
                            <x-dropdown-link :href="route('special-letters.index')" class="text-[11px] font-bold py-2.5 text-sipega-navy hover:bg-emerald-50 flex items-center justify-between">
                                <span>Daftar Surat Khusus</span>
                                <span class="text-[8px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-black">KHUSUS</span>
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('special-letters.create')" class="text-[11px] font-bold py-2.5 text-emerald-800 hover:bg-emerald-50 flex items-center justify-between">
                                <span>+ Buat Surat Khusus Baru</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-1.5 py-0.5 rounded font-black">BARU</span>
                            </x-dropdown-link>
                        </x-slot>
                    </x-dropdown>
                    @endif

                    @if(\App\Models\Setting::isMenuEnabled('menu_admin') && auth()->user() && (auth()->user()->isPimpinanOrAdmin() || auth()->user()->isOperatorKepegawaian() || auth()->user()->hasRole('Ketua GM')))
                    <x-dropdown align="right" width="64">
                        <x-slot name="trigger">
                            <button data-nav-active="{{ request()->routeIs('leader.*', 'evidence.monthly*', 'travel.*', 'admin.calendar.*', 'duty-simulation.*', 'performance.recap', 'performance.recalculate', 'performance.pdf', 'attendance.import.*', 'admin.attendance.*', 'pimpinan.auto_evaluation.*', 'users.*', 'settings.*', 'smartpengaturan', 'rbac.*', 'reward.*') ? 'true' : 'false' }}"
                                    class="glass-pill-btn inline-flex items-center focus:outline-none whitespace-nowrap {{ request()->routeIs('leader.*', 'evidence.monthly*', 'travel.*', 'admin.calendar.*', 'duty-simulation.*', 'performance.recap', 'performance.recalculate', 'performance.pdf', 'attendance.import.*', 'admin.attendance.*', 'pimpinan.auto_evaluation.*', 'users.*', 'settings.*', 'smartpengaturan', 'rbac.*', 'reward.*') ? 'text-white' : 'text-slate-200/85 hover:text-white' }}">
                                <span class="flex items-center gap-1.5">
                                    <span style="width:6px;height:6px;border-radius:9999px;background:#f59e0b;display:inline-block;"></span>
                                    <span>Admin</span>
                                </span>
                                <svg class="ms-1 h-3 w-3 opacity-55" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                            </button>
                        </x-slot>
                        <x-slot name="content">
                            <div class="px-4 py-2 text-[8px] font-black text-rose-700 uppercase tracking-widest border-b border-gray-50 mb-1 flex items-center justify-between bg-rose-50/60">
                                <span>Peralatan Pimpinan &amp; Kepegawaian</span>
                                <span class="text-[7px] bg-rose-600 text-white px-1.5 py-0.5 rounded font-black">MONITORING</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_auto_eval', 'menu_admin') && in_array(auth()->user()->role, ['Pimpinan', 'Admin', 'Kasubag']))
                            <x-dropdown-link :href="route('pimpinan.auto_evaluation.index')" class="text-[11px] font-bold py-2.5 text-amber-950 bg-amber-50/90 hover:bg-amber-100 flex items-center justify-between">
                                <span>Otomatisasi Penilaian (Jam 24:00)</span>
                                <span class="text-[8px] bg-red-600 text-white px-2 py-0.5 rounded-full font-black">AUTO</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_monitoring', 'menu_admin'))
                            <x-dropdown-link :href="route('leader.agenda.index')" class="text-[11px] font-bold py-2.5 flex items-center justify-between">
                                <span>Monitoring &amp; Penilaian Pegawai</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_monthly_evidence', 'menu_admin'))
                            <x-dropdown-link :href="route('evidence.monthly')" class="text-[11px] font-bold py-2.5 text-sipega-navy bg-blue-50/70 hover:bg-blue-100 flex items-center justify-between">
                                <span>Monitoring Bukti Fisik Bulanan</span>
                                <span class="text-[8px] bg-blue-600 text-white px-2 py-0.5 rounded-full font-black">BUKTI</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_performance_recap', 'menu_admin'))
                            <x-dropdown-link :href="route('performance.recap')" class="text-[11px] font-bold py-2.5 text-emerald-800 bg-emerald-50/70 hover:bg-emerald-100 flex items-center justify-between">
                                <span>Raport Capaian Pegawai</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-2 py-0.5 rounded-full font-black">SKOR</span>
                            </x-dropdown-link>
                            @endif

                            <div class="px-4 py-2 text-[8px] font-black text-gray-400 uppercase tracking-widest border-y border-gray-50 my-1 flex items-center justify-between bg-slate-50">
                                <span>Operasional Kehadiran &amp; ST</span>
                                <span class="text-[7px] bg-slate-200 text-slate-700 px-1.5 py-0.5 rounded font-bold">ADMIN</span>
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_attendance_manage', 'menu_admin'))
                            <x-dropdown-link :href="route('admin.attendance.manage')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-orange-50 flex items-center justify-between">
                                <span>Kelola Kehadiran Pegawai</span>
                                <span class="text-[8px] bg-sipega-orange text-white px-2 py-0.5 rounded-full font-black">KELOLA</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_import_presence', 'menu_admin'))
                            <x-dropdown-link :href="route('attendance.import.index')" class="text-[11px] font-bold py-2 text-emerald-800 hover:bg-emerald-50 flex items-center justify-between">
                                <span>Import Log (SIPEGA-Check)</span>
                                <span class="text-[8px] bg-emerald-600 text-white px-2 py-0.5 rounded-full font-black">SYNC</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_simulation', 'menu_admin'))
                            <x-dropdown-link :href="route('duty-simulation.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-orange-50 flex items-center justify-between">
                                <span>Simulasi Beban Surat Tugas</span>
                                <span class="text-[8px] bg-sipega-orange text-white px-2 py-0.5 rounded-full font-black">SIMULASI</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_travel_recap', 'menu_admin'))
                            <x-dropdown-link :href="route('travel.recap')" class="text-[11px] font-bold py-2">Rekap Dinas Luar</x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_calendar', 'menu_admin'))
                            <x-dropdown-link :href="route('admin.calendar.index')" class="text-[11px] font-bold py-2">Kalender Kerja Dinas</x-dropdown-link>
                            @endif

                            <div class="px-4 py-2 text-[8px] font-black text-gray-400 uppercase tracking-widest border-y border-gray-50 my-1 bg-slate-50">
                                Master Data &amp; Sistem
                            </div>
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_users', 'menu_admin'))
                            <x-dropdown-link :href="route('users.index')" class="text-[11px] font-bold py-2 text-sipega-navy hover:bg-orange-50/50 flex items-center justify-between">
                                <span>Data Pegawai (NIP &amp; Satker)</span>
                                <span class="text-[8px] bg-sipega-navy text-white px-2 py-0.5 rounded-full font-black">NIP</span>
                            </x-dropdown-link>
                            @endif
                            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_settings', 'menu_admin'))
                            <x-dropdown-link :href="route('settings.index')" class="text-[11px] font-bold py-2 text-sipega-navy bg-amber-50/70 hover:bg-amber-100 flex items-center justify-between border-t border-amber-200/60">
                                <span class="flex items-center gap-1.5">
                                    <span class="text-sm">⚙️</span>
                                    <span class="font-black text-sipega-navy">Smart Pengaturan</span>
                                </span>
                                <span class="text-[8px] bg-amber-500 text-white px-2 py-0.5 rounded-full font-black tracking-wider">SISTEM</span>
                            </x-dropdown-link>
                            @endif
                        </x-slot>
                    </x-dropdown>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-3 shrink-0">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        @php
                            $navUser = Auth::user();
                            $navAvatarUrl = $navUser?->profile_photo_url;
                            $userInitials = $navUser?->initials ?? 'U';
                        @endphp
                        <button class="sipega-user-trigger focus:outline-none text-left">
                            @if($navAvatarUrl)
                                <img src="{{ $navAvatarUrl }}" alt="{{ $navUser->name }}" class="sipega-user-avatar" style="object-fit: cover; padding: 0;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <span class="sipega-user-avatar" style="display: none;">{{ $userInitials }}</span>
                            @else
                                <span class="sipega-user-avatar">{{ $userInitials }}</span>
                            @endif
                            <span class="sipega-user-meta">
                                <span class="sipega-user-name">{{ Auth::user()->name }}</span>
                                <span class="sipega-user-role">{{ Auth::user()->role }}</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0" style="color: #94a3b8;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        @if(auth()->user() && in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator', 'Kepegawaian']))
                        <x-dropdown-link :href="route('settings.index')">
                            {{ __('⚙️ Smart Pengaturan') }}
                        </x-dropdown-link>
                        @endif

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-gray-100 shadow-2xl">
        <div class="pt-2 pb-3 space-y-1 bg-white">
            <!-- 01: HOME (3 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_home'))
            <div class="px-6 py-3.5 text-[9px] font-black text-sipega-navy bg-slate-50 uppercase tracking-[0.2em] border-y border-gray-100 flex items-center gap-2">
                <span>🏠</span> 01. HOME
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_dashboard', 'menu_home'))
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-xs font-bold py-2.5 ps-8">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_notifications', 'menu_home'))
            <x-responsive-nav-link :href="route('home.notifications')" :active="request()->routeIs('home.notifications')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Notifikasi') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_home_announcements', 'menu_home'))
            <x-responsive-nav-link :href="route('home.announcements')" :active="request()->routeIs('home.announcements')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Pengumuman') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 02: ARSIP (5 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_arsip'))
            <div class="px-6 py-3.5 text-[9px] font-black text-sipega-orange bg-orange-50/70 uppercase tracking-[0.2em] border-y border-orange-100 flex items-center gap-2 mt-2">
                <span>📁</span> 02. ARSIP
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_pribadi', 'menu_arsip'))
            <x-responsive-nav-link :href="route('arsip.pribadi')" :active="request()->routeIs('arsip.pribadi', 'documents.index')" class="text-xs font-bold py-2.5 ps-8">
                {{ __('Arsip Pribadi') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_surat', 'menu_arsip'))
            <x-responsive-nav-link :href="route('arsip.surat')" :active="request()->routeIs('arsip.surat')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Arsip Surat') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_kepegawaian', 'menu_arsip'))
            <x-responsive-nav-link :href="route('arsip.kepegawaian')" :active="request()->routeIs('arsip.kepegawaian')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Arsip Kepegawaian') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_kedinasan', 'menu_arsip'))
            <x-responsive-nav-link :href="route('arsip.kedinasan')" :active="request()->routeIs('arsip.kedinasan')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Arsip Kedinasan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_arsip_pencarian', 'menu_arsip'))
            <x-responsive-nav-link :href="route('arsip.pencarian')" :active="request()->routeIs('arsip.pencarian')" class="text-xs font-semibold py-2.5 ps-8 text-sipega-orange">
                {{ __('Pencarian Arsip') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 03: KINERJA (4 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_kinerja'))
            <div class="px-6 py-3.5 text-[9px] font-black text-gray-500 uppercase tracking-[0.2em] border-y border-gray-100 flex items-center gap-2 mt-2 bg-slate-50">
                03. KINERJA
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_rhk', 'menu_kinerja'))
            <x-responsive-nav-link :href="route('agenda.index', ['open_rhk' => 1])" onclick="if(typeof openModal === 'function' && document.getElementById('rhkModal')){ openModal('rhkModal'); event.preventDefault(); }" :active="request()->has('open_rhk')" class="text-xs font-semibold py-2.5 ps-8 flex items-center justify-between">
                <span>Kelola RHK</span>
                @if(auth()->check())
                    <span class="text-[9px] font-black bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full me-4">
                        {{ auth()->user()->rhks->count() }}
                    </span>
                @endif
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_agenda', 'menu_kinerja'))
            <x-responsive-nav-link :href="route('agenda.index')" :active="request()->routeIs('agenda.index') && !request()->has('open_rhk')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Realisasi Agenda') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_evidence', 'menu_kinerja'))
            <x-responsive-nav-link :href="route('evidence.index')" :active="request()->routeIs('evidence.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Bukti Fisik SKP') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kinerja_individu', 'menu_kinerja'))
            <x-responsive-nav-link :href="route('schedules.index')" :active="request()->routeIs('schedules.index')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Agenda Individu') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 04: PRESENSI (5 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_presensi'))
            <div class="px-6 py-3.5 text-[9px] font-black text-sky-800 bg-sky-50 uppercase tracking-[0.2em] border-y border-sky-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>⏱️</span> 04. PRESENSI
                </span>
                <span class="text-[8px] bg-sky-600 text-white px-2 py-0.5 rounded font-black">PRESENSI</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_harian', 'menu_presensi'))
            <x-responsive-nav-link :href="route('attendance.daily')" :active="request()->routeIs('attendance.daily')" class="text-xs font-bold py-2.5 ps-8">
                {{ __('Presensi Harian') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_log', 'menu_presensi'))
            <x-responsive-nav-link :href="route('attendance.log')" :active="request()->routeIs('attendance.log')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Log Presensi') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_meeting', 'menu_presensi'))
            <x-responsive-nav-link :href="route('attendance.index')" :active="request()->routeIs('attendance.index')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Presensi Rapat / Kegiatan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_apel', 'menu_presensi'))
            <x-responsive-nav-link :href="route('attendance.apel')" :active="request()->routeIs('attendance.apel')" class="text-xs font-semibold py-2.5 ps-8 text-sipega-orange">
                {{ __('Daftar Hadir Apel / Upacara') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_presensi_rekap', 'menu_presensi'))
            <x-responsive-nav-link :href="route('attendance.summary')" :active="request()->routeIs('attendance.summary')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Rekapitulasi Presensi') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 05: PRESENSI & KEDINASAN (3 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_presensi_kedinasan'))
            <div class="px-6 py-3.5 text-[9px] font-black text-cyan-800 bg-cyan-50 uppercase tracking-[0.2em] border-y border-cyan-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>🧳</span> 05. PRESENSI &amp; KEDINASAN
                </span>
                <span class="text-[8px] bg-cyan-600 text-white px-2 py-0.5 rounded font-black">DINAS</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_laporan_harian', 'menu_presensi_kedinasan'))
            <x-responsive-nav-link :href="route('attendance.recap')" :active="request()->routeIs('attendance.recap')" class="text-xs font-bold py-2.5 ps-8 text-blue-700">
                {{ __('Laporan Harian (Log Presensi)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_letters', 'menu_presensi_kedinasan'))
            <x-responsive-nav-link :href="route('letters.index')" :active="request()->routeIs('letters.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('SK & Surat Tugas') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_kedinasan_travel', 'menu_presensi_kedinasan'))
            <x-responsive-nav-link :href="route('travel-reports.index')" :active="request()->routeIs('travel-reports.*')" class="text-xs font-semibold py-2.5 ps-8 text-sipega-orange">
                {{ __('Laporan Perjalanan Dinas') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 06: TUNJANGAN KINERJA (TUKIN) (6 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_tukin'))
            <div class="px-6 py-3.5 text-[9px] font-black text-emerald-800 bg-emerald-50 uppercase tracking-[0.2em] border-y border-emerald-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>💰</span> 06. TUNJANGAN KINERJA (TUKIN)
                </span>
                <span class="text-[8px] bg-emerald-600 text-white px-2 py-0.5 rounded font-black">14/2025</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_dashboard', 'menu_tukin'))
            <x-responsive-nav-link :href="route('tukin.dashboard')" :active="request()->routeIs('tukin.dashboard')" class="text-xs font-bold py-2.5 ps-8">
                {{ __('Dashboard Tukin') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_perhitungan', 'menu_tukin'))
                @if(auth()->user() && auth()->user()->role !== 'Pegawai' && auth()->user()->canManageTukin())
                <x-responsive-nav-link :href="route('tukin.index')" :active="request()->routeIs('tukin.index', 'tukin.calculate')" class="text-xs font-bold py-2.5 ps-8 text-emerald-800">
                    {{ __('Perhitungan Tukin') }}
                </x-responsive-nav-link>
                @else
                <x-responsive-nav-link :href="route('tukin.pegawai')" :active="request()->routeIs('tukin.pegawai', 'tukin.my', 'tukin.index')" class="text-xs font-bold py-2.5 ps-8 text-emerald-800">
                    {{ __('Perhitungan Tukin') }}
                </x-responsive-nav-link>
                @endif
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_komponen', 'menu_tukin'))
            <x-responsive-nav-link :href="route('tukin.komponen')" :active="request()->routeIs('tukin.komponen')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Komponen Potongan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_rekapitulasi', 'menu_tukin'))
            <x-responsive-nav-link :href="route('tukin.rekapitulasi')" :active="request()->routeIs('tukin.rekapitulasi')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Rekapitulasi Tukin') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_riwayat', 'menu_tukin'))
            <x-responsive-nav-link :href="route('tukin.riwayat')" :active="request()->routeIs('tukin.riwayat')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Riwayat Tukin') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tukin_laporan', 'menu_tukin'))
            <x-responsive-nav-link :href="route('tukin.laporan')" :active="request()->routeIs('tukin.laporan')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Laporan Tukin') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- 07: TOOLS DIGITAL (2 Submenu) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_tools_digital'))
            <div class="px-6 py-3.5 text-[9px] font-black text-violet-800 bg-violet-50 uppercase tracking-[0.2em] border-y border-violet-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>🧰</span> 07. TOOLS DIGITAL
                </span>
                <span class="text-[8px] bg-violet-600 text-white px-2 py-0.5 rounded font-black">TOOLS</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_qrcode', 'menu_tools_digital'))
            <x-responsive-nav-link :href="route('qrcode.index')" :active="request()->routeIs('qrcode.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Pembuat QR Code') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_notulen', 'menu_tools_digital'))
            <x-responsive-nav-link :href="route('tools.notulen.index')" :active="request()->routeIs('tools.notulen.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Notulen') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_tools_drive', 'menu_tools_digital'))
            <x-responsive-nav-link :href="route('tools.drive')" :active="request()->routeIs('tools.drive')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Drive Pegawai') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- MIK (MONITORING IZIN KARYAWAN) -->
            @if(\App\Models\Setting::isMenuEnabled('menu_mik'))
            <div class="px-6 py-3.5 text-[9px] font-black text-[#0070ba] bg-blue-50 uppercase tracking-[0.2em] border-y border-blue-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>🏢</span> MIK
                </span>
                <span class="text-[8px] bg-[#0070ba] text-white px-2 py-0.5 rounded font-black">TERTIB</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_dashboard', 'menu_mik'))
            <x-responsive-nav-link :href="route('mik.index')" :active="request()->routeIs('mik.index')" class="text-xs font-bold py-2.5 ps-8 text-[#0070ba]">
                {{ __('Dashboard MiK (Statistik Izin Keluar)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_form_kantor', 'menu_mik'))
            <x-responsive-nav-link :href="route('mik.form_kantor')" :active="request()->routeIs('mik.form_kantor')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Form_Kantor (Izin Keluar Kantor)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_form_ruangan', 'menu_mik'))
            <x-responsive-nav-link :href="route('mik.form_ruangan')" :active="request()->routeIs('mik.form_ruangan')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Form_Ruangan (Izin Keluar Ruangan)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_mik_approvals', 'menu_mik') && auth()->user()?->canApproveMik())
            <x-responsive-nav-link :href="route('mik.approvals')" :active="request()->routeIs('mik.approvals')" class="text-xs font-medium py-2.5 ps-8 text-emerald-700">
                {{ __('Persetujuan Izin MiK (Ketua GM / Kasubag / Kepala)') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- CUTI ASN -->
            @if(\App\Models\Setting::isMenuEnabled('menu_cuti'))
            <div class="px-6 py-3.5 text-[9px] font-black text-amber-800 bg-amber-50 uppercase tracking-[0.2em] border-y border-amber-200/50 flex items-center justify-between mt-2">
                <span>CUTI</span>
                <span class="text-[8px] bg-amber-600 text-white px-2 py-0.5 rounded font-black">BKN</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_index', 'menu_cuti'))
            <x-responsive-nav-link :href="route('leaves.index')" :active="request()->routeIs('leaves.index')" class="text-xs font-bold py-2.5 ps-8 text-sipega-navy">
                {{ __('Kelola Data Cuti ASN') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_create', 'menu_cuti'))
            <x-responsive-nav-link :href="route('leaves.create')" :active="request()->routeIs('leaves.create')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('+ Ajukan Cuti Baru') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_approvals', 'menu_cuti') && auth()->user()?->isPimpinanOrAdmin())
            <x-responsive-nav-link :href="route('leaves.approvals')" :active="request()->routeIs('leaves.approvals')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Persetujuan Cuti (Approval)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_cuti_balances', 'menu_cuti') && auth()->user() && in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator']))
            <x-responsive-nav-link :href="route('leaves.balances')" :active="request()->routeIs('leaves.balances')" class="text-xs font-medium py-2.5 ps-8 text-emerald-700">
                {{ __('Saldo Cuti Satker') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- PIKET -->
            @if(\App\Models\Setting::isMenuEnabled('menu_piket'))
            <div class="px-6 py-3.5 text-[9px] font-black text-emerald-800 bg-emerald-50 uppercase tracking-[0.2em] border-y border-emerald-200/50 flex items-center justify-between mt-2">
                <span class="flex items-center gap-1.5">
                    <span>🛡️</span> PIKET
                </span>
                <span class="text-[8px] bg-emerald-600 text-white px-2 py-0.5 rounded font-black">PELAYANAN</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_dashboard', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.dashboard')" :active="request()->routeIs('piket.dashboard')" class="text-xs font-bold py-2.5 ps-8 text-emerald-800">
                {{ __('Dashboard Piket') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_calendar', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.schedules.calendar')" :active="request()->routeIs('piket.schedules.calendar')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Kalender Piket') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_schedules', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.schedules.index')" :active="request()->routeIs('piket.schedules.*') && !request()->routeIs('piket.schedules.calendar')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Pengaturan Jadwal Tahunan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_conflicts', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.conflicts.index')" :active="request()->routeIs('piket.conflicts.*')" class="text-xs font-medium py-2.5 ps-8 text-rose-700">
                {{ __('Deteksi Konflik Jadwal') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_replacements', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.replacements.index')" :active="request()->routeIs('piket.replacements.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Penggantian Petugas (3 Prioritas)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_swaps', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.swaps.index')" :active="request()->routeIs('piket.swaps.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Pengajuan Tukar Jadwal') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_monitoring', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.monitoring.index')" :active="request()->routeIs('piket.monitoring.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Monitoring & Presensi Layanan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_officers', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.officers.index')" :active="request()->routeIs('piket.officers.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Data Petugas Piket') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_piket_reports', 'menu_piket'))
            <x-responsive-nav-link :href="route('piket.reports.index')" :active="request()->routeIs('piket.reports.*')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Laporan dan Rekapitulasi') }}
            </x-responsive-nav-link>
            @endif
            @endif

            <!-- MENU KHUSUS KASUBAG: SURAT KHUSUS -->
            @if(auth()->user() && auth()->user()->role === 'Kasubag')
            <div class="px-6 py-3.5 text-[9px] font-black text-emerald-800 bg-emerald-50 uppercase tracking-[0.2em] flex items-center justify-between mt-3 border-y border-emerald-200/60">
                <span>SURAT KHUSUS (KASUBAG)</span>
                <span class="text-[7px] bg-emerald-600 text-white px-2 py-0.5 rounded font-black">STATUS DL</span>
            </div>
            <x-responsive-nav-link :href="route('special-letters.index')" :active="request()->routeIs('special-letters.index', 'special-letters.show', 'special-letters.edit')" class="text-xs font-bold py-2.5 ps-8 text-emerald-900">
                {{ __('Daftar Surat Khusus') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('special-letters.create')" :active="request()->routeIs('special-letters.create')" class="text-xs font-semibold py-2.5 ps-8 text-emerald-700">
                {{ __('+ Buat Surat Khusus Baru') }}
            </x-responsive-nav-link>
            @endif

            <!-- ADMIN -->
            @if(\App\Models\Setting::isMenuEnabled('menu_admin') && auth()->user() && (auth()->user()->isPimpinanOrAdmin() || auth()->user()->isOperatorKepegawaian() || auth()->user()->hasRole('Ketua GM')))
            <div class="px-6 py-3.5 text-[9px] font-black text-sipega-orange bg-orange-50 uppercase tracking-[0.2em] flex items-center justify-between mt-3 border-y border-orange-200/60">
                <span class="flex items-center gap-1.5">
                    <span>⚙️</span> ADMIN
                </span>
                <span class="text-[7px] bg-sipega-orange text-white px-2 py-0.5 rounded font-black">MANAGEMENT</span>
            </div>
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_auto_eval', 'menu_admin') && in_array(auth()->user()->role, ['Pimpinan', 'Admin', 'Kasubag']))
            <x-responsive-nav-link :href="route('pimpinan.auto_evaluation.index')" :active="request()->routeIs('pimpinan.auto_evaluation.*')" class="text-xs font-black py-2.5 ps-8 text-amber-900 bg-amber-50 flex items-center justify-between">
                <span>{{ __('Otomatisasi Penilaian Pegawai (Jam 24:00)') }}</span>
                <span class="text-[7px] bg-red-600 text-white px-1.5 py-0.5 rounded font-black">AUTO</span>
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_monthly_evidence', 'menu_admin'))
            <x-responsive-nav-link :href="route('evidence.monthly')" :active="request()->routeIs('evidence.monthly*')" class="text-xs font-bold py-2.5 ps-8 text-blue-800 bg-blue-50/50">
                {{ __('Monitoring Bukti Fisik Bulanan') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_attendance_manage', 'menu_admin'))
            <x-responsive-nav-link :href="route('admin.attendance.manage')" :active="request()->routeIs('admin.attendance.*')" class="text-xs font-bold py-2.5 ps-8 text-sipega-navy">
                {{ __('Kelola Kehadiran Pegawai') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_import_presence', 'menu_admin'))
            <x-responsive-nav-link :href="route('attendance.import.index')" :active="request()->routeIs('attendance.import.*')" class="text-xs font-bold py-2.5 ps-8 text-emerald-700">
                {{ __('Import Log Kehadiran (SIPEGA-Check)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_performance_recap', 'menu_admin'))
            <x-responsive-nav-link :href="route('performance.recap')" :active="request()->routeIs('performance.*')" class="text-xs font-bold py-2.5 ps-8 text-emerald-700">
                {{ __('Raport Capaian Pegawai') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_simulation', 'menu_admin'))
            <x-responsive-nav-link :href="route('duty-simulation.index')" :active="request()->routeIs('duty-simulation.*')" class="text-xs font-bold py-2.5 ps-8 text-sipega-orange">
                {{ __('Simulasi Surat Tugas') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_users', 'menu_admin'))
            <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.index')" class="text-xs font-medium py-2.5 ps-8 text-sipega-navy">
                {{ __('Data Pegawai (NIP & Satker)') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_monitoring', 'menu_admin'))
            <x-responsive-nav-link :href="route('leader.agenda.index')" :active="request()->routeIs('leader.agenda.index')" class="text-xs font-medium py-2.5 ps-8 text-sipega-navy">
                {{ __('Monitoring & Penilaian') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_travel_recap', 'menu_admin'))
            <x-responsive-nav-link :href="route('travel.recap')" :active="request()->routeIs('travel.recap')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Rekap Dinas Luar') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_calendar', 'menu_admin'))
            <x-responsive-nav-link :href="route('admin.calendar.index')" :active="request()->routeIs('admin.calendar.index')" class="text-xs font-medium py-2.5 ps-8">
                {{ __('Kalender Kerja Dinas') }}
            </x-responsive-nav-link>
            @endif
            @if(\App\Models\Setting::isSubmenuEnabled('submenu_admin_settings', 'menu_admin'))
            <x-responsive-nav-link :href="route('settings.index')" :active="request()->routeIs('settings.*', 'smartpengaturan')" class="text-xs font-bold py-2.5 ps-8 text-amber-700 bg-amber-50/50">
                {{ __('⚙️ Smart Pengaturan') }}
            </x-responsive-nav-link>
            @endif
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4 flex items-center gap-3">
                @if(Auth::user()?->profile_photo_url)
                    <img src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" style="width: 40px; height: 40px; border-radius: 9999px; object-fit: cover; border: 2px solid #cbd5e1; flex-shrink: 0;">
                @else
                    <div style="width: 40px; height: 40px; border-radius: 9999px; background: #0f1e38; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; flex-shrink: 0;">
                        {{ Auth::user()?->initials ?? 'U' }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="font-medium text-base text-gray-800 truncate">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500 truncate">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>

<script>
    function glassPillNav() {
        return {
            dockEl: null,
            sliderEl: null,
            routeEl: null,
            pinnedEl: null,

            init() {
                this.dockEl = document.getElementById('sipegaPillDock');
                this.sliderEl = document.getElementById('sipegaPillSlider');
                if (!this.dockEl || !this.sliderEl || this.dockEl.dataset.pillBound === '1') return;
                this.dockEl.dataset.pillBound = '1';

                const place = (btn) => {
                    if (!btn) {
                        this.sliderEl.style.opacity = '0';
                        return;
                    }
                    const dockRect = this.dockEl.getBoundingClientRect();
                    const btnRect = btn.getBoundingClientRect();
                    if (dockRect.width === 0 || btnRect.width === 0) return;

                    this.sliderEl.style.left = Math.round(btnRect.left - dockRect.left) + 'px';
                    this.sliderEl.style.top = Math.round(btnRect.top - dockRect.top) + 'px';
                    this.sliderEl.style.width = Math.round(btnRect.width) + 'px';
                    this.sliderEl.style.height = Math.round(btnRect.height) + 'px';
                    this.sliderEl.style.opacity = '1';
                };

                const buttons = Array.from(this.dockEl.querySelectorAll('button.glass-pill-btn'));
                buttons.forEach((btn) => {
                    btn.addEventListener('mouseenter', () => place(btn));
                    btn.addEventListener('click', () => {
                        this.pinnedEl = btn;
                        place(btn);
                        requestAnimationFrame(() => {
                            const dropdown = btn.closest('.relative');
                            const menuPanel = dropdown ? dropdown.querySelector('[x-show]') : null;
                            const isOpen = menuPanel && menuPanel.style.display !== 'none';
                            if (isOpen) {
                                this.pinnedEl = btn;
                                place(btn);
                            } else {
                                this.pinnedEl = null;
                                place(this.routeEl);
                            }
                        });
                    });
                });

                this.dockEl.addEventListener('mouseleave', () => {
                    place(this.pinnedEl || this.routeEl);
                });

                document.addEventListener('click', (e) => {
                    if (!this.dockEl.contains(e.target)) {
                        this.pinnedEl = null;
                        place(this.routeEl);
                    }
                });

                const syncRoute = () => {
                    this.routeEl = this.dockEl.querySelector('button[data-nav-active="true"]');
                    place(this.pinnedEl || this.routeEl);
                    requestAnimationFrame(() => {
                        this.sliderEl.classList.add('is-ready');
                    });
                };

                this.$nextTick(syncRoute);
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => place(this.pinnedEl || this.routeEl));
                }
                window.addEventListener('resize', () => place(this.pinnedEl || this.routeEl));
            },
        };
    }
</script>
