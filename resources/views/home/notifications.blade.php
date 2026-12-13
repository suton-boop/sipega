<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">01. HOME &bull; NOTIFIKASI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Pusat Notifikasi Sistem 🔔</h2>
                <p class="text-xs text-gray-500 font-medium">Ringkasan pemberitahuan tugas, persetujuan cuti, MiK, kinerja, rapat, dan Tukin Anda.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50 transition">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Filter Kategori -->
            <div class="bg-white p-3 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap gap-2">
                @php
                    $tabs = [
                        'all' => 'Semua',
                        'surat' => 'Surat Tugas',
                        'cuti' => 'Cuti ASN',
                        'mik' => 'Izin MiK',
                        'kinerja' => 'Kinerja SKP',
                        'rapat' => 'Rapat',
                        'tukin' => 'Tukin',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('home.notifications', ['category' => $key]) }}"
                       class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 {{ $category === $key ? 'bg-sipega-navy text-white shadow' : 'bg-slate-50 text-gray-600 hover:bg-slate-100' }}">
                        <span>{{ $label }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ $category === $key ? 'bg-sipega-orange text-white' : 'bg-white text-gray-600 border border-gray-200' }}">
                            {{ $counts[$key] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>

            <!-- Daftar Notifikasi -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                @forelse($notifications as $item)
                    <div class="p-5 sm:p-6 border-b border-gray-100 last:border-b-0 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-slate-100 flex items-center justify-center text-xl shrink-0">
                                {{ $item['icon'] }}
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $item['badge_color'] }}">
                                        {{ $item['badge'] }}
                                    </span>
                                    @if(!empty($item['time']))
                                        <span class="text-[11px] text-gray-400 font-semibold">
                                            {{ \Carbon\Carbon::parse($item['time'])->diffForHumans() }}
                                        </span>
                                    @endif
                                </div>
                                <h4 class="text-sm font-black text-sipega-navy">{{ $item['title'] }}</h4>
                                <p class="text-xs text-gray-500 font-medium mt-0.5">{{ $item['desc'] }}</p>
                            </div>
                        </div>
                        <a href="{{ $item['url'] }}" class="px-4 py-2 bg-sipega-navy hover:bg-sipega-orange text-white text-xs font-black rounded-xl transition shrink-0 text-center">
                            {{ $item['action_label'] }} &rarr;
                        </a>
                    </div>
                @empty
                    <div class="p-12 text-center">
                        <div class="text-4xl mb-3">🔕</div>
                        <h4 class="text-sm font-black text-sipega-navy">Belum Ada Notifikasi</h4>
                        <p class="text-xs text-gray-400 mt-1">Semua aktivitas dan persetujuan pada kategori ini sudah bersih.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
