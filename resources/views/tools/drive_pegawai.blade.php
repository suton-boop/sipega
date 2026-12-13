<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-blue-600 text-white">07. TOOLS DIGITAL &bull; DRIVE PEGAWAI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Drive Pegawai (Google Drive Integrasi) ☁️</h2>
                <p class="text-xs text-gray-500 font-medium">Akses folder Google Drive pribadi Anda untuk penyimpanan bukti dukung SKP dan dokumen digital.</p>
            </div>
            <a href="{{ route('agenda.index') }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50 transition">
                Ke Agenda & Realisasi &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs font-bold text-emerald-800">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-xs font-bold text-rose-800">{{ session('error') }}</div>
            @endif

            <div class="bg-gradient-to-br from-sipega-navy via-slate-900 to-blue-950 p-8 rounded-[2.5rem] text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div class="space-y-2">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $driveConfigured ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }}">
                        {{ $driveConfigured ? '✓ Layanan Google Drive Aktif (' . strtoupper($authMode) . ')' : '⏳ Koneksi Otomatis Belum Dikonfigurasi' }}
                    </span>
                    <h3 class="text-2xl font-black">Folder Digital: {{ $user->name }}</h3>
                    <p class="text-xs text-slate-300 font-medium">NIP: {{ $user->nip ?: '-' }} &bull; Folder otomatis bernama <code class="bg-white/10 px-2 py-0.5 rounded">{{ $user->nip ?: 'NIP' }} - {{ $user->name }}</code></p>
                </div>

                <div class="flex flex-wrap gap-3">
                    @if(!empty($user->drive_folder_link))
                        <a href="{{ $user->drive_folder_link }}" target="_blank" rel="noopener" class="px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-black rounded-2xl shadow-lg transition">
                            📂 Buka Google Drive Saya &rarr;
                        </a>
                    @endif
                    <form action="{{ route('agenda.generate_my_folder') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-5 py-3 bg-sipega-orange hover:bg-orange-600 text-white text-xs font-black rounded-2xl shadow-lg transition cursor-pointer">
                            ⚡ {{ !empty($user->drive_folder_link) ? 'Sinkron / Cek Folder Otomatis' : 'Buat Folder Drive Otomatis' }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="bg-white p-6 sm:p-8 rounded-[2rem] shadow-sm border border-gray-100 space-y-5">
                <div>
                    <h4 class="text-sm font-black text-sipega-navy uppercase tracking-wider">Tautan Folder Google Drive Pegawai</h4>
                    <p class="text-xs text-gray-500 mt-1">Anda dapat melihat tautan folder saat ini atau memperbaruinya secara manual jika memiliki folder khusus.</p>
                </div>

                <form action="{{ route('agenda.drive_folder.update') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[10px] font-black uppercase text-gray-500 mb-1">URL Folder Google Drive Anda</label>
                        <input type="url" name="drive_folder_link" value="{{ $user->drive_folder_link }}" placeholder="https://drive.google.com/drive/folders/..." class="w-full rounded-xl border-gray-300 text-xs font-bold">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <a href="{{ route('drive.my_folder') }}" target="_blank" class="text-xs font-black text-blue-600 hover:underline">
                            Coba Buka Pintasan Langsung (`drive.my_folder`) &rarr;
                        </a>
                        <button type="submit" class="px-5 py-2.5 bg-sipega-navy hover:bg-slate-800 text-white text-xs font-black rounded-xl transition cursor-pointer">
                            Simpan Tautan Drive
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
