@php
    $isSpecial = $isSpecial ?? false;
    $routePrefix = $routePrefix ?? ($isSpecial ? 'special-letters' : 'letters');
    $letterLabel = $letterLabel ?? ($isSpecial ? 'Surat Khusus' : 'Surat Tugas');
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <a href="{{ route($routePrefix . '.index') }}" class="text-xs font-bold text-gray-400 hover:text-sipega-navy flex items-center gap-1 mb-1">
                    ← Kembali ke Daftar {{ $letterLabel }}
                </a>
                <h2 class="font-black text-2xl text-sipega-navy leading-tight uppercase tracking-wider flex items-center gap-2">
                    <span>{{ $isSpecial ? '🔐' : '📝' }} Buat {{ $letterLabel }} Baru</span>
                    @if($isSpecial)
                        <span class="px-2.5 py-1 bg-emerald-600 text-white text-[10px] font-black rounded-full uppercase tracking-widest">Khusus Kasubag • Status DL</span>
                    @endif
                </h2>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="suratTugasApp()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
            <div class="p-5 bg-red-50 border-l-4 border-red-500 rounded-2xl text-red-800 shadow-sm">
                <div class="font-black text-sm mb-2 flex items-center gap-2">
                    <span>⚠️</span> Terdapat kesalahan pengisian:
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 font-bold">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <form action="{{ route($routePrefix . '.store') }}" method="POST" id="stForm">
                @csrf

                <!-- 1. PILIH MODEL SURAT TUGAS (5 MODEL) -->
                <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] border border-gray-100 shadow-xl space-y-6">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-sipega-orange bg-orange-50 px-3 py-1 rounded-full border border-orange-100">LANGKAH 1</span>
                        <h3 class="text-xl font-black text-sipega-navy mt-2">Pilih Model {{ $letterLabel }}</h3>
                        <p class="text-xs text-gray-400 font-bold mt-0.5">
                            @if($isSpecial)
                                Pilihan model sama dengan Surat Tugas resmi BPMP Kalimantan Timur. Pegawai yang ditugaskan akan otomatis berstatus <b>DL</b> setelah disetujui.
                            @else
                                Sesuaikan dengan format fisik dokumen resmi BPMP Kalimantan Timur
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <!-- Model 1 -->
                        <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selectedModel === 'model_1' ? 'border-sipega-orange bg-orange-50/40 shadow-md ring-2 ring-orange-200' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="st_model" value="model_1" x-model="selectedModel" class="sr-only" @change="handleModelChange('model_1')">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black" :class="selectedModel === 'model_1' ? 'text-sipega-orange' : 'text-gray-700'">MODEL 1</span>
                                <span class="text-lg">👤</span>
                            </div>
                            <span class="text-xs font-black text-sipega-navy mt-2">Surat Tugas 1 Orang</span>
                            <span class="text-[10px] text-gray-500 mt-1 font-medium leading-tight">Perorangan / Narasumber tunggal. Format 1 halaman pas.</span>
                        </label>

                        <!-- Model 2 -->
                        <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selectedModel === 'model_2' ? 'border-sipega-orange bg-orange-50/40 shadow-md ring-2 ring-orange-200' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="st_model" value="model_2" x-model="selectedModel" class="sr-only" @change="handleModelChange('model_2')">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black" :class="selectedModel === 'model_2' ? 'text-sipega-orange' : 'text-gray-700'">MODEL 2</span>
                                <span class="text-lg">👥</span>
                            </div>
                            <span class="text-xs font-black text-sipega-navy mt-2">Kolektif (>1 Orang)</span>
                            <span class="text-[10px] text-gray-500 mt-1 font-medium leading-tight">Banyak pegawai. Tabel 3 kolom (No, Nama/NIP/Pkt, Jabatan).</span>
                        </label>

                        <!-- Model 3 -->
                        <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selectedModel === 'model_3' ? 'border-sipega-orange bg-orange-50/40 shadow-md ring-2 ring-orange-200' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="st_model" value="model_3" x-model="selectedModel" class="sr-only" @change="handleModelChange('model_3')">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black" :class="selectedModel === 'model_3' ? 'text-sipega-orange' : 'text-gray-700'">MODEL 3</span>
                                <span class="text-lg">💻</span>
                            </div>
                            <span class="text-xs font-black text-sipega-navy mt-2">Kegiatan Daring</span>
                            <span class="text-[10px] text-gray-500 mt-1 font-medium leading-tight">Pelatihan Teknis / Bimtek online. Tempat otomatis Daring.</span>
                        </label>

                        <!-- Model 4 -->
                        <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selectedModel === 'model_4' ? 'border-sipega-orange bg-orange-50/40 shadow-md ring-2 ring-orange-200' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="st_model" value="model_4" x-model="selectedModel" class="sr-only" @change="handleModelChange('model_4')">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black" :class="selectedModel === 'model_4' ? 'text-sipega-orange' : 'text-gray-700'">MODEL 4</span>
                                <span class="text-lg">📑</span>
                            </div>
                            <span class="text-xs font-black text-sipega-navy mt-2">Lampiran Matriks</span>
                            <span class="text-[10px] text-gray-500 mt-1 font-medium leading-tight">Pengantar di Hal 1, Lampiran matriks penugasan per Kab/Kota.</span>
                        </label>

                        <!-- Model 5 -->
                        <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="selectedModel === 'model_5' ? 'border-sipega-orange bg-orange-50/40 shadow-md ring-2 ring-orange-200' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="st_model" value="model_5" x-model="selectedModel" class="sr-only" @change="handleModelChange('model_5')">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black" :class="selectedModel === 'model_5' ? 'text-sipega-orange' : 'text-gray-700'">MODEL 5</span>
                                <span class="text-lg">🏷️</span>
                            </div>
                            <span class="text-xs font-black text-sipega-navy mt-2">Kolom Keterangan</span>
                            <span class="text-[10px] text-gray-500 mt-1 font-medium leading-tight">Tabel 4 kolom dengan kolom Keterangan (Pokja/Bidang/Tugas).</span>
                        </label>
                    </div>
                </div>

                <!-- 2. KATEGORI SURAT TUGAS (3 KATEGORI) -->
                <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] border border-gray-100 shadow-xl space-y-4 mt-6">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-blue-600 bg-blue-50 px-3 py-1 rounded-full border border-blue-100">LANGKAH 2</span>
                        <h3 class="text-xl font-black text-sipega-navy mt-2">Pilih Kategori Surat Tugas</h3>
                        <p class="text-xs text-gray-400 font-bold mt-0.5">Digunakan untuk akumulasi otomatis pada Rekapitulasi Tugas (Travel Recap)</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <label class="flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="category === 'DLK' ? 'border-blue-600 bg-blue-50/40 ring-2 ring-blue-100' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="category" value="DLK" x-model="category" class="text-blue-600 focus:ring-blue-500">
                            <div>
                                <span class="text-xs font-black text-blue-950 block">🏢 Kategori 1: DLK</span>
                                <span class="text-[11px] font-bold text-gray-600">Surat Tugas Kegiatan Kantor</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="category === 'DLP' ? 'border-purple-600 bg-purple-50/40 ring-2 ring-purple-100' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="category" value="DLP" x-model="category" class="text-purple-600 focus:ring-purple-500">
                            <div>
                                <span class="text-xs font-black text-purple-950 block">🏛️ Kategori 2: DLP</span>
                                <span class="text-[11px] font-bold text-gray-600">Surat Tugas Kegiatan Pusat</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all"
                               :class="category === 'DLN' ? 'border-emerald-600 bg-emerald-50/40 ring-2 ring-emerald-100' : 'border-gray-200 hover:border-gray-300'">
                            <input type="radio" name="category" value="DLN" x-model="category" class="text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="text-xs font-black text-emerald-950 block">🤝 Kategori 3: DLN</span>
                                <span class="text-[11px] font-bold text-gray-600">Surat Tugas Kegiatan Kemitraan</span>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 3. DATA DASAR UNDANGAN & DETAIL SURAT -->
                <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] border border-gray-100 shadow-xl space-y-6 mt-6">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-sipega-navy bg-slate-100 px-3 py-1 rounded-full border border-gray-200">LANGKAH 3</span>
                        <h3 class="text-xl font-black text-sipega-navy mt-2">Dasar Undangan & Detail Kegiatan</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Nomor Surat Tugas -->
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Nomor Surat Tugas <span class="text-gray-400 font-normal">(Opsional bila Draft)</span>
                            </label>
                            <input type="text" name="number" value="{{ old('number', $nextNumber) }}" placeholder="Kosongkan jika nomor diisi Kasubag saat Approve" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                            <span class="text-[10px] text-gray-400 mt-1 block">Format baku: 0701/C6.24/DM.00.02/2026 (dapat diisi otomatis/manual oleh Kasubag saat menyetujui)</span>
                        </div>

                        <!-- Judul/Perihal Tugas -->
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Nama Kegiatan / Perihal Penugasan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="title" value="{{ old('title') }}" placeholder="Contoh: Penguatan Kapasitas Calon Fasilitator Nasional BOSP..." required class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>

                        <!-- Pengundang / Dasar Surat -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Instansi Pengundang / Pejabat yang Mengundang (Dasar Surat)
                            </label>
                            <input type="text" name="invitation_from" value="{{ old('invitation_from') }}" placeholder="Contoh: Direktur Pendidikan Anak Usia Dini, Ditjen PAUD Dikdasmen, Kemendikdasmen" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>

                        <!-- Nomor Surat Undangan & Tanggal Undangan -->
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Nomor Surat Undangan
                            </label>
                            <input type="text" name="invitation_number" value="{{ old('invitation_number') }}" placeholder="Contoh: 1667/C2/DM.00.01/2026" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Tanggal Surat Undangan
                            </label>
                            <input type="date" name="invitation_date" value="{{ old('invitation_date') }}" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>

                        <!-- Hal/Perihal Undangan -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Perihal pada Surat Undangan (Hal)
                            </label>
                            <input type="text" name="invitation_subject" value="{{ old('invitation_subject') }}" placeholder="Contoh: Penguatan Kapasitas Calon Fasilitator Nasional Implementasi BOSP Kinerja Terbaik Region 3 Tahun 2026" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>

                        <!-- Khusus Model 1: Pilihan Peran Penugasan -->
                        <div x-show="selectedModel === 'model_1'" x-transition class="md:col-span-2 p-5 bg-orange-50/70 rounded-2xl border-2 border-orange-200 space-y-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xl">🎯</span>
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-sipega-navy">Pilihan Peran Pegawai (Model 1) <span class="text-red-500">*</span></h4>
                                    <p class="text-[11px] text-gray-500 font-medium">Pilih peran pegawai untuk menentukan kalimat tujuan kegiatan pada Surat Tugas resmi</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                                <label class="relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all bg-white"
                                       :class="model1Role === 'Mengikuti' ? 'border-sipega-orange bg-orange-50/40 ring-2 ring-orange-200 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                                    <input type="radio" 
                                           name="model_1_role" 
                                           value="Mengikuti" 
                                           x-model="model1Role"
                                           @change="syncModel1Role('Mengikuti')"
                                           class="mt-1 text-sipega-orange focus:ring-sipega-orange">
                                    <div>
                                        <span class="text-xs font-black text-sipega-navy block">Mengikuti</span>
                                        <span class="text-[11px] text-gray-500 block mt-0.5">Untuk mengikuti Kegiatan</span>
                                        <span class="text-[10px] text-emerald-600 font-bold block mt-1">Teks surat: "Untuk mengikuti Kegiatan [Nama Kegiatan], yang akan dilaksanakan pada:"</span>
                                    </div>
                                </label>

                                <label class="relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all bg-white"
                                       :class="model1Role === 'Narasumber' ? 'border-sipega-orange bg-orange-50/40 ring-2 ring-orange-200 shadow-sm' : 'border-gray-200 hover:border-gray-300'">
                                    <input type="radio" 
                                           name="model_1_role" 
                                           value="Narasumber" 
                                           x-model="model1Role"
                                           @change="syncModel1Role('Narasumber')"
                                           class="mt-1 text-sipega-orange focus:ring-sipega-orange">
                                    <div>
                                        <span class="text-xs font-black text-sipega-navy block">Narasumber</span>
                                        <span class="text-[11px] text-gray-500 block mt-0.5">Untuk menjadi Narasumber Kegiatan</span>
                                        <span class="text-[10px] text-sipega-orange font-bold block mt-1">Teks surat: "Untuk menjadi Narasumber Kegiatan [Nama Kegiatan], yang akan dilaksanakan pada:"</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Khusus Model 4: Dasar SK & Tanggal SK Lampiran -->
                        <div x-show="selectedModel === 'model_4'" x-transition class="md:col-span-2 p-5 bg-orange-50/70 rounded-2xl border-2 border-orange-200 space-y-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xl">📑</span>
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-sipega-navy">Dasar Surat Keputusan (SK) Lampiran Model 4</h4>
                                    <p class="text-[11px] text-gray-500 font-medium">Nomor dan Tanggal SK ini akan dicantumkan pada kop Lampiran 1 dan teks penugasan Model 4</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                <div>
                                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                        Nomor SK Kepala BPMP <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" 
                                           name="sk_number" 
                                           x-model="skNumber"
                                           placeholder="Contoh: 1188/C6.24/DM.00.02/2026" 
                                           class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                                    <span class="text-[10px] text-gray-400 mt-1 block">Contoh: 1188/C6.24/DM.00.02/2026</span>
                                </div>
                                <div>
                                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                        Tanggal SK Kepala BPMP <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" 
                                           name="sk_date" 
                                           x-model="skDate"
                                           class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                                </div>
                            </div>
                        </div>

                        <!-- Mode & Tanggal Pelaksanaan -->
                        <div class="md:col-span-2 p-5 bg-slate-50/80 rounded-2xl border border-gray-200 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <label class="block text-xs font-black text-sipega-navy uppercase tracking-wider">
                                        Jadwal &amp; Tanggal Pelaksanaan Surat Tugas <span class="text-red-500">*</span>
                                    </label>
                                    <p class="text-[11px] text-gray-500 font-medium">Pilih mode rentang berurutan atau beberapa tanggal terpisah jika pelaksanaan tidak berturut-turut.</p>
                                </div>
                                <div class="flex items-center gap-2 bg-white p-1 rounded-xl border border-gray-200">
                                    <button type="button" @click="executionDateMode = 'range'; fetchConflicts()"
                                            :class="executionDateMode === 'range' ? 'bg-sipega-navy text-white shadow' : 'text-gray-600 hover:bg-gray-100'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] font-black transition cursor-pointer">
                                        📅 Rentang Berurutan
                                    </button>
                                    <button type="button" @click="executionDateMode = 'custom'; ensureCustomDateSeed(); fetchConflicts()"
                                            :class="executionDateMode === 'custom' ? 'bg-sipega-orange text-white shadow' : 'text-gray-600 hover:bg-gray-100'"
                                            class="px-3 py-1.5 rounded-lg text-[11px] font-black transition cursor-pointer">
                                        🗓️ Tanggal Terpisah / Berbeda
                                    </button>
                                </div>
                                <input type="hidden" name="execution_date_mode" :value="executionDateMode">
                            </div>

                            <!-- Mode 1: Rentang Tanggal -->
                            <div x-show="executionDateMode === 'range'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                        Tanggal Mulai Pelaksanaan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date"
                                           name="date_start"
                                           x-model="dateStart"
                                           @change="fetchConflicts()"
                                           :required="executionDateMode === 'range'"
                                           class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                                </div>
                                <div>
                                    <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                        Tanggal Selesai Pelaksanaan <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date"
                                           name="date_end"
                                           x-model="dateEnd"
                                           @change="fetchConflicts()"
                                           :required="executionDateMode === 'range'"
                                           class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                                </div>
                            </div>

                            <!-- Mode 2: Tanggal Terpisah / Tidak Berurutan -->
                            <div x-show="executionDateMode === 'custom'" x-transition class="space-y-3 bg-white p-4 rounded-2xl border border-orange-200">
                                <div class="flex flex-wrap items-end gap-3">
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-600 uppercase tracking-wider mb-1">Pilih Tanggal untuk Ditambahkan</label>
                                        <input type="date" x-model="newCustomDate" class="text-xs font-bold rounded-xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-3 py-2">
                                    </div>
                                    <button type="button" @click="addCustomDate()" class="px-4 py-2 bg-sipega-orange hover:bg-orange-600 text-white text-xs font-black rounded-xl transition cursor-pointer">
                                        ➕ Tambah Tanggal
                                    </button>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <template x-for="(d, dIdx) in customDates" :key="d">
                                        <span class="inline-flex items-center gap-2 px-3 py-1.5 bg-orange-50 border border-orange-200 text-sipega-navy rounded-xl text-xs font-black">
                                            <span x-text="formatDateChip(d)"></span>
                                            <button type="button" @click="removeCustomDate(dIdx)" class="text-rose-600 hover:text-rose-800 font-black cursor-pointer">✕</button>
                                            <input type="hidden" name="execution_dates_list[]" :value="d">
                                        </span>
                                    </template>
                                    <template x-if="customDates.length === 0">
                                        <span class="text-xs text-rose-600 font-bold">Belum ada tanggal dipilih. Tambahkan minimal 1 tanggal pelaksanaan.</span>
                                    </template>
                                </div>
                            </div>

                            <!-- Opsional: Tanggal Kegiatan Terpisah & Teks Tanggal Kustom -->
                            <div class="pt-3 border-t border-gray-200/80">
                                <label class="inline-flex items-center gap-2 text-xs font-black text-sipega-navy cursor-pointer">
                                    <input type="checkbox" x-model="hasActivityDateDiff" class="rounded text-sipega-orange focus:ring-sipega-orange">
                                    <span>📌 Tanggal Kegiatan Berbeda dengan Tanggal Pelaksanaan Tugas / Atur Teks Tanggal Manual (Opsional)</span>
                                </label>
                                <div x-show="hasActivityDateDiff" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-600 uppercase tracking-wider mb-1">Tanggal Kegiatan (Jika berbeda dari perjalanan/tugas)</label>
                                        <input type="text" name="activity_date_text" x-model="activityDateText" placeholder="Contoh: 14 s.d 15 Desember 2026" class="w-full text-xs font-bold rounded-xl border-gray-200 px-3 py-2.5">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-black text-gray-600 uppercase tracking-wider mb-1">Teks Tanggal Pelaksanaan Kustom pada Surat (Opsional)</label>
                                        <input type="text" name="custom_date_text" x-model="customDateText" placeholder="Contoh: Minggu, Selasa dan Jumat, 13, 15, dan 18 Desember 2026" class="w-full text-xs font-bold rounded-xl border-gray-200 px-3 py-2.5">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tempat Kegiatan -->
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Tempat Kegiatan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="location" x-model="locationText" required placeholder="Contoh: Ibis Styles Serpong BSD City" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>

                        <!-- Alamat Tempat Kegiatan -->
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Alamat Tempat Kegiatan <span class="text-gray-400 font-normal">(Ditulis di bawah tempat)</span>
                            </label>
                            <textarea name="address" x-model="addressText" rows="2" placeholder="Contoh: Taman Kota Barat Lot Ii No 9, Kabupaten Tangerang, Banten 15345" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-2.5"></textarea>
                        </div>

                        <!-- DIPA / Pembebanan Anggaran (Checkbox Opsional) -->
                        <div class="md:col-span-2 pt-2 border-t border-gray-100">
                            <label class="inline-flex items-center gap-3 p-3.5 bg-blue-50/70 rounded-2xl border border-blue-200 cursor-pointer w-full">
                                <input type="checkbox" x-model="useDipa" class="rounded text-sipega-orange focus:ring-sipega-orange w-4 h-4">
                                <div>
                                    <span class="text-xs font-black text-blue-950 block">💰 Pembebanan Anggaran / Sumber Dana (DIPA) — Opsional</span>
                                    <span class="text-[11px] font-medium text-blue-800">Centang jika kegiatan ini memiliki pembebanan anggaran. Jika tidak dicentang, klausul pembebanan anggaran ditiadakan pada surat tugas.</span>
                                </div>
                            </label>

                            <!-- Input DIPA yang muncul saat checkbox dicentang -->
                            <div x-show="useDipa" x-transition class="mt-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                    Sumber Dana / DIPA
                                </label>
                                <input type="text" 
                                       name="dipa_source" 
                                       x-model="dipaSource" 
                                       :disabled="!useDipa"
                                       placeholder="Contoh: DIPA Direktorat Pendidikan Anak Usia Dini / DIPA BPMP Provinsi Kalimantan Timur" 
                                       class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                            </div>
                        </div>

                        <!-- OPSI TAMPILKAN KOLOM KETERANGAN -->
                        <div class="md:col-span-2 pt-2 border-t border-gray-100">
                            <label class="inline-flex items-center gap-3 p-3 bg-amber-50/60 rounded-2xl border border-amber-200 cursor-pointer">
                                <input type="checkbox" name="show_keterangan" value="1" x-model="showKeterangan" class="rounded text-sipega-orange focus:ring-sipega-orange w-4 h-4">
                                <div>
                                    <span class="text-xs font-black text-amber-950 block">🏷️ Tampilkan Kolom Keterangan pada Surat Tugas</span>
                                    <span class="text-[11px] font-medium text-amber-800">Centang opsi ini untuk menampilkan kolom Keterangan (seperti SPMI, LITNUM, DIGITALISASI) di tabel personil dan PDF.</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- 4. TABEL PERSONIL DITUGASKAN (INTERNAL + EKSTERNAL/MITRA) -->
                @include('admin.letters.partials.participants-table')

                <!-- 5. PENANDATANGAN & TOMBOL AKSI -->
                <div class="bg-white p-6 sm:p-8 rounded-[2.5rem] border border-gray-100 shadow-xl space-y-6 mt-6">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-purple-600 bg-purple-50 px-3 py-1 rounded-full border border-purple-100">LANGKAH 5</span>
                        <h3 class="text-xl font-black text-sipega-navy mt-2">Penandatangan & Eksekusi Surat</h3>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">Nama Pejabat Penandatangan</label>
                            <input type="text" name="signatory_name" value="{{ old('signatory_name', $defaultSignatory['name']) }}" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>
                        <div>
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">NIP Pejabat</label>
                            <input type="text" name="signatory_nip" value="{{ old('signatory_nip', $defaultSignatory['nip']) }}" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>
                    </div>

                    <!-- Opsi Tanggal Tanda Tangan (Auto Sesuai Tanggal Buat & Manual di Input) -->
                    <div class="pt-4 border-t border-gray-100">
                        <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                            Tanggal Tanda Tangan Surat
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                            <label :class="signatureDateType === 'auto' ? 'border-sipega-orange bg-orange-50/40 text-orange-950' : 'border-gray-200 bg-white text-gray-700'" class="flex items-start gap-3 p-3.5 rounded-2xl border-2 cursor-pointer transition">
                                <input type="radio" name="signature_date_type" value="auto" x-model="signatureDateType" class="mt-0.5 text-sipega-orange focus:ring-sipega-orange">
                                <div>
                                    <span class="text-xs font-black block">📅 Otomatis (Sesuai Tanggal Buat)</span>
                                    <span class="text-[11px] text-gray-500 font-medium">Otomatis mengikuti tanggal dibuatnya surat: <b class="text-sipega-orange">{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</b></span>
                                </div>
                            </label>

                            <label :class="signatureDateType === 'manual' ? 'border-sipega-orange bg-orange-50/40 text-orange-950' : 'border-gray-200 bg-white text-gray-700'" class="flex items-start gap-3 p-3.5 rounded-2xl border-2 cursor-pointer transition">
                                <input type="radio" name="signature_date_type" value="manual" x-model="signatureDateType" class="mt-0.5 text-sipega-orange focus:ring-sipega-orange">
                                <div>
                                    <span class="text-xs font-black block">✍️ Manual (Input Tanggal Sendiri)</span>
                                    <span class="text-[11px] text-gray-500 font-medium">Pilih tanggal tanda tangan secara bebas</span>
                                </div>
                            </label>
                        </div>

                        <!-- Input Tanggal Manual saat mode 'manual' dipilih -->
                        <div x-show="signatureDateType === 'manual'" x-transition class="p-4 bg-gray-50 rounded-2xl border border-gray-200">
                            <label class="block text-xs font-black text-gray-700 uppercase tracking-wider mb-2">
                                Masukkan Tanggal Tanda Tangan <span class="text-red-500">*</span>
                            </label>
                            <input type="date" 
                                   name="signed_at" 
                                   x-model="signedAt"
                                   :required="signatureDateType === 'manual'"
                                   class="w-full sm:w-1/2 text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-3">
                        </div>
                    </div>

                    <!-- Opsi Pindahkan Paragraf Penutup ke Halaman Tanda Tangan -->
                    <div class="pt-4 border-t border-gray-100">
                        <label class="flex items-start gap-3 p-4 bg-orange-50/70 hover:bg-orange-50 rounded-2xl border border-orange-200 cursor-pointer transition">
                            <input type="checkbox" name="break_closing_paragraph" value="1" {{ old('break_closing_paragraph') ? 'checked' : '' }} class="mt-1 rounded border-gray-300 text-sipega-orange focus:ring-sipega-orange w-4 h-4">
                            <div>
                                <span class="block text-xs font-black text-sipega-navy uppercase tracking-wider">📄 Pindahkan Paragraf Penutup & Tanda Tangan ke Halaman Baru</span>
                                <span class="block text-[11px] text-gray-600 font-medium mt-0.5 leading-relaxed">
                                    Aktifkan opsi ini jika jumlah personil banyak sehingga tanda tangan terpisah sendirian di halaman kedua. Paragraf penutup (<i>"Surat tugas ini dibuat untuk dilaksanakan..."</i>) akan dipindahkan bersama tanda tangan ke halaman berikutnya sehingga rapi dan tidak menggantung sendirian.
                                </span>
                            </div>
                        </label>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row justify-end items-center gap-4">
                        <!-- Hidden action_type -->
                        <input type="hidden" name="action_type" id="actionType" value="save">

                        <a href="{{ route($routePrefix . '.index') }}" class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-black text-xs uppercase tracking-widest rounded-2xl transition">
                            Batal
                        </a>

                        <!-- Tombol Simpan Draft -->
                        <button type="submit" onclick="document.getElementById('actionType').value='save'" class="px-6 py-3 bg-sipega-navy hover:bg-black text-white font-black text-xs uppercase tracking-widest rounded-2xl transition shadow-lg flex items-center gap-2">
                            <span>💾</span> Simpan Sebagai Draft
                        </button>

                        <!-- Tombol Simpan & Approve -->
                        <button type="submit" onclick="document.getElementById('actionType').value='approve'" class="px-8 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs uppercase tracking-widest rounded-2xl transition shadow-xl shadow-emerald-600/20 flex items-center gap-2">
                            <span>✅</span> Simpan & Setujui (Approve)
                        </button>
                    </div>
                </div>

                <!-- Modal Peringatan Bentrok Tugas -->
                <div x-show="conflictModal.open" 
                     style="display: none;"
                     class="fixed inset-0 z-50 overflow-y-auto"
                     aria-labelledby="modal-title" role="dialog" aria-modal="true">
                    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <!-- Backdrop -->
                        <div x-show="conflictModal.open" 
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0"
                             x-transition:enter-end="opacity-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100"
                             x-transition:leave-end="opacity-0"
                             class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" 
                             @click="conflictModal.open = false"></div>

                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                        <!-- Modal Content Box -->
                        <div x-show="conflictModal.open" 
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             class="inline-block align-bottom bg-white rounded-[2rem] text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-red-100">
                            
                            <div class="bg-gradient-to-r from-red-600 to-rose-600 px-6 py-4 flex items-center justify-between text-white">
                                <div class="flex items-center gap-3">
                                    <span class="text-2xl">🚫</span>
                                    <div>
                                        <h4 class="text-sm font-black uppercase tracking-wider">Pegawai Sedang Bertugas!</h4>
                                        <p class="text-[11px] text-red-100 font-medium">Sistem Penunjukan Ketat Bebas Bentrok</p>
                                    </div>
                                </div>
                                <button type="button" @click="conflictModal.open = false" class="text-white/80 hover:text-white font-black text-lg">✕</button>
                            </div>

                            <div class="p-6 space-y-4">
                                <template x-if="conflictModal.data">
                                    <div class="space-y-4">
                                        <!-- Profil Pegawai -->
                                        <div class="p-4 bg-red-50 rounded-2xl border border-red-100 flex items-center gap-4">
                                            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center font-black text-lg border-2 border-red-200">
                                                👤
                                            </div>
                                            <div>
                                                <h5 class="text-sm font-black text-gray-900" x-text="conflictModal.data.user_name"></h5>
                                                <p class="text-xs text-gray-500 font-mono">NIP: <span x-text="conflictModal.data.user_nip"></span></p>
                                                <span class="inline-block mt-1 px-2.5 py-0.5 bg-red-600 text-white font-black text-[9px] uppercase tracking-wider rounded-full">
                                                    Sedang Dinas / Bertugas Aktif
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Detail Surat Tugas yang Bertabrakan -->
                                        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 space-y-2 text-xs">
                                            <div class="text-[10px] font-black uppercase tracking-wider text-gray-400 mb-1">Detail Surat Tugas Aktif:</div>
                                            <div class="flex justify-between py-1 border-b border-gray-100">
                                                <span class="text-gray-500 font-medium">No. Surat Tugas</span>
                                                <span class="font-bold text-gray-800" x-text="conflictModal.data.letter_number"></span>
                                            </div>
                                            <div class="flex justify-between py-1 border-b border-gray-100">
                                                <span class="text-gray-500 font-medium">Kegiatan</span>
                                                <span class="font-bold text-gray-800 text-right ml-4" x-text="conflictModal.data.title"></span>
                                            </div>
                                            <div class="flex justify-between py-1 border-b border-gray-100">
                                                <span class="text-gray-500 font-medium">Rentang Tanggal</span>
                                                <span class="font-bold text-red-600" x-text="conflictModal.data.date_range"></span>
                                            </div>
                                            <div class="flex justify-between py-1">
                                                <span class="text-gray-500 font-medium">Lokasi</span>
                                                <span class="font-bold text-gray-800 text-right ml-4" x-text="conflictModal.data.location"></span>
                                            </div>
                                        </div>

                                        <div class="p-3.5 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-900 flex items-start gap-2">
                                            <span class="text-sm">ℹ️</span>
                                            <p class="leading-relaxed">
                                                Pegawai ini <b>tidak dapat dipilih</b> karena surat tugas terkait telah <b>Disetujui (Approved)</b> dan tanggal tugas beririsan dengan tanggal kegiatan yang Anda tentukan.
                                            </p>
                                        </div>
                                    </div>
                                </template>

                                <div class="pt-2 flex justify-end">
                                    <button type="button" @click="conflictModal.open = false" class="px-6 py-2.5 bg-gray-900 hover:bg-black text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md">
                                        Mengerti & Batalkan Pilihan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </form>

        </div>
    </div>

    <!-- SCRIPT AUTO-FILL & INTERAKSI MODEL -->
    @php
        $incomingUserIds = (array) request('users', []);
        $initialParticipants = [];
        if (!empty($incomingUserIds)) {
            foreach ($incomingUserIds as $uid) {
                $userFound = $users->firstWhere('id', (int)$uid);
                if ($userFound) {
                    $initialParticipants[] = [
                        'type' => 'internal',
                        'user_id' => (string)$userFound->id,
                        'external_partner_id' => '',
                        'external_name' => '',
                        'external_institution' => '',
                        'save_to_partners' => true,
                        'nip' => ($userFound->nip && $userFound->nip !== '-') ? $userFound->nip : '',
                        'golongan' => $userFound->pangkat_golongan ?: ($userFound->golongan ?: 'Pembina, IV/a'),
                        'position' => $userFound->position ?: 'Widyaprada Ahli Madya',
                        'custom_role' => 'Petugas',
                        'keterangan' => '',
                        'city_destination' => '',
                        'venue' => '',
                        'venues' => [''],
                        'execution_dates' => '',
                        'execution_dates_list' => [],
                        'date_start' => '',
                        'date_end' => '',
                        'new_date' => '',
                        'person_in_charge' => 'Dr. Jarwoko, M.Pd.'
                    ];
                }
            }
        }
        if (empty($initialParticipants)) {
            $initialParticipants = [
                [
                    'type' => 'internal',
                    'user_id' => '',
                    'external_partner_id' => '',
                    'external_name' => '',
                    'external_institution' => '',
                    'save_to_partners' => true,
                    'nip' => '',
                    'golongan' => '',
                    'position' => '',
                    'custom_role' => 'Petugas',
                    'keterangan' => '',
                    'city_destination' => '',
                    'venue' => '',
                    'venues' => [''],
                    'execution_dates' => '',
                    'execution_dates_list' => [],
                    'date_start' => '',
                    'date_end' => '',
                    'new_date' => '',
                    'person_in_charge' => 'Dr. Jarwoko, M.Pd.'
                ]
            ];
        }
        $defaultModel = count($incomingUserIds) > 1 ? 'model_2' : 'model_1';
    @endphp
    <script>
        // Master Data Pegawai dari Server
        const allUsersData = @json($users);
        const allPartnersData = @json($externalPartners ?? []);

        function suratTugasApp() {
            return {
                selectedModel: '{{ old('st_model', $defaultModel) }}',
                model1Role: '{{ old('model_1_role', 'Mengikuti') }}',
                category: '{{ old('category', 'DLK') }}',
                skNumber: '{{ old('sk_number', '1188/C6.24/DM.00.02/2026') }}',
                skDate: '{{ old('sk_date', '2026-09-28') }}',
                dateStart: '{{ old('date_start', request('date_start', date('Y-m-d'))) }}',
                dateEnd: '{{ old('date_end', request('date_end', request('date_start', date('Y-m-d')))) }}',
                executionDateMode: '{{ old('execution_date_mode', 'range') }}',
                customDates: @json(\App\Models\Letter::normalizeDateArray(old('execution_dates_list', []))),
                newCustomDate: '{{ date('Y-m-d') }}',
                hasActivityDateDiff: {{ old('activity_date_text') || old('custom_date_text') ? 'true' : 'false' }},
                activityDateText: '{{ old('activity_date_text', '') }}',
                customDateText: '{{ old('custom_date_text', '') }}',
                hasDifferentParticipantDates: false,
                locationText: '{{ old('location', '') }}',
                addressText: '{{ old('address', '') }}',
                showKeterangan: {{ old('show_keterangan') ? 'true' : 'false' }},
                useDipa: {{ old('dipa_source') ? 'true' : 'false' }},
                dipaSource: '{{ old('dipa_source', '') }}',
                signatureDateType: '{{ old('signature_date_type', 'auto') }}',
                signedAt: '{{ old('signed_at', date('Y-m-d')) }}',
                busyUsers: {},
                isLoadingConflicts: false,
                conflictModal: {
                    open: false,
                    data: null
                },
                participants: @json($initialParticipants),

                init() {
                    // Pastikan setiap peserta memiliki properti venues
                    this.participants.forEach(p => {
                        if (!p.venues || !Array.isArray(p.venues)) {
                            p.venues = p.venue ? p.venue.split('\n') : [''];
                        }
                        if (!Array.isArray(p.execution_dates_list)) {
                            p.execution_dates_list = [];
                        }
                        if (!p.date_start && !p.date_end && p.execution_dates_list.length > 0 && this.isContiguousDateList(p.execution_dates_list)) {
                            p.date_start = p.execution_dates_list[0];
                            p.date_end = p.execution_dates_list[p.execution_dates_list.length - 1];
                        }
                        if (!p.execution_dates && p.execution_dates_list.length > 0) {
                            p.execution_dates = this.formatIndonesianDateRange(p.execution_dates_list);
                        }
                        if (p.execution_dates || p.execution_dates_list.length > 0) {
                            this.hasDifferentParticipantDates = true;
                        }
                    });
                    if (this.selectedModel === 'model_5') {
                        this.showKeterangan = true;
                    }
                    if (this.selectedModel === 'model_1') {
                        if (this.participants && this.participants.length > 0) {
                            this.participants[0].custom_role = this.model1Role;
                        }
                    }
                    this.fetchConflicts();
                },

                syncModel1Role(role) {
                    this.model1Role = role;
                    if (this.participants && this.participants.length > 0) {
                        this.participants[0].custom_role = role;
                    }
                },

                addVenue(rowIndex) {
                    if (!this.participants[rowIndex].venues) {
                        this.participants[rowIndex].venues = this.participants[rowIndex].venue ? this.participants[rowIndex].venue.split('\n') : [''];
                    }
                    this.participants[rowIndex].venues.push('');
                    this.syncRowVenue(rowIndex);
                },

                removeVenue(rowIndex, venueIndex) {
                    if (this.participants[rowIndex].venues && this.participants[rowIndex].venues.length > 1) {
                        this.participants[rowIndex].venues.splice(venueIndex, 1);
                        this.syncRowVenue(rowIndex);
                    }
                },

                syncRowVenue(rowIndex) {
                    const venues = this.participants[rowIndex].venues || [];
                    this.participants[rowIndex].venue = venues.map(v => v.trim()).filter(Boolean).join('\n');
                },

                ensureCustomDateSeed() {
                    if (this.customDates.length === 0 && this.dateStart) {
                        this.customDates = [this.dateStart];
                    }
                },

                addCustomDate() {
                    if (!this.newCustomDate) return;
                    if (!this.customDates.includes(this.newCustomDate)) {
                        this.customDates.push(this.newCustomDate);
                        this.customDates.sort();
                        this.fetchConflicts();
                    }
                },

                removeCustomDate(idx) {
                    this.customDates.splice(idx, 1);
                    this.fetchConflicts();
                },

                expandDateRange(startStr, endStr) {
                    if (!startStr) return [];
                    const [sy, sm, sd] = startStr.split('-').map(Number);
                    const [ey, em, ed] = (endStr || startStr).split('-').map(Number);
                    const start = new Date(Date.UTC(sy, sm - 1, sd));
                    let end = new Date(Date.UTC(ey, em - 1, ed));
                    if (end < start) end = new Date(start.getTime());

                    const out = [];
                    for (let cur = new Date(start.getTime()); cur <= end; cur.setUTCDate(cur.getUTCDate() + 1)) {
                        const y = cur.getUTCFullYear();
                        const m = String(cur.getUTCMonth() + 1).padStart(2, '0');
                        const d = String(cur.getUTCDate()).padStart(2, '0');
                        out.push(`${y}-${m}-${d}`);
                    }
                    return out;
                },

                isContiguousDateList(dates) {
                    if (!Array.isArray(dates) || dates.length <= 1) return true;
                    const sorted = [...new Set(dates)].sort();
                    for (let i = 1; i < sorted.length; i++) {
                        const [py, pm, pd] = sorted[i - 1].split('-').map(Number);
                        const [cy, cm, cd] = sorted[i].split('-').map(Number);
                        const prev = Date.UTC(py, pm - 1, pd);
                        const curr = Date.UTC(cy, cm - 1, cd);
                        if ((curr - prev) !== 86400000) return false;
                    }
                    return true;
                },

                formatIndonesianDateRange(dates) {
                    if (!Array.isArray(dates) || dates.length === 0) return '';
                    const monthsFull = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                    const sorted = [...new Set(dates)].sort();
                    const parseParts = (str) => {
                        const [y, m, d] = str.split('-');
                        return { y, m, d, monthName: monthsFull[parseInt(m, 10) - 1] || m };
                    };

                    if (sorted.length === 1) {
                        const p = parseParts(sorted[0]);
                        return `${p.d} ${p.monthName} ${p.y}`;
                    }

                    const first = parseParts(sorted[0]);
                    const last = parseParts(sorted[sorted.length - 1]);

                    if (this.isContiguousDateList(sorted)) {
                        if (first.y === last.y && first.m === last.m) {
                            return `${first.d} s.d ${last.d} ${last.monthName} ${last.y}`;
                        }
                        if (first.y === last.y) {
                            return `${first.d} ${first.monthName} s.d ${last.d} ${last.monthName} ${last.y}`;
                        }
                        return `${first.d} ${first.monthName} ${first.y} s.d ${last.d} ${last.monthName} ${last.y}`;
                    }

                    const sameMonthYear = sorted.every(d => d.slice(0, 7) === `${first.y}-${first.m}`);
                    if (sameMonthYear) {
                        const dayNums = sorted.map(d => parseParts(d).d);
                        const lastNum = dayNums.pop();
                        return `${dayNums.join(', ')} dan ${lastNum} ${first.monthName} ${first.y}`;
                    }

                    const fullItems = sorted.map(d => {
                        const p = parseParts(d);
                        return `${p.d} ${p.monthName} ${p.y}`;
                    });
                    const lastFull = fullItems.pop();
                    return `${fullItems.join(', ')} dan ${lastFull}`;
                },

                applyParticipantRange(rowIdx) {
                    const row = this.participants[rowIdx];
                    if (!row.date_start && row.date_end) {
                        row.date_start = row.date_end;
                    }
                    if (row.date_start && !row.date_end) {
                        row.date_end = row.date_start;
                    }
                    if (!row.date_start && !row.date_end) {
                        return;
                    }
                    if (row.date_end < row.date_start) {
                        row.date_end = row.date_start;
                    }
                    row.execution_dates_list = this.expandDateRange(row.date_start, row.date_end);
                    row.execution_dates = this.formatIndonesianDateRange(row.execution_dates_list);
                },

                clearParticipantDates(rowIdx) {
                    const row = this.participants[rowIdx];
                    row.date_start = '';
                    row.date_end = '';
                    row.new_date = '';
                    row.execution_dates_list = [];
                    row.execution_dates = '';
                },

                addParticipantDate(rowIdx) {
                    const row = this.participants[rowIdx];
                    const d = row.new_date;
                    if (!d) return;
                    if (!Array.isArray(row.execution_dates_list)) {
                        row.execution_dates_list = [];
                    }
                    if (!row.execution_dates_list.includes(d)) {
                        row.execution_dates_list.push(d);
                        row.execution_dates_list.sort();
                        if (this.isContiguousDateList(row.execution_dates_list)) {
                            row.date_start = row.execution_dates_list[0];
                            row.date_end = row.execution_dates_list[row.execution_dates_list.length - 1];
                        } else {
                            row.date_start = '';
                            row.date_end = '';
                        }
                        row.execution_dates = this.formatIndonesianDateRange(row.execution_dates_list);
                    }
                },

                removeParticipantDate(rowIdx, dIdx) {
                    const row = this.participants[rowIdx];
                    row.execution_dates_list.splice(dIdx, 1);
                    if (row.execution_dates_list.length === 0) {
                        row.date_start = '';
                        row.date_end = '';
                        row.execution_dates = '';
                    } else {
                        if (this.isContiguousDateList(row.execution_dates_list)) {
                            row.date_start = row.execution_dates_list[0];
                            row.date_end = row.execution_dates_list[row.execution_dates_list.length - 1];
                        } else {
                            row.date_start = '';
                            row.date_end = '';
                        }
                        row.execution_dates = this.formatIndonesianDateRange(row.execution_dates_list);
                    }
                },

                formatDateChip(dateStr) {
                    if (!dateStr) return '';
                    const parts = dateStr.split('-');
                    if (parts.length !== 3) return dateStr;
                    const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                    return `${parts[2]} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
                },

                async fetchConflicts() {
                    if (this.executionDateMode === 'range' && !this.dateStart) return;
                    if (this.executionDateMode === 'custom' && this.customDates.length === 0) {
                        this.busyUsers = {};
                        return;
                    }
                    this.isLoadingConflicts = true;
                    try {
                        const params = new URLSearchParams({
                            execution_date_mode: this.executionDateMode,
                            date_start: this.dateStart || '',
                            date_end: this.dateEnd || this.dateStart || '',
                        });
                        if (this.executionDateMode === 'custom') {
                            this.customDates.forEach(d => params.append('execution_dates_list[]', d));
                        }
                        const res = await fetch(`{{ route($routePrefix . '.check_conflicts') }}?${params.toString()}`);
                        const data = await res.json();
                        if (data.success) {
                            this.busyUsers = data.conflicts || {};
                        }
                    } catch (e) {
                        console.error('Error fetching conflicts:', e);
                    } finally {
                        this.isLoadingConflicts = false;
                    }
                },

@include('admin.letters.partials.participants-js-methods')

                handleModelChange(model) {
                    if (model === 'model_1') {
                        // Batasi 1 orang
                        if (this.participants.length > 1) {
                            this.participants = [this.participants[0]];
                        }
                        if (!this.model1Role) {
                            this.model1Role = 'Mengikuti';
                        }
                        if (this.participants[0]) {
                            this.participants[0].custom_role = this.model1Role;
                        }
                    } else if (model === 'model_3') {
                        // Otomatis tempat Daring jika kosong
                        if (!this.locationText || this.locationText === '') {
                            this.locationText = 'Daring';
                        }
                    } else if (model === 'model_5') {
                        this.showKeterangan = true;
                    }
                },

                removeRow(idx) {
                    this.participants.splice(idx, 1);
                },

                onUserSelect(idx) {
                    const selectedId = this.participants[idx].user_id;
                    if (!selectedId) {
                        this.participants[idx].nip = '';
                        this.participants[idx].golongan = '';
                        this.participants[idx].position = '';
                        return;
                    }

                    // Deteksi jika pegawai sedang bertugas di rentang tanggal ini
                    if (this.busyUsers[selectedId]) {
                        const conflict = this.busyUsers[selectedId];
                        this.conflictModal = {
                            open: true,
                            data: conflict
                        };
                        // Reset pilihan pada baris ini agar tidak dapat dipilih
                        this.participants[idx].user_id = '';
                        this.participants[idx].nip = '';
                        this.participants[idx].golongan = '';
                        this.participants[idx].position = '';
                        return;
                    }

                    const found = allUsersData.find(u => u.id == selectedId);
                    if (found) {
                        this.participants[idx].nip = (found.nip && found.nip !== '-') ? found.nip : '';
                        this.participants[idx].golongan = found.golongan || 'Pembina, IV/a';
                        this.participants[idx].position = found.position || 'Widyaprada Ahli Madya';
                    } else {
                        this.participants[idx].nip = '';
                        this.participants[idx].golongan = '';
                        this.participants[idx].position = '';
                    }
                }
            }
        }
    </script>
</x-app-layout>
