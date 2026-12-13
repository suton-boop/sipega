<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-indigo-700 text-white">02. ARSIP &bull; ARSIP KEDINASAN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Arsip Kedinasan 🏛️</h2>
                <p class="text-xs text-gray-500 font-medium">Arsip Laporan Perjalanan Dinas, Daftar Hadir & Notula Rapat, serta Publikasi Jadwal Piket Layanan.</p>
            </div>
            <form method="GET" action="{{ route('arsip.kedinasan') }}" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari kegiatan / lokasi / ST..." class="rounded-xl border-gray-300 text-xs font-bold">
                <button type="submit" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black">Cari</button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- 1. Laporan Perjalanan Dinas -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">🧳 Laporan Perjalanan Dinas</h3>
                        <a href="{{ route('travel-reports.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Buka Modul &rarr;</a>
                    </div>
                    <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                        @forelse($travelReports as $tr)
                            <div class="p-3.5 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-sipega-navy truncate">{{ $tr->activity_name }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $tr->employee_name }} &bull; {{ $tr->location }} &bull; {{ $tr->formatted_date_range }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('travel-reports.show', $tr->id) }}" class="text-[10px] font-bold text-sipega-navy hover:underline">Lihat</a>
                                    <a href="{{ route('travel-reports.pdf', $tr->id) }}" class="px-2.5 py-1 bg-sipega-orange text-white rounded-lg text-[10px] font-black">PDF</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada arsip perjalanan dinas.</p>
                        @endforelse
                    </div>
                </div>

                <!-- 2. Arsip Rapat & Notula -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">📅 Arsip Rapat, Daftar Hadir & Notula</h3>
                        <a href="{{ route('attendance.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Buka Modul &rarr;</a>
                    </div>
                    <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                        @forelse($meetings as $mt)
                            <div class="p-3.5 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-sipega-navy truncate">{{ $mt->title }}</p>
                                    <p class="text-[10px] text-gray-400">{{ \Carbon\Carbon::parse($mt->date)->translatedFormat('d M Y') }} &bull; {{ $mt->location_name ?? 'Ruang Rapat' }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('admin.meetings.download-attendance', $mt->id) }}" class="px-2.5 py-1 bg-sipega-navy text-white rounded-lg text-[10px] font-black">Daftar Hadir</a>
                                    <a href="{{ route('admin.meetings.download-minutes', $mt->id) }}" class="px-2.5 py-1 bg-emerald-600 text-white rounded-lg text-[10px] font-black">Notula</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada arsip rapat.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- 3. Publikasi Jadwal Piket -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">🛡️ Arsip Publikasi Jadwal Piket Layanan</h3>
                    <a href="{{ route('piket.dashboard') }}" class="text-xs font-bold text-emerald-700 hover:underline">Buka Piket &rarr;</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @forelse($piketPublications as $pub)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-gray-100">
                            <p class="text-xs font-black text-sipega-navy">{{ $pub->title }}</p>
                            <p class="text-[10px] text-gray-500 mt-1">No: {{ $pub->document_number }} &bull; Tahun {{ $pub->year }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 italic col-span-full">Belum ada dokumen publikasi jadwal piket.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
