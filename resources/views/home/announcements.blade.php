<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-orange text-white">01. HOME &bull; PENGUMUMAN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Papan Pengumuman Resmi 📢</h2>
                <p class="text-xs text-gray-500 font-medium">Informasi kedinasan, kebijakan kepegawaian, dan agenda penting satuan kerja.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50 transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs font-bold text-emerald-800">{{ session('success') }}</div>
            @endif

            @if($canManage)
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100" x-data="{ openForm: false }">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-sipega-navy uppercase tracking-wider">Terbitkan Pengumuman Baru</h3>
                            <p class="text-xs text-gray-400 font-medium">Pengumuman akan tampil kepada seluruh pegawai.</p>
                        </div>
                        <button type="button" @click="openForm = !openForm" class="px-4 py-2 bg-sipega-navy hover:bg-sipega-orange text-white text-xs font-black rounded-xl transition cursor-pointer">
                            <span x-text="openForm ? 'Tutup Form' : '+ Buat Pengumuman'"></span>
                        </button>
                    </div>

                    <form x-show="openForm" x-cloak action="{{ route('home.announcements.store') }}" method="POST" class="mt-5 pt-5 border-t border-gray-100 space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2">
                                <label class="block text-[10px] font-black uppercase text-gray-500 mb-1">Judul Pengumuman</label>
                                <input type="text" name="title" required placeholder="Contoh: Penyesuaian Jam Kerja Bulan Ramadhan" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-black uppercase text-gray-500 mb-1">Kategori</label>
                                <select name="category" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                                    <option value="umum">Umum</option>
                                    <option value="kepegawaian">Kepegawaian</option>
                                    <option value="penting">Penting / Segera</option>
                                    <option value="agenda">Agenda Satker</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-gray-500 mb-1">Isi Pengumuman</label>
                            <textarea name="content" rows="4" required placeholder="Tuliskan detail pengumuman..." class="w-full rounded-xl border-gray-300 text-xs"></textarea>
                        </div>
                        <div class="flex items-center justify-between">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-gray-700">
                                <input type="checkbox" name="is_pinned" value="1" class="rounded text-sipega-orange">
                                <span>Sematkan di bagian atas (Pin)</span>
                            </label>
                            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow transition">
                                Publikasikan Pengumuman
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Filter & Search -->
            <form method="GET" action="{{ route('home.announcements') }}" class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach(['all' => 'Semua', 'penting' => 'Penting', 'kepegawaian' => 'Kepegawaian', 'agenda' => 'Agenda', 'umum' => 'Umum'] as $k => $lbl)
                        <a href="{{ route('home.announcements', ['category' => $k, 'q' => $search]) }}"
                           class="px-3.5 py-2 rounded-xl text-xs font-black transition {{ $category === $k ? 'bg-sipega-navy text-white' : 'bg-slate-50 text-gray-600 hover:bg-slate-100' }}">
                            {{ $lbl }}
                        </a>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari pengumuman..." class="rounded-xl border-gray-300 text-xs font-bold">
                    <input type="hidden" name="category" value="{{ $category }}">
                    <button type="submit" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black">Cari</button>
                </div>
            </form>

            <!-- Daftar Pengumuman -->
            <div class="space-y-4">
                @forelse($announcements as $item)
                    <div class="bg-white p-6 rounded-[2rem] shadow-sm border {{ $item->is_pinned ? 'border-sipega-orange/50 ring-2 ring-sipega-orange/10' : 'border-gray-100' }}">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($item->is_pinned)
                                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-sipega-orange text-white">📌 Disematkan</span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-blue-100 text-blue-800">{{ $item->category }}</span>
                                <span class="text-xs text-gray-400 font-semibold">
                                    {{ optional($item->published_at ?? $item->created_at)->translatedFormat('d F Y, H:i') }} WITA
                                </span>
                            </div>
                            @if($canManage)
                                <form action="{{ route('home.announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-bold text-rose-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </div>
                        <h3 class="text-lg font-black text-sipega-navy">{{ $item->title }}</h3>
                        <p class="text-sm text-gray-600 leading-relaxed mt-2 whitespace-pre-line">{{ $item->content }}</p>
                        @if($item->creator)
                            <p class="text-[11px] text-gray-400 font-bold mt-4 pt-3 border-t border-gray-100">Diterbitkan oleh: {{ $item->creator->name }}</p>
                        @endif
                    </div>
                @empty
                    <div class="bg-white p-12 rounded-[2rem] shadow-sm border border-gray-100 text-center">
                        <div class="text-4xl mb-3">📢</div>
                        <h4 class="text-sm font-black text-sipega-navy">Belum Ada Pengumuman</h4>
                        <p class="text-xs text-gray-400 mt-1">Pengumuman resmi instansi akan ditampilkan di halaman ini.</p>
                    </div>
                @endforelse
            </div>

            <div>
                {{ $announcements->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
