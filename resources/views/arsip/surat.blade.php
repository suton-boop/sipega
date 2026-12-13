<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-blue-700 text-white">02. ARSIP &bull; ARSIP SURAT</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Arsip Surat (SK & Surat Tugas) ✉️</h2>
                <p class="text-xs text-gray-500 font-medium">Direktori arsip Surat Keputusan (SK) dan Surat Tugas (ST) kedinasan.</p>
            </div>
            <a href="{{ route('letters.index') }}" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black hover:bg-slate-800 transition">
                Buka Manajemen SK & ST &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Filter -->
            <form method="GET" action="{{ route('arsip.surat') }}" class="bg-white p-5 rounded-[2rem] shadow-sm border border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Kata Kunci</label>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Nomor / Judul / Lokasi..." class="w-full rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Jenis Surat</label>
                    <select name="type" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                        <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Semua Jenis</option>
                        <option value="ST" {{ $type === 'ST' ? 'selected' : '' }}>Surat Tugas (ST)</option>
                        <option value="SK" {{ $type === 'SK' ? 'selected' : '' }}>Surat Keputusan (SK)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Kategori Tugas</label>
                    <select name="category" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                        <option value="all" {{ $category === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                        <option value="DLK" {{ $category === 'DLK' ? 'selected' : '' }}>DLK (Kantor)</option>
                        <option value="DLP" {{ $category === 'DLP' ? 'selected' : '' }}>DLP (Pusat)</option>
                        <option value="DLN" {{ $category === 'DLN' ? 'selected' : '' }}>DLN (Kemitraan)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Bulan</label>
                    <input type="month" name="month" value="{{ $month }}" class="w-full rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Filter</button>
                    <a href="{{ route('arsip.surat') }}" class="px-3 py-2.5 bg-slate-100 text-gray-700 rounded-xl text-xs font-bold">Reset</a>
                </div>
            </form>

            <!-- Tabel Arsip Surat Formal -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">Daftar Arsip Surat Resmi</h3>
                    <span class="text-xs font-bold text-gray-400">{{ $letters->total() }} surat</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left">Jenis & Nomor</th>
                                <th class="px-5 py-3 text-left">Perihal / Judul</th>
                                <th class="px-5 py-3 text-left">Tanggal</th>
                                <th class="px-5 py-3 text-left">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($letters as $letter)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5">
                                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-black">{{ $letter->type }}</span>
                                        <div class="font-bold text-sipega-navy mt-1">{{ $letter->number ?: ($letter->sk_number ?: 'Belum Bernomor') }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-gray-800">{{ $letter->title }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $letter->location ?: '-' }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-gray-600 font-semibold">
                                        {{ $letter->date_start ? $letter->date_start->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $letter->status === 'Approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $letter->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                        <a href="{{ route('letters.show', $letter->id) }}" class="text-sipega-navy font-black hover:underline">Detail</a>
                                        <a href="{{ $letter->type === 'SK' ? route('letters.pdf_sk', $letter->id) : route('letters.pdf_st', $letter->id) }}" class="text-sipega-orange font-black hover:underline">PDF</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-gray-400">Tidak ada arsip surat yang cocok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">
                    {{ $letters->links() }}
                </div>
            </div>

            <!-- Arsip Surat Tugas Cepat (SIPEGA-Assign) -->
            @if($assignments->isNotEmpty())
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">Arsip Surat Tugas Cepat (SIPEGA-Assign)</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($assignments as $st)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-gray-100 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-black text-sipega-navy truncate">{{ $st->title }}</p>
                                <p class="text-[10px] text-gray-400">{{ \Carbon\Carbon::parse($st->date)->translatedFormat('d M Y') }}</p>
                            </div>
                            <a href="{{ route('assign.pdf', $st->id) }}" class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-[10px] font-black shrink-0">PDF</a>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
