<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-500 text-white shadow-sm">
                        ⚙️ SMART PENGATURAN SISTEM
                    </span>
                    <span class="text-xs text-gray-400 font-bold">•</span>
                    <span class="text-xs font-bold text-gray-500">Pusat Kendali Parameter & Regulasi</span>
                </div>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">
                    Smart Pengaturan & Regulasi Tukin
                </h2>
                <p class="text-xs text-gray-400 font-medium mt-0.5">
                    Ubah parameter persentase pemotongan, batas waktu kehadiran, dan plafon tukin. Perubahan langsung berlaku ke seluruh kalkulasi sistem.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('tukin.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white hover:bg-gray-50 text-sipega-navy text-xs font-black rounded-xl border border-gray-200 shadow-sm transition">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>Ke Menu Hitung Tukin</span>
                </a>
            </div>
        </div>
    </x-slot>

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div class="py-8" x-data="{ activeTab: window.location.hash === '#notifications' ? 'notifications' : (window.location.hash === '#menus' ? 'menus' : (window.location.hash === '#grade' ? 'grade' : (window.location.hash === '#general' ? 'general' : 'tukin'))) }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Alert Notifikasi Flash -->
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border-2 border-emerald-300 rounded-2xl flex items-center justify-between text-emerald-900 shadow-sm animate-pulse">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">✅</span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider">Perubahan Berhasil Disimpan</p>
                            <p class="text-xs font-semibold mt-0.5">{{ session('success') }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-black text-xs px-3 py-1.5 bg-emerald-100 hover:bg-emerald-200 rounded-lg">
                        Tutup
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 bg-rose-50 border-2 border-rose-300 rounded-2xl flex items-center justify-between text-rose-900 shadow-sm">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">⚠️</span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider">Terjadi Kesalahan</p>
                            <p class="text-xs font-semibold mt-0.5">{{ session('error') }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-900 font-black text-xs px-3 py-1.5 bg-rose-100 hover:bg-rose-200 rounded-lg">
                        Tutup
                    </button>
                </div>
            @endif

            <!-- TAB NAVIGASI UTAMA -->
            <div class="bg-white p-2 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap gap-2">
                <button type="button" 
                        @click="activeTab = 'tukin'; window.location.hash = 'tukin'" 
                        :class="activeTab === 'tukin' ? 'bg-sipega-navy text-white shadow-md' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-5 py-3 rounded-xl font-black text-xs transition flex items-center gap-2 cursor-pointer">
                    <span>📜</span>
                    <span>1. Aturan Pemotongan Tukin (Permendikdasmen 14/2025)</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'grade'; window.location.hash = 'grade'" 
                        :class="activeTab === 'grade' ? 'bg-sipega-navy text-white shadow-md' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-5 py-3 rounded-xl font-black text-xs transition flex items-center gap-2 cursor-pointer">
                    <span>💰</span>
                    <span>2. Plafon Tarif Grade (Perpres 18/2025)</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'general'; window.location.hash = 'general'" 
                        :class="activeTab === 'general' ? 'bg-sipega-navy text-white shadow-md' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-5 py-3 rounded-xl font-black text-xs transition flex items-center gap-2 cursor-pointer">
                    <span>⚙️</span>
                    <span>3. Pengaturan Umum Sistem</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'menus'; window.location.hash = 'menus'" 
                        :class="activeTab === 'menus' ? 'bg-sipega-navy text-white shadow-md' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-5 py-3 rounded-xl font-black text-xs transition flex items-center gap-2 cursor-pointer">
                    <span>🧭</span>
                    <span>4. Kontrol Menu & Sub-Menu Navigasi</span>
                </button>
                <button type="button" 
                        @click="activeTab = 'notifications'; window.location.hash = 'notifications'" 
                        :class="activeTab === 'notifications' ? 'bg-sipega-navy text-white shadow-md' : 'text-gray-600 hover:bg-gray-100'"
                        class="px-5 py-3 rounded-xl font-black text-xs transition flex items-center gap-2 cursor-pointer">
                    <span>🔔</span>
                    <span>5. Pengaturan Notifikasi</span>
                </button>
            </div>

            <!-- FORM UTAMA PENGATURAN -->
            <form action="{{ route('settings.tukin.update') }}" method="POST" id="settingsForm" novalidate>
                @csrf

                <!-- ========================================== -->
                <!-- TAB 1: ATURAN PEMOTONGAN TUKIN             -->
                <!-- ========================================== -->
                <div x-show="activeTab === 'tukin'" class="space-y-6">

                    <!-- Banner Info Aturan -->
                    <div class="bg-gradient-to-r from-blue-900 via-indigo-950 to-slate-900 text-white p-6 rounded-[2rem] shadow-md border border-blue-800 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        <div>
                            <span class="px-2.5 py-0.5 bg-amber-400 text-black text-[9px] font-black rounded-full uppercase tracking-wider">
                                Aturan Pemotongan Aktif
                            </span>
                            <h3 class="font-black text-lg text-white mt-1">
                                {{ $tukinRules['regulation_name'] }}
                            </h3>
                            <p class="text-xs text-slate-300 font-medium">
                                Ubah persentase atau parameter di bawah ini. Rumus pemotongan kehadiran, alpa, evaluasi kinerja triwulan, dan modal tabel acuan akan langsung menyesuaikan secara otomatis.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" onclick="document.getElementById('resetModal').classList.remove('hidden')" class="px-4 py-2.5 bg-rose-600/80 hover:bg-rose-700 text-white text-xs font-black rounded-xl border border-rose-500/50 shadow-sm transition">
                                ↺ Reset ke Standar Permendikdasmen 14/2025
                            </button>
                        </div>
                    </div>

                    <!-- KARTU 0: INFORMASI DASAR REGULASI -->
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center font-black text-base">
                                📋
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    Dokumen & Regulasi Acuan Resmi
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Judul dan keterangan peraturan yang tercantum pada kop pedoman & laporan</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1">
                                    Nama / Nomor Peraturan Pemotongan
                                </label>
                                <input type="text" name="tukin_regulation_name" value="{{ $tukinRules['regulation_name'] }}" required
                                       class="w-full text-xs font-bold rounded-xl border-gray-300 focus:border-sipega-navy focus:ring-sipega-navy shadow-sm">
                                <p class="text-[10px] text-gray-400 mt-1">Contoh: Permendikdasmen Nomor 14 Tahun 2025</p>
                            </div>

                            <div>
                                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1">
                                    Keterangan / Sub-Judul Tabel Acuan
                                </label>
                                <input type="text" name="tukin_regulation_desc" value="{{ $tukinRules['regulation_desc'] }}" required
                                       class="w-full text-xs font-bold rounded-xl border-gray-300 focus:border-sipega-navy focus:ring-sipega-navy shadow-sm">
                                <p class="text-[10px] text-gray-400 mt-1">Contoh: Tabel Acuan Pemotongan & Pengurangan Tunjangan Kinerja Pegawai</p>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU 1: PENGURANGAN JAM KERJA (PASAL 16 & LAMPIRAN III) -->
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-800 flex items-center justify-center font-black text-base">
                                ⏱️
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    1. Pengurangan Jam Kerja (Pasal 16 & Lampiran III)
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Besar persentase pemotongan keterlambatan (TL) dan pulang sebelum waktunya (PSW) per hari</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                            <!-- TL1 -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[9px] font-black rounded uppercase">TL1 / PSW1</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">1 s.d. 30 Menit</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tl1_pct" value="{{ $tukinRules['tl1_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 0,25%</p>
                            </div>

                            <!-- TL2 -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[9px] font-black rounded uppercase">TL2 / PSW2</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">31 s.d. 60 Menit</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tl2_pct" value="{{ $tukinRules['tl2_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 0,50%</p>
                            </div>

                            <!-- TL3 -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[9px] font-black rounded uppercase">TL3 / PSW3</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">61 s.d. 90 Menit</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tl3_pct" value="{{ $tukinRules['tl3_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 0,75%</p>
                            </div>

                            <!-- TL4 -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[9px] font-black rounded uppercase">TL4 / PSW4</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">91 s.d. 120 Menit</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tl4_pct" value="{{ $tukinRules['tl4_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 1,00%</p>
                            </div>

                            <!-- TL5 -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-blue-100 text-blue-800 text-[9px] font-black rounded uppercase">TL5 / PSW5</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">&gt; 120 Menit</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tl5_pct" value="{{ $tukinRules['tl5_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 1,25%</p>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU 2: TIDAK HADIR & REKAM KEHADIRAN (PASAL 18 & 19) -->
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-black text-base">
                                🚫
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    2. Tidak Hadir & Rekam Kehadiran Elektronik (Pasal 18 & 19)
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Ketidakhadiran tanpa alasan sah, absen rekam datang/pulang, dan akumulasi keterlambatan</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <!-- TKD -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-amber-100 text-amber-800 text-[9px] font-black rounded uppercase">Kode: TKD</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Tidak Rekam Hadir Datang</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tkd_pct" value="{{ $tukinRules['tkd_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 1,25%</p>
                            </div>

                            <!-- TKP -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-amber-100 text-amber-800 text-[9px] font-black rounded uppercase">Kode: TKP</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Tidak Rekam Hadir Pulang</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tkp_pct" value="{{ $tukinRules['tkp_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 1,25%</p>
                            </div>

                            <!-- ALPA / TK -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-rose-100 text-rose-800 text-[9px] font-black rounded uppercase">Kode: ALPA / TK</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Alpa / Tanpa Alasan Sah</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_alpa_pct" value="{{ $tukinRules['alpa_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">% / hari</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 2,50% per hari</p>
                            </div>

                            <!-- AKUMULASI KETERLAMBATAN -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-purple-100 text-purple-800 text-[9px] font-black rounded uppercase">Pasal 17</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Akumulasi Keterlambatan</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_accum_penalty_pct" value="{{ $tukinRules['accum_penalty_pct'] }}" required
                                           class="w-full text-sm font-black text-rose-600 rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <div class="mt-1 flex items-center gap-1 text-[10px] text-gray-400">
                                    <span>Ambang batas:</span>
                                    <input type="number" step="0.5" min="1" max="100" name="tukin_accum_hours_threshold" value="{{ $tukinRules['accum_hours_threshold'] }}" class="w-12 py-0.5 px-1 text-[10px] font-bold rounded border-gray-300">
                                    <span>jam</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU 3: EVALUASI KINERJA PERIODIK (PASAL 12) -->
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-base">
                                📊
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    3. Pemotongan Hasil Evaluasi Kinerja Triwulan (Pasal 12)
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Persentase potongan tukin yang diterapkan pada triwulan berikutnya sesuai predikat SKP</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <!-- BAIK -->
                            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200">
                                <span class="px-2 py-0.5 bg-emerald-200 text-emerald-900 text-[9px] font-black rounded uppercase">Predikat</span>
                                <p class="text-xs font-black text-emerald-800 mt-1.5">Baik / Sangat Baik</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_perf_baik_pct" value="{{ $tukinRules['perf_baik_pct'] }}" required
                                           class="w-full text-sm font-black text-emerald-700 rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 0% (Dibayar 100%)</p>
                            </div>

                            <!-- BUTUH PERBAIKAN -->
                            <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200">
                                <span class="px-2 py-0.5 bg-amber-200 text-amber-900 text-[9px] font-black rounded uppercase">Predikat</span>
                                <p class="text-xs font-black text-amber-800 mt-1.5">Butuh Perbaikan</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_perf_cukup_pct" value="{{ $tukinRules['perf_cukup_pct'] }}" required
                                           class="w-full text-sm font-black text-amber-700 rounded-xl border-gray-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 20% (Dibayar 80%)</p>
                            </div>

                            <!-- KURANG -->
                            <div class="p-4 rounded-2xl bg-orange-50/50 border border-orange-200">
                                <span class="px-2 py-0.5 bg-orange-200 text-orange-900 text-[9px] font-black rounded uppercase">Predikat</span>
                                <p class="text-xs font-black text-orange-800 mt-1.5">Kurang (Misconduct)</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_perf_kurang_pct" value="{{ $tukinRules['perf_kurang_pct'] }}" required
                                           class="w-full text-sm font-black text-orange-700 rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 40% (Dibayar 60%)</p>
                            </div>

                            <!-- SANGAT KURANG -->
                            <div class="p-4 rounded-2xl bg-red-50/50 border border-red-200">
                                <span class="px-2 py-0.5 bg-red-200 text-red-900 text-[9px] font-black rounded uppercase">Predikat</span>
                                <p class="text-xs font-black text-red-800 mt-1.5">Sangat Kurang</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_perf_sangat_kurang_pct" value="{{ $tukinRules['perf_sangat_kurang_pct'] }}" required
                                           class="w-full text-sm font-black text-red-700 rounded-xl border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 60% (Dibayar 40%)</p>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU 4: TARIF PAJAK PPH 21 -->
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center font-black text-base">
                                💵
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    4. Tarif Pajak Penghasilan (PPh 21 Berdasarkan Golongan ASN)
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Besar tarif pajak PPh 21 final atas penerimaan tunjangan kinerja</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- GOLONGAN IV -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-teal-100 text-teal-800 text-[9px] font-black rounded uppercase">ASN Golongan IV</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Gol. IV/a s.d. IV/e</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tax_gol_4" value="{{ $tukinRules['tax_gol_4'] }}" required
                                           class="w-full text-sm font-black text-teal-700 rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 15%</p>
                            </div>

                            <!-- GOLONGAN III & PPPK TINGKAT TINGGI -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-teal-100 text-teal-800 text-[9px] font-black rounded uppercase">ASN Golongan III</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Gol. III/a - III/d & PPPK IX+</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tax_gol_3" value="{{ $tukinRules['tax_gol_3'] }}" required
                                           class="w-full text-sm font-black text-teal-700 rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 5%</p>
                            </div>

                            <!-- GOLONGAN I & II -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-gray-200">
                                <span class="px-2 py-0.5 bg-teal-100 text-teal-800 text-[9px] font-black rounded uppercase">ASN Golongan I & II</span>
                                <p class="text-xs font-bold text-gray-700 mt-1.5">Gol. I/a - II/d</p>
                                <div class="mt-2 flex items-center gap-1.5">
                                    <input type="number" step="0.01" min="0" max="100" name="tukin_tax_gol_1_2" value="{{ $tukinRules['tax_gol_1_2'] }}" required
                                           class="w-full text-sm font-black text-teal-700 rounded-xl border-gray-300 focus:border-teal-500 focus:ring-teal-500 shadow-sm">
                                    <span class="text-xs font-black text-gray-500">%</span>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-1">Standar: 0%</p>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ========================================== -->
                <!-- TAB 2: PLAFON TARIF TUKIN PER GRADE        -->
                <!-- ========================================== -->
                <div x-show="activeTab === 'grade'" x-cloak class="space-y-6">
                    <div class="bg-gradient-to-r from-sipega-navy via-slate-900 to-indigo-950 text-white p-6 rounded-[2rem] shadow-md border border-slate-800">
                        <span class="px-2.5 py-0.5 bg-amber-400 text-black text-[9px] font-black rounded-full uppercase tracking-wider">
                            Standar Plafon Nominal Tukin
                        </span>
                        <h3 class="font-black text-lg text-white mt-1">
                            Perpres Nomor 18 Tahun 2025 (KJ 1 s.d. 17)
                        </h3>
                        <p class="text-xs text-slate-300 font-medium">
                            Jika suatu saat pemerintah menerbitkan Perpres kenaikan tunjangan kinerja baru, Anda dapat langsung mengupdate nominal rupiah per kelas jabatan di sini tanpa perlu mengubah kode program.
                        </p>
                    </div>

                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-50 text-[10px] font-black uppercase text-gray-600 border-b border-gray-200">
                                    <tr>
                                        <th class="p-3">Kelas Jabatan (Grade)</th>
                                        <th class="p-3">Default Resmi (Perpres 18/2025)</th>
                                        <th class="p-3">Plafon Nominal Aktif (Rp)</th>
                                        <th class="p-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @for($g = 17; $g >= 1; $g--)
                                        @php
                                            $defRate = $officialRates[(string)$g] ?? 0;
                                            $activeRate = $rates[(string)$g] ?? $defRate;
                                            $isCustom = ($activeRate != $defRate);
                                        @endphp
                                        <tr class="hover:bg-gray-50/60 transition">
                                            <td class="p-3">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-7 h-7 rounded-lg bg-sipega-navy text-white flex items-center justify-center font-black text-xs">
                                                        {{ $g }}
                                                    </span>
                                                    <span class="font-black text-gray-800">Grade {{ $g }} (KJ {{ $g }})</span>
                                                </div>
                                            </td>
                                            <td class="p-3 text-gray-500 font-bold">
                                                Rp {{ number_format($defRate, 0, ',', '.') }}
                                            </td>
                                            <td class="p-3">
                                                <div class="flex items-center gap-2 max-w-xs">
                                                    <span class="text-xs font-black text-gray-500">Rp</span>
                                                    <input type="number" name="tukin_grade_{{ $g }}" value="{{ (int)$activeRate }}" min="0" step="500" required
                                                           class="w-full text-xs font-black text-sipega-navy rounded-xl border-gray-300 focus:border-sipega-navy focus:ring-sipega-navy shadow-sm">
                                                </div>
                                            </td>
                                            <td class="p-3 text-center">
                                                @if($isCustom)
                                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-800 text-[9px] font-black rounded-full uppercase">Kustom</span>
                                                @else
                                                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 text-[9px] font-black rounded-full uppercase">Standar</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- TAB 3: PENGATURAN UMUM SISTEM              -->
                <!-- ========================================== -->
                <div x-show="activeTab === 'general'" x-cloak class="space-y-6">
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center font-black text-base">
                                🏢
                            </div>
                            <div>
                                <h4 class="font-black text-sm text-sipega-navy uppercase tracking-wider">
                                    Identitas Satuan Kerja & Parameter Umum
                                </h4>
                                <p class="text-xs text-gray-400 font-medium">Nama instansi dan toggle modul global aplikasi</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1">
                                    Nama Satuan Kerja / Instansi
                                </label>
                                <input type="text" name="institution_name" value="{{ $generalSettings['institution_name'] }}" required
                                       class="w-full text-xs font-bold rounded-xl border-gray-300 focus:border-sipega-navy focus:ring-sipega-navy shadow-sm">
                            </div>

                            <div class="pt-4 border-t border-gray-100 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <!-- SWITCH 1: TOMBOL & KARTU SLIP TUKIN -->
                                <div x-data="{ active: {{ $generalSettings['show_slip_tukin'] == '1' ? 'true' : 'false' }} }"
                                     :class="active ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-gray-200'"
                                     class="p-5 rounded-2xl border-2 flex flex-col justify-between gap-4 transition-all duration-200">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1.5">
                                            <span class="text-xl">🎫</span>
                                            <p class="text-xs font-black text-sipega-navy">Menu & Tombol Slip Tukin</p>
                                        </div>
                                        <p class="text-[10px] text-gray-500 leading-relaxed">
                                            Atur apakah kartu Slip Tukin di Pusat Dokumen, tombol "Unduh PDF", dan menu navbar dimunculkan atau disembunyikan (hidden).
                                        </p>
                                    </div>

                                    <div class="flex items-center justify-between pt-3 border-t border-gray-200/60">
                                        <!-- Badge Reaktif -->
                                        <span x-text="active ? 'TAMPIL (MUNCUL)' : 'DISEMBUNYIKAN (HIDDEN)'"
                                              :class="active ? 'text-emerald-700 bg-emerald-100 border-emerald-200' : 'text-rose-700 bg-rose-100 border-rose-200'"
                                              class="text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border transition-all">
                                        </span>

                                        <!-- Nilai yang PASTI terkirim -->
                                        <input type="hidden" name="show_slip_tukin" :value="active ? '1' : '0'">

                                        <!-- Saklar Toggle Interaktif -->
                                        <button type="button" 
                                                @click="active = !active"
                                                :class="active ? 'bg-emerald-600' : 'bg-gray-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-sm"
                                                role="switch" 
                                                :aria-checked="active">
                                            <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- SWITCH 2: MASTER MODUL TUKIN -->
                                <div x-data="{ active: {{ $generalSettings['is_tukin_active'] == '1' ? 'true' : 'false' }} }"
                                     :class="active ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-gray-200'"
                                     class="p-5 rounded-2xl border-2 flex flex-col justify-between gap-4 transition-all duration-200">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1.5">
                                            <span class="text-xl">📊</span>
                                            <p class="text-xs font-black text-sipega-navy">Modul Perhitungan Tukin</p>
                                        </div>
                                        <p class="text-[10px] text-gray-500 leading-relaxed">
                                            Akses utama modul perhitungan dan slip tunjangan kinerja untuk pegawai umum.
                                        </p>
                                    </div>

                                    <div class="flex items-center justify-between pt-3 border-t border-gray-200/60">
                                        <span x-text="active ? 'AKTIF' : 'NONAKTIF'"
                                              :class="active ? 'text-emerald-700 bg-emerald-100 border-emerald-200' : 'text-gray-600 bg-gray-100 border-gray-200'"
                                              class="text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border transition-all">
                                        </span>

                                        <input type="hidden" name="is_tukin_active" :value="active ? '1' : '0'">

                                        <button type="button" 
                                                @click="active = !active"
                                                :class="active ? 'bg-emerald-600' : 'bg-gray-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-sm"
                                                role="switch" 
                                                :aria-checked="active">
                                            <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- SWITCH 3: REWARD CENTER -->
                                <div x-data="{ active: {{ $generalSettings['is_reward_active'] == '1' ? 'true' : 'false' }} }"
                                     :class="active ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50 border-gray-200'"
                                     class="p-5 rounded-2xl border-2 flex flex-col justify-between gap-4 transition-all duration-200">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1.5">
                                            <span class="text-xl">🏆</span>
                                            <p class="text-xs font-black text-sipega-navy">Reward Center (Wall of Fame)</p>
                                        </div>
                                        <p class="text-[10px] text-gray-500 leading-relaxed">
                                            Tampilkan peringkat ASN BerAKHLAK dan rekap capaian kinerja di beranda.
                                        </p>
                                    </div>

                                    <div class="flex items-center justify-between pt-3 border-t border-gray-200/60">
                                        <span x-text="active ? 'AKTIF' : 'NONAKTIF'"
                                              :class="active ? 'text-emerald-700 bg-emerald-100 border-emerald-200' : 'text-gray-600 bg-gray-100 border-gray-200'"
                                              class="text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border transition-all">
                                        </span>

                                        <input type="hidden" name="is_reward_active" :value="active ? '1' : '0'">

                                        <button type="button" 
                                                @click="active = !active"
                                                :class="active ? 'bg-emerald-600' : 'bg-gray-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-sm"
                                                role="switch" 
                                                :aria-checked="active">
                                            <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- SWITCH 4: UJI COBA REALISASI KINERJA -->
                                <div x-data="{ active: {{ ($generalSettings['is_realization_open_anytime'] ?? '0') == '1' ? 'true' : 'false' }} }"
                                     :class="active ? 'bg-amber-50/70 border-amber-300' : 'bg-slate-50 border-gray-200'"
                                     class="p-5 rounded-2xl border-2 flex flex-col justify-between gap-4 transition-all duration-200">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1.5">
                                            <span class="text-xl">⏱️</span>
                                            <p class="text-xs font-black text-sipega-navy">Uji Coba Realisasi</p>
                                        </div>
                                        <p class="text-[10px] text-gray-500 leading-relaxed">
                                            Buka akses pengisian realisasi kinerja kapan saja tanpa dibatasi jam 15:00 sore (berguna untuk simulasi & uji coba sistem).
                                        </p>
                                    </div>

                                    <div class="flex items-center justify-between pt-3 border-t border-gray-200/60">
                                        <span x-text="active ? 'OPEN (TEST BEBAS)' : 'NORMAL (JADWAL SORE)'"
                                              :class="active ? 'text-amber-800 bg-amber-100 border-amber-300' : 'text-gray-600 bg-gray-100 border-gray-200'"
                                              class="text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border transition-all">
                                        </span>

                                        <input type="hidden" name="is_realization_open_anytime" :value="active ? '1' : '0'">

                                        <button type="button" 
                                                @click="active = !active"
                                                :class="active ? 'bg-amber-500' : 'bg-gray-300'"
                                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-sm"
                                                role="switch" 
                                                :aria-checked="active">
                                            <span :class="active ? 'translate-x-5' : 'translate-x-0'"
                                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- CARD PENGATURAN GOOGLE DRIVE & AUTO-GENERATE FOLDER PEGAWAI (FORM INDEPENDEN) -->
                    <div class="bg-gradient-to-br from-blue-50/70 to-slate-50 p-6 rounded-[2rem] border-2 border-blue-200/80 shadow-sm space-y-5">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center text-lg font-black shrink-0 shadow-sm">
                                    ☁️
                                </div>
                                <div>
                                    <h5 class="text-xs font-black text-sipega-navy uppercase tracking-wider">
                                        Master Google Drive & Auto-Generate Folder Pegawai
                                    </h5>
                                    <p class="text-[10px] text-gray-500 font-medium">
                                        Penyimpanan terpusat bukti dukung e-Kinerja untuk seluruh ASN BPMP Kalimantan Timur.
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full {{ $driveConfigured ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                <span class="text-[10px] font-black uppercase {{ $driveConfigured ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $driveConfigured ? 'API Drive Aktif' : 'API Belum Dikonfigurasi' }}
                                </span>
                            </div>
                        </div>

                        <!-- PERINGATAN JIKA PACKAGE GOOGLE API BELUM TERINSTALL DI SERVER -->
                        @if(!$libraryInstalled)
                            <div class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 text-xs text-amber-900 space-y-2">
                                <div class="flex items-center gap-2 font-black text-amber-800">
                                    <span class="text-base">⚠️</span>
                                    <span>PENTING: Library Google API Client Belum Terpasang di Server Produksi</span>
                                </div>
                                <p class="text-[11px] leading-relaxed text-amber-800">
                                    Karena direktori <code>vendor/</code> tidak dimasukkan ke Git, Anda perlu menjalankan perintah berikut satu kali melalui terminal PuTTY di server produksi:
                                </p>
                                <div class="flex items-center justify-between bg-slate-900 text-emerald-400 p-3 rounded-xl font-mono text-xs select-all">
                                    <code>composer install --no-dev --optimize-autoloader</code>
                                    <button type="button" onclick="navigator.clipboard.writeText('composer install --no-dev --optimize-autoloader'); alert('Perintah composer tersalin!');" class="text-white bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded text-[10px] font-bold">
                                        Salin Perintah
                                    </button>
                                </div>
                            </div>
                        @endif

                        <!-- KARTU UTAMA: GOOGLE OAUTH 2.0 (AKUN PRIBADI GOOGLE ONE 2 TB) -->
                        <div class="bg-gradient-to-r from-blue-900 to-indigo-900 text-white p-6 rounded-3xl shadow-xl space-y-4">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-white/10 pb-4">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xl">⚡</span>
                                        <h4 class="font-black text-sm uppercase tracking-wider text-white">Google OAuth 2.0 (Akun Pribadi Google One 2 TB)</h4>
                                        <span class="bg-emerald-500 text-white text-[9px] font-black uppercase px-2 py-0.5 rounded-full">Solusi Kuota 2 TB</span>
                                    </div>
                                    <p class="text-xs text-blue-200 mt-1">
                                        Hubungkan akun Google Drive pribadi Anda untuk upload bukti dukung otomatis tanpa terkena batasan kuota Service Account (bebas error 403 <code>storageQuotaExceeded</code>).
                                    </p>
                                </div>
                                @if($oauthConnected)
                                    <div class="flex items-center gap-2">
                                        <span class="px-3 py-1.5 bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 rounded-xl text-xs font-bold flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                            <span>Aktif: <b>{{ $oauthUserEmail }}</b></span>
                                        </span>
                                        <form action="{{ route('settings.google.oauth.disconnect') }}" method="POST" onsubmit="return confirm('Putuskan koneksi akun Google OAuth?')">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold transition">
                                                Putuskan
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            <div class="bg-white/10 p-5 rounded-2xl border border-white/15 space-y-4 text-xs">
                                <form action="{{ route('settings.google.oauth.config') }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-[10px] font-black uppercase text-blue-200 mb-1">Google OAuth Client ID</label>
                                            <input type="text" name="google_oauth_client_id" value="{{ $oauthClientId }}" placeholder="Contoh: 123456789-xxxx.apps.googleusercontent.com" class="w-full text-xs font-mono font-bold rounded-xl bg-slate-900/80 border-white/20 text-white focus:border-blue-400 p-2.5" required>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-black uppercase text-blue-200 mb-1">Google OAuth Client Secret</label>
                                            <input type="password" name="google_oauth_client_secret" value="{{ $oauthClientSecret }}" placeholder="Contoh: GOCSPX-xxxxxxxxxxxx" class="w-full text-xs font-mono font-bold rounded-xl bg-slate-900/80 border-white/20 text-white focus:border-blue-400 p-2.5" required>
                                        </div>
                                    </div>

                                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 pt-2 border-t border-white/10">
                                        <div class="text-[11px] text-blue-200">
                                            <span class="font-bold">Authorized Redirect URI (Wajib didaftarkan di Google Cloud Console):</span>
                                            <div class="flex items-center gap-2 mt-1">
                                                <code class="bg-black/50 text-emerald-300 px-3 py-1 rounded-lg font-mono text-[11px] select-all border border-emerald-500/30">{{ $oauthRedirectUri }}</code>
                                                <button type="button" onclick="navigator.clipboard.writeText('{{ $oauthRedirectUri }}'); alert('Redirect URI tersalin!');" class="underline text-amber-300 font-bold hover:text-white text-xs">
                                                    Salin URI
                                                </button>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <button type="submit" class="px-4 py-2.5 bg-white/20 hover:bg-white/30 text-white font-bold text-xs rounded-xl transition border border-white/30">
                                                💾 Simpan Client ID & Secret
                                            </button>
                                            @if(!empty($oauthClientId) && !empty($oauthClientSecret))
                                                <a href="{{ route('settings.google.oauth.connect') }}" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white font-black text-xs rounded-xl shadow-lg transition flex items-center gap-1.5 uppercase tracking-wider">
                                                    <span>🔗</span> <span>{{ $oauthConnected ? 'Hubungkan Ulang Akun 2 TB' : 'Masuk & Hubungkan Akun Google 2 TB' }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- METODE ALTERNATIF: KREDENSIAL SERVICE ACCOUNT (KUNCI JSON) -->
                        <div class="bg-white p-5 rounded-2xl border border-blue-100 shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <span class="text-xs font-black uppercase text-gray-500">Alternatif: Kredensial Service Account (Kunci JSON)</span>
                            </div>
                            @if(!$driveConfigured)
                                <div class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 text-xs text-rose-800 flex items-center gap-2 font-bold">
                                    <span>⚠️</span>
                                    <span>Kredensial Service Account belum aktif di server ini. Unggah file JSON atau tempel teks di bawah:</span>
                                </div>
                            @else
                                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 flex justify-between items-center text-xs">
                                    <div class="flex items-center gap-2 text-emerald-800 font-bold">
                                        <span>✅</span>
                                        <span>Kredensial Aktif: <code>{{ $driveServiceEmail }}</code></span>
                                    </div>
                                    <button type="button" onclick="document.getElementById('reuploadBox').classList.toggle('hidden')" class="text-[10px] text-blue-600 hover:underline font-bold">
                                        Ganti Kunci JSON ⚙️
                                    </button>
                                </div>
                            @endif

                            <div id="reuploadBox" class="{{ $driveConfigured ? 'hidden' : '' }} space-y-3">
                                <form action="{{ route('settings.drive.credentials') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-[10px] font-black uppercase text-gray-700 mb-1">Opsi 1: Unggah Berkas service-account.json</label>
                                        <input type="file" name="credentials_file" accept=".json" class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-rose-600 file:text-white hover:file:bg-rose-700 cursor-pointer">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black uppercase text-gray-700 mb-1">Opsi 2: Atau Tempel Isi Teks JSON</label>
                                        <textarea name="credentials_json" rows="3" placeholder='{"type": "service_account", "project_id": "sipega-bpmp-kaltim", ...}' class="w-full text-[10px] font-mono rounded-xl border-gray-300 focus:border-rose-500 focus:ring-rose-500"></textarea>
                                    </div>
                                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-black text-xs uppercase px-5 py-2.5 rounded-xl shadow transition flex items-center gap-2">
                                        <span>💾</span> Simpan & Aktifkan Kredensial API Drive
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- PETUNJUK SHARING GOOGLE DRIVE -->
                        <div class="bg-white p-4 rounded-xl border border-blue-100 text-xs text-gray-700 space-y-2">
                            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-2">
                                <span class="font-bold text-[11px] text-blue-900">Email Robot Service Account:</span>
                                <div class="flex items-center gap-2 bg-slate-50 px-2.5 py-1 rounded-lg border border-gray-200">
                                    <code class="text-[10px] font-mono font-bold text-gray-800">{{ $driveServiceEmail ?: 'sipega-drive@sipega-bpmp-kaltim.iam.gserviceaccount.com' }}</code>
                                    <button type="button" onclick="navigator.clipboard.writeText('{{ $driveServiceEmail ?: 'sipega-drive@sipega-bpmp-kaltim.iam.gserviceaccount.com' }}'); alert('Email Service Account tersalin!');" class="text-[10px] text-blue-600 font-bold hover:underline">
                                        Salin
                                    </button>
                                </div>
                            </div>
                            <p class="text-[10px] text-gray-500 leading-relaxed">
                                1. Buat 1 Folder Induk di Google Drive Anda (misal: <em>"e-Kinerja SIPEGA BPMP Kaltim"</em>).<br>
                                2. Bagikan (Share) folder induk tersebut ke email robot di atas sebagai <strong>Editor</strong>.<br>
                                3. Tempel URL Folder Induk di kolom bawah ini, lalu klik <strong>Generate Folder</strong>.
                            </p>
                        </div>

                        <!-- FORM STANDALONE 2: MASTER FOLDER & GENERATE FOLDER PEGAWAI -->
                        <form action="{{ route('settings.drive.generate_all') }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-1">
                                    Tautan / ID Folder Induk (Master Folder Google Drive)
                                </label>
                                <input type="text" name="google_drive_master_folder" value="{{ $generalSettings['google_drive_master_folder'] }}"
                                       placeholder="https://drive.google.com/drive/folders/1A2B3C... atau ID folder"
                                       class="w-full text-xs font-bold rounded-xl border-gray-300 focus:border-blue-600 focus:ring-blue-600 shadow-sm" required>
                            </div>

                            <div class="pt-2 flex flex-col sm:flex-row justify-between items-center gap-3">
                                <div>
                                    <p class="text-[10px] text-gray-500 italic">
                                        Pegawai yang belum memiliki folder akan otomatis dibuatkan subfolder format: <code>NIP - Nama Pegawai</code>.
                                    </p>
                                    <p class="text-[10px] text-blue-700 font-semibold mt-1">
                                        💡 Tips PuTTY: Anda juga bisa menjalankan secara instan tanpa batas timeout via perintah: <code class="bg-blue-100 text-blue-900 px-1 py-0.5 rounded font-mono font-bold select-all">php artisan sipega:generate-drive-folders</code>
                                    </p>
                                </div>
                                <button type="submit"
                                        onclick="return confirm('Jalankan pembuatan folder Google Drive otomatis untuk seluruh pegawai yang belum memiliki folder?');"
                                        class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl shadow-md transition flex items-center gap-2 whitespace-nowrap">
                                    <span>⚡</span> Generate Folder Semua Pegawai
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- CARD LINK KE MATRIKS AKSES (RBAC) -->
                            <div class="mt-6 pt-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4 bg-slate-50 p-5 rounded-2xl border border-gray-200">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-sipega-navy text-white flex items-center justify-center text-lg font-black shrink-0 shadow-sm">
                                        🛡️
                                    </div>
                                    <div>
                                        <h5 class="text-xs font-black text-sipega-navy uppercase tracking-wider">Matriks Hak Akses Pengguna (RBAC)</h5>
                                        <p class="text-[10px] text-gray-500 font-medium">Kelola hak akses menu, role (Admin, Pimpinan, Kasubag, dll), dan perizinan sistem SIPEGA.</p>
                                    </div>
                                </div>
                                <a href="{{ route('rbac.index') }}" class="px-5 py-2.5 bg-sipega-navy hover:bg-[#002244] text-white text-xs font-black rounded-xl shadow-md transition whitespace-nowrap">
                                    Buka Matriks Akses &rarr;
                                </a>
                            </div>
                        </div>

                <!-- ========================================== -->
                <!-- TAB 4: KONTROL MENU & SUB-MENU NAVIGASI    -->
                <!-- ========================================== -->
                <div x-show="activeTab === 'menus'" x-cloak class="space-y-6">
                    <form action="{{ route('settings.menus.update') }}" method="POST" id="menusForm">
                        @csrf

                        <!-- Header Banner -->
                        <div class="bg-gradient-to-r from-sipega-navy via-slate-900 to-indigo-950 text-white p-6 rounded-[2rem] shadow-md border border-slate-800 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                            <div>
                                <span class="px-2.5 py-0.5 bg-amber-400 text-black text-[9px] font-black rounded-full uppercase tracking-wider">
                                    Pusat Kontrol Navigasi SIPEGA
                                </span>
                                <h3 class="font-black text-lg text-white mt-1">
                                    Saklar Aktivasi Menu & Sub-Menu Sistem
                                </h3>
                                <p class="text-xs text-slate-300 font-medium">
                                    Aktifkan atau nonaktifkan menu utama dan setiap sub-menu secara dinamis. Menu yang dinonaktifkan akan otomatis disembunyikan dari navbar desktop dan perangkat seluler/tablet.
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="
                                    document.querySelectorAll('.menu-switch-input').forEach(el => el.value = '1');
                                    document.querySelectorAll('.menu-switch-btn').forEach(btn => {
                                        btn.classList.remove('bg-gray-300');
                                        btn.classList.add('bg-emerald-600');
                                        const dot = btn.querySelector('.menu-switch-dot');
                                        if(dot) { dot.classList.remove('translate-x-0'); dot.classList.add('translate-x-5'); }
                                    });
                                    document.querySelectorAll('.menu-status-badge').forEach(badge => {
                                        badge.textContent = 'AKTIF';
                                        badge.className = 'menu-status-badge text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border border-emerald-200 text-emerald-700 bg-emerald-100';
                                    });
                                " class="px-4 py-2 bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-400/40 rounded-xl text-xs font-black transition flex items-center gap-1.5 cursor-pointer">
                                    <span>⚡</span> Aktifkan Semua
                                </button>
                            </div>
                        </div>

                        <!-- List of All Menus & Submenus -->
                        <div class="space-y-4">
                            @foreach($menuDefinitions as $menuKey => $menu)
                                @php
                                    $isParentActive = \App\Models\Setting::isMenuEnabled($menuKey, true);
                                @endphp
                                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden" 
                                     x-data="{ parentActive: {{ $isParentActive ? 'true' : 'false' }} }">
                                    
                                    <!-- Parent Menu Row -->
                                    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                         :class="parentActive ? 'bg-white' : 'bg-slate-50/80'">
                                        <div class="flex items-center gap-3.5">
                                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-2xl font-black shrink-0 transition-colors"
                                                 :class="parentActive ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-gray-100 text-gray-400 border border-gray-200'">
                                                {{ $menu['icon'] }}
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <h4 class="font-black text-sm text-sipega-navy" :class="{ 'opacity-60': !parentActive }">
                                                        {{ $menu['label'] }}
                                                    </h4>
                                                    @if(count($menu['submenus']) > 0)
                                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                                            {{ count($menu['submenus']) }} Sub-Menu
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-gray-400 font-medium mt-0.5" :class="{ 'opacity-60': !parentActive }">
                                                    {{ $menu['desc'] }}
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Switch Parent -->
                                        <div class="flex items-center gap-3 self-end sm:self-center">
                                            <span class="menu-status-badge text-[9px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider border transition-all"
                                                  :class="parentActive ? 'text-emerald-700 bg-emerald-100 border-emerald-200' : 'text-gray-500 bg-gray-100 border-gray-200'"
                                                  x-text="parentActive ? 'AKTIF' : 'NONAKTIF'">
                                                {{ $isParentActive ? 'AKTIF' : 'NONAKTIF' }}
                                            </span>

                                            <input type="hidden" name="{{ $menuKey }}" :value="parentActive ? '1' : '0'" class="menu-switch-input">

                                            <button type="button" 
                                                    @click="parentActive = !parentActive"
                                                    :class="parentActive ? 'bg-emerald-600' : 'bg-gray-300'"
                                                    class="menu-switch-btn relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none shadow-sm"
                                                    role="switch" 
                                                    :aria-checked="parentActive">
                                                <span :class="parentActive ? 'translate-x-5' : 'translate-x-0'"
                                                      class="menu-switch-dot pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Sub-Menus List -->
                                    @if(!empty($menu['submenus']))
                                        <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2 border-t border-gray-100"
                                             :class="parentActive ? 'bg-slate-50/40' : 'bg-gray-100/40 opacity-50 pointer-events-none'">
                                            <div class="text-[9px] font-black text-gray-400 uppercase tracking-widest mb-3 flex items-center gap-1.5">
                                                <span>Sub-Menu Navigasi:</span>
                                                <span x-show="!parentActive" class="text-rose-600 font-bold">(Otomatis nonaktif karena menu utama nonaktif)</span>
                                            </div>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                @foreach($menu['submenus'] as $subKey => $sub)
                                                    @php
                                                        $isSubActive = \App\Models\Setting::isMenuEnabled($subKey, true);
                                                    @endphp
                                                    <div class="p-3.5 rounded-xl border bg-white flex items-center justify-between gap-3 shadow-2xs transition-all"
                                                         x-data="{ subActive: {{ $isSubActive ? 'true' : 'false' }} }"
                                                         :class="subActive && parentActive ? 'border-emerald-200/80 bg-white' : 'border-gray-200 bg-gray-50/70'">
                                                        <div class="min-w-0 pr-2">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <p class="text-xs font-bold text-gray-800 truncate" :class="{ 'line-through text-gray-400': !subActive || !parentActive }">
                                                                    {{ $sub['label'] }}
                                                                </p>
                                                                @if(!empty($sub['tag']))
                                                                    <span class="text-[8px] font-black px-1.5 py-0.2 rounded bg-slate-100 text-slate-600">
                                                                        {{ $sub['tag'] }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <p class="text-[10px] text-gray-400 font-mono mt-0.5 truncate">
                                                                Route: {{ $sub['route'] }}
                                                            </p>
                                                        </div>

                                                        <div class="flex items-center gap-2 shrink-0">
                                                            <span class="menu-status-badge text-[8px] font-black px-2 py-0.5 rounded-full uppercase"
                                                                  :class="subActive && parentActive ? 'text-emerald-700 bg-emerald-100' : 'text-gray-400 bg-gray-100'"
                                                                  x-text="subActive && parentActive ? 'ON' : 'OFF'">
                                                                {{ $isSubActive ? 'ON' : 'OFF' }}
                                                            </span>

                                                            <input type="hidden" name="{{ $subKey }}" :value="subActive ? '1' : '0'" class="menu-switch-input">

                                                            <button type="button" 
                                                                    @click="subActive = !subActive"
                                                                    :class="subActive && parentActive ? 'bg-emerald-600' : 'bg-gray-300'"
                                                                    class="menu-switch-btn relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                                                    role="switch" 
                                                                    :aria-checked="subActive">
                                                                <span :class="subActive && parentActive ? 'translate-x-4' : 'translate-x-0'"
                                                                      class="menu-switch-dot pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                </div>
                            @endforeach
                        </div>

                        <!-- Sticky Bottom Action Bar for Menus -->
                        <div class="bg-white/95 backdrop-blur-md p-4 rounded-2xl shadow-lg border border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-3 sticky bottom-4 z-20 mt-6">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <p class="text-xs font-bold text-gray-600">
                                    Menu yang dinonaktifkan akan langsung hilang dari navigasi seluruh pegawai.
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                                <button type="submit" form="menusForm" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-md transition transform hover:-translate-y-0.5 cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Simpan Pengaturan Menu Navigasi</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- ========================================== -->
                <!-- TAB 5: PENGATURAN NOTIFIKASI               -->
                <!-- ========================================== -->
                <div x-show="activeTab === 'notifications'" x-cloak class="space-y-6">
                    <form action="{{ route('settings.notifications.update') }}" method="POST" id="notificationsForm" class="space-y-6">
                        @csrf
                        <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 sm:p-8 space-y-6">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-100 pb-4">
                                <div>
                                    <h3 class="text-lg font-black text-sipega-navy flex items-center gap-2">
                                        <span>🔔</span> Integrasi Telegram Bot & Pengaturan Notifikasi
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        Atur pengiriman notifikasi otomatis untuk undangan rapat, persetujuan status kehadiran, cuti, MiK, surat tugas, dan pengumuman resmi.
                                    </p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ ($notificationSettings['notif_telegram_enabled'] === '1' && !empty($notificationSettings['notif_telegram_bot_token'])) ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                    {{ ($notificationSettings['notif_telegram_enabled'] === '1' && !empty($notificationSettings['notif_telegram_bot_token'])) ? '● Telegram Aktif' : '○ Telegram Nonaktif' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Toggle Aktif -->
                                <div class="md:col-span-2 bg-slate-50 border border-slate-200 rounded-2xl p-4 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-black text-sipega-navy">Aktifkan Notifikasi Telegram Bot</p>
                                        <p class="text-[11px] text-gray-500 mt-0.5">Notifikasi In-App (Pusat Notifikasi SIPEGA) tetap selalu aktif otomatis untuk seluruh pegawai.</p>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                        <input type="checkbox" name="notif_telegram_enabled" value="1" {{ ($notificationSettings['notif_telegram_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 w-5 h-5">
                                        <span class="text-xs font-black text-emerald-700">AKTIF</span>
                                    </label>
                                </div>

                                <!-- Bot Token -->
                                <div class="space-y-1.5">
                                    <label class="text-xs font-black text-sipega-navy uppercase tracking-wider">Bot Token Telegram</label>
                                    <input type="password" name="notif_telegram_bot_token" autocomplete="new-password" placeholder="{{ !empty($notificationSettings['notif_telegram_bot_token']) ? '•••••••••••••••• (sudah tersimpan — kosongkan jika tidak diubah)' : 'Contoh: 1234567890:AAH...' }}" class="w-full rounded-xl border-gray-200 text-xs font-mono py-2.5 px-3 focus:border-sipega-navy focus:ring-sipega-navy">
                                    @if(!empty($notificationSettings['notif_telegram_bot_token']))
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-600 cursor-pointer pt-0.5">
                                            <input type="checkbox" name="clear_bot_token" value="1" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus Bot Token tersimpan</span>
                                        </label>
                                    @endif
                                </div>

                                <!-- Group Chat ID -->
                                <div class="space-y-1.5">
                                    <label class="text-xs font-black text-sipega-navy uppercase tracking-wider">Chat ID Grup Kantor (Opsional)</label>
                                    <input type="text" name="notif_telegram_group_chat_id" value="{{ $notificationSettings['notif_telegram_group_chat_id'] ?? '' }}" placeholder="Contoh: -1001234567890" class="w-full rounded-xl border-gray-200 text-xs font-mono py-2.5 px-3 focus:border-sipega-navy focus:ring-sipega-navy">
                                    <p class="text-[10px] text-gray-500">Masukkan ID grup Telegram instansi (biasanya diawali <code>-100</code>).</p>
                                </div>

                                <!-- Mode Penerima -->
                                <div class="md:col-span-2 space-y-1.5">
                                    <label class="text-xs font-black text-sipega-navy uppercase tracking-wider">Target Penerima Notifikasi Rapat</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        @php
                                            $targetModes = [
                                                'both' => ['title' => 'Grup & Japri Peserta', 'desc' => 'Kirim ke grup kantor dan Telegram pribadi peserta yang terdaftar.'],
                                                'personal' => ['title' => 'Japri Peserta Saja', 'desc' => 'Hanya mengirim ke pegawai yang mengisi Telegram ID di Profil.'],
                                                'group' => ['title' => 'Grup Kantor Saja', 'desc' => 'Seluruh pengumuman rapat cukup masuk ke grup Telegram kantor.'],
                                            ];
                                            $currentMode = $notificationSettings['notif_target_mode'] ?? 'both';
                                        @endphp
                                        @foreach($targetModes as $modeKey => $modeInfo)
                                            <label class="cursor-pointer rounded-2xl border p-3.5 transition flex items-start gap-2.5 {{ $currentMode === $modeKey ? 'border-sipega-navy bg-blue-50/40' : 'border-gray-200 bg-white hover:bg-slate-50' }}">
                                                <input type="radio" name="notif_target_mode" value="{{ $modeKey }}" {{ $currentMode === $modeKey ? 'checked' : '' }} class="mt-0.5 text-sipega-navy focus:ring-sipega-navy">
                                                <div>
                                                    <p class="text-xs font-black text-sipega-navy">{{ $modeInfo['title'] }}</p>
                                                    <p class="text-[10px] text-gray-500 mt-0.5">{{ $modeInfo['desc'] }}</p>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- Toggle Jenis Notifikasi -->
                            <div class="pt-4 border-t border-gray-100 space-y-3">
                                <h4 class="text-xs font-black text-sipega-navy uppercase tracking-wider">Jenis Informasi yang Dikirimkan</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @foreach($notificationEvents as $evKey => $evInfo)
                                        <label class="cursor-pointer flex items-start justify-between gap-3 p-3.5 rounded-2xl border border-gray-200 bg-slate-50/60 hover:bg-white transition">
                                            <div>
                                                <p class="text-xs font-black text-sipega-navy">{{ $evInfo['label'] }}</p>
                                                <p class="text-[10px] text-gray-500 mt-0.5">{{ $evInfo['desc'] }}</p>
                                            </div>
                                            <input type="checkbox" name="{{ $evKey }}" value="1" {{ ($notificationSettings[$evKey] ?? '1') === '1' ? 'checked' : '' }} class="mt-1 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4 shrink-0">
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-md transition cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Simpan Pengaturan Notifikasi</span>
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Card Uji Coba Kirim Pesan Telegram -->
                    <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 sm:p-8 space-y-4">
                        <div>
                            <h4 class="text-sm font-black text-sipega-navy uppercase tracking-wider">🧪 Uji Coba Koneksi Telegram</h4>
                            <p class="text-xs text-gray-500 mt-0.5">Kirim pesan tes setelah menyimpan Bot Token di atas. Kosongkan kolom Chat ID untuk mengirim ke Grup Kantor tersimpan.</p>
                        </div>
                        <form action="{{ route('settings.notifications.test') }}" method="POST" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input type="text" name="test_chat_id" placeholder="Chat ID tujuan tes (opsional, default: Grup Kantor)" class="flex-1 rounded-xl border-gray-200 text-xs font-mono py-2.5 px-3 focus:border-sipega-navy focus:ring-sipega-navy">
                            <button type="submit" class="px-5 py-2.5 bg-sipega-navy hover:bg-black text-white text-xs font-black rounded-xl shadow-md transition cursor-pointer shrink-0">
                                📨 Kirim Pesan Tes
                            </button>
                        </form>
                        <div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 text-[11px] text-blue-900 space-y-1">
                            <p class="font-black">Panduan singkat setup Bot Telegram (gratis):</p>
                            <p>1. Buka <b>@BotFather</b> di Telegram → ketik <code>/newbot</code> → salin <b>Bot Token</b> ke kolom di atas.</p>
                            <p>2. Untuk japri pribadi: masing-masing pegawai membuka bot Anda &amp; klik <b>Start</b>, lalu isi <b>Telegram Chat ID</b> (bisa dicek via <b>@userinfobot</b>) di menu <b>Profil</b>.</p>
                            <p>3. Untuk grup kantor: tambahkan bot ke grup Telegram instansi, lalu masukkan <b>Chat ID grup</b> (diawali <code>-100</code>).</p>
                        </div>
                    </div>
                </div>

                <!-- BARIS TOMBOL AKSI STICKY BOTTOM (TAB TUKIN, GRADE, GENERAL) -->
                <div x-show="activeTab !== 'menus' && activeTab !== 'notifications'" x-cloak class="bg-white/95 backdrop-blur-md p-4 rounded-2xl shadow-lg border border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-3 sticky bottom-4 z-20">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <p class="text-xs font-bold text-gray-600">
                            Pastikan data aturan sudah benar sebelum menyimpan.
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                        <a href="{{ route('tukin.index') }}" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-black rounded-xl transition">
                            Batal
                        </a>
                        <button type="submit" form="settingsForm" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-md transition transform hover:-translate-y-0.5 cursor-pointer flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Simpan Seluruh Perubahan Aturan</span>
                        </button>
                    </div>
                </div>

        </div>
    </div>

    <!-- MODAL KONFIRMASI RESET STANDAR -->
    <div id="resetModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-[2rem] shadow-2xl max-w-md w-full p-6 border border-gray-100 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl font-black shrink-0">
                    ⚠️
                </div>
                <div>
                    <h4 class="font-black text-base text-sipega-navy">Konfirmasi Reset Aturan</h4>
                    <p class="text-xs text-gray-400 font-medium">Kembalikan ke standar resmi Permendikdasmen 14/2025</p>
                </div>
            </div>

            <p class="text-xs text-gray-600 leading-relaxed">
                Tindakan ini akan mengembalikan seluruh persentase pemotongan jam kerja (TL 1-5), ketidakhadiran (TKD/TKP/Alpa), evaluasi kinerja, pajak, dan nominal plafon tukin grade 1-17 ke standar asli bawaan <strong>Permendikdasmen No. 14 Tahun 2025</strong> dan <strong>Perpres No. 18 Tahun 2025</strong>.
            </p>

            <form action="{{ route('settings.tukin.reset') }}" method="POST" class="pt-2 flex justify-end gap-2">
                @csrf
                <button type="button" onclick="document.getElementById('resetModal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 text-xs font-black rounded-xl">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl shadow-md transition">
                    Ya, Reset ke Standar Resmi
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
