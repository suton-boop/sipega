<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-violet-600 text-white">07. TOOLS DIGITAL &bull; NOTULEN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Notulen Rapat &amp; Kegiatan 📝</h2>
                <p class="text-xs text-gray-500 font-medium">Susun, kelola, bagikan, dan cetak notulen resmi rapat/kegiatan lengkap dengan daftar hadir, keputusan, dan rencana tindak lanjut.</p>
            </div>
            <a href="{{ route('tools.notulen.create') }}" class="px-5 py-2.5 bg-gradient-to-r from-sipega-orange to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white text-xs font-black uppercase tracking-wider rounded-2xl shadow-lg shadow-orange-500/20 transition flex items-center gap-2">
                <span>➕</span> Buat Notulen Baru
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs font-bold text-emerald-800">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-xs font-bold text-rose-800">{{ session('error') }}</div>
            @endif

            <!-- Ringkasan Statistik -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Total Notulen</span>
                    <div class="text-2xl font-black text-sipega-navy mt-1">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Status Final</span>
                    <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['final'] }}</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-widest text-amber-600">Status Draft</span>
                    <div class="text-2xl font-black text-amber-600 mt-1">{{ $stats['draft'] }}</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-gray-100 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-widest text-violet-600">Dibagikan Satker</span>
                    <div class="text-2xl font-black text-violet-600 mt-1">{{ $stats['shared'] }}</div>
                </div>
            </div>

            <!-- Filter & Pencarian -->
            <form method="GET" action="{{ route('tools.notulen.index') }}" class="bg-white p-4 sm:p-5 rounded-3xl border border-gray-100 shadow-sm flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul rapat, nomor notulen, lokasi, pimpinan, atau pembahasan..." class="flex-1 text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-2.5">
                <select name="status" class="text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange px-4 py-2.5">
                    <option value="">Semua Status</option>
                    <option value="Final" {{ $statusFilter === 'Final' ? 'selected' : '' }}>Final</option>
                    <option value="Draft" {{ $statusFilter === 'Draft' ? 'selected' : '' }}>Draft</option>
                </select>
                <button type="submit" class="px-5 py-2.5 bg-sipega-navy hover:bg-slate-800 text-white text-xs font-black rounded-2xl transition cursor-pointer">
                    Cari
                </button>
                @if($search !== '' || $statusFilter !== '')
                    <a href="{{ route('tools.notulen.index') }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-black rounded-2xl text-center transition">Reset</a>
                @endif
            </form>

            <!-- Daftar Notulen -->
            <div class="bg-white rounded-[2rem] border border-gray-100 shadow-sm overflow-hidden">
                @if($notes->isEmpty())
                    <div class="p-12 text-center space-y-3">
                        <div class="text-4xl">📝</div>
                        <h3 class="text-base font-black text-sipega-navy">Belum Ada Notulen Tersimpan</h3>
                        <p class="text-xs text-gray-500 max-w-md mx-auto">Mulai catat hasil rapat, kesimpulan, daftar hadir, dan tindak lanjut secara terstruktur dengan tombol Buat Notulen Baru.</p>
                        <div class="pt-2">
                            <a href="{{ route('tools.notulen.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sipega-orange text-white text-xs font-black rounded-2xl shadow">
                                <span>➕</span> Buat Notulen Pertama
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-500 border-b border-gray-200">
                                    <th class="py-3.5 px-5">Judul &amp; Tanggal Rapat</th>
                                    <th class="py-3.5 px-5">Tempat &amp; Pimpinan</th>
                                    <th class="py-3.5 px-5">Notulis</th>
                                    <th class="py-3.5 px-5 text-center">Tindak Lanjut</th>
                                    <th class="py-3.5 px-5 text-center">Status</th>
                                    <th class="py-3.5 px-5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                @foreach($notes as $n)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <td class="py-4 px-5">
                                            <a href="{{ route('tools.notulen.show', $n) }}" class="font-black text-sipega-navy hover:text-sipega-orange transition block text-sm">
                                                {{ $n->title }}
                                            </a>
                                            <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-gray-500 font-semibold">
                                                <span>📅 {{ $n->meeting_date?->translatedFormat('d F Y') }}</span>
                                                @if($n->start_time)
                                                    <span>&bull; 🕒 {{ $n->start_time }}{{ $n->end_time ? ' s.d ' . $n->end_time : '' }}</span>
                                                @endif
                                                @if($n->number)
                                                    <span class="px-2 py-0.5 bg-gray-100 rounded text-[10px] font-mono font-bold text-gray-600">{{ $n->number }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-4 px-5">
                                            <div class="font-bold text-gray-800">{{ $n->location ?: '-' }}</div>
                                            @if($n->chairperson)
                                                <div class="text-[11px] text-gray-500 mt-0.5">Pimpinan: {{ $n->chairperson }}</div>
                                            @endif
                                        </td>
                                        <td class="py-4 px-5">
                                            <div class="font-bold text-gray-800">{{ $n->notulis_name ?: ($n->user?->name ?? '-') }}</div>
                                            @if($n->is_shared)
                                                <span class="inline-block mt-1 px-2 py-0.5 bg-violet-100 text-violet-700 rounded-full text-[9px] font-black uppercase">Dibagikan Satker</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-5 text-center">
                                            @php $fuCount = count($n->follow_ups ?? []); @endphp
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-black {{ $fuCount > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-gray-100 text-gray-500' }}">
                                                {{ $fuCount }} Item
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 text-center">
                                            @if($n->status === 'Final')
                                                <span class="px-3 py-1 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-black uppercase">Final</span>
                                            @else
                                                <span class="px-3 py-1 bg-amber-100 text-amber-800 rounded-full text-[10px] font-black uppercase">Draft</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-5 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="{{ route('tools.notulen.show', $n) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-sipega-navy rounded-xl text-[11px] font-black transition">Detail</a>
                                                <a href="{{ route('tools.notulen.pdf', $n) }}" target="_blank" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-[11px] font-black transition">PDF</a>
                                                @if($n->canManage(auth()->user()))
                                                    <a href="{{ route('tools.notulen.edit', $n) }}" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl text-[11px] font-black transition">Edit</a>
                                                    <form action="{{ route('tools.notulen.destroy', $n) }}" method="POST" onsubmit="return confirm('Hapus notulen ini?')" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-xl text-[11px] font-black transition cursor-pointer">✕</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-gray-100">
                        {{ $notes->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
