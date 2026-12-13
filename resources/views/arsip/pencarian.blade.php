<x-app-layout>
    <x-slot name="header">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-orange text-white">02. ARSIP &bull; PENCARIAN ARSIP</span>
            <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Pencarian Arsip Terpadu 🔍</h2>
            <p class="text-xs text-gray-500 font-medium">Cari dokumen dari Arsip Pribadi, Arsip Surat, Arsip Kepegawaian, dan Arsip Kedinasan dalam satu tempat.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="GET" action="{{ route('arsip.pencarian') }}" class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Kata Kunci Dokumen</label>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Ketik nomor surat, judul kegiatan, lokasi, atau catatan..." class="w-full rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Kategori Arsip</label>
                    <select name="kategori" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                        <option value="all" {{ $kategori === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                        <option value="pribadi" {{ $kategori === 'pribadi' ? 'selected' : '' }}>Arsip Pribadi</option>
                        <option value="surat" {{ $kategori === 'surat' ? 'selected' : '' }}>Arsip Surat</option>
                        <option value="kepegawaian" {{ $kategori === 'kepegawaian' ? 'selected' : '' }}>Arsip Kepegawaian</option>
                        <option value="kedinasan" {{ $kategori === 'kedinasan' ? 'selected' : '' }}>Arsip Kedinasan</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <div class="flex-1">
                        <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Bulan</label>
                        <input type="month" name="month" value="{{ $month }}" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-sipega-navy hover:bg-sipega-orange text-white rounded-xl text-xs font-black self-end transition">
                        Cari
                    </button>
                </div>
            </form>

            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">
                        {{ $hasSearched ? 'Hasil Pencarian (' . $results->count() . ' dokumen)' : 'Mulai Pencarian Arsip' }}
                    </h3>
                </div>
                @if($hasSearched)
                    <div class="divide-y divide-gray-100">
                        @forelse($results as $res)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[9px] font-black uppercase">{{ $res['kategori'] }}</span>
                                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[9px] font-black uppercase">{{ $res['badge'] }}</span>
                                    </div>
                                    <h4 class="text-sm font-black text-sipega-navy">{{ $res['title'] }}</h4>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $res['meta'] }}</p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ $res['url'] }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-sipega-navy text-xs font-black rounded-xl">Buka</a>
                                    @if(!empty($res['download_url']))
                                        <a href="{{ $res['download_url'] }}" class="px-3.5 py-2 bg-sipega-orange hover:bg-orange-600 text-white text-xs font-black rounded-xl">PDF</a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-10 text-center text-xs text-gray-400">Tidak ditemukan dokumen arsip yang sesuai kata kunci.</div>
                        @endforelse
                    </div>
                @else
                    <div class="p-10 text-center text-xs text-gray-400">Masukkan kata kunci, pilih kategori, atau tentukan bulan untuk mencari arsip.</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
