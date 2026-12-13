<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-violet-600 text-white">07. TOOLS DIGITAL &bull; DETAIL NOTULEN</span>
                    @if($note->status === 'Final')
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-emerald-100 text-emerald-700">FINAL</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-amber-100 text-amber-800">DRAFT</span>
                    @endif
                </div>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">{{ $note->title }}</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('tools.notulen.index') }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50 transition">
                    &larr; Daftar Notulen
                </a>
                <button type="button" onclick="copyNotulenSummary()" id="copyNotulenBtn" class="px-4 py-2 bg-slate-800 hover:bg-black text-white rounded-xl text-xs font-black transition cursor-pointer">
                    📋 Salin Ringkasan Teks
                </button>
                <a href="{{ route('tools.notulen.pdf', $note) }}" target="_blank" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black transition">
                    📄 Unduh / Cetak PDF Resmi
                </a>
                @if($note->canManage(auth()->user()))
                    <a href="{{ route('tools.notulen.edit', $note) }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-black transition">
                        ✏️ Edit
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs font-bold text-emerald-800">{{ session('success') }}</div>
            @endif

            <!-- Identitas Rapat -->
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-xs">
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Nomor Notulen</span>
                    <span class="font-black text-sipega-navy text-sm mt-0.5 block">{{ $note->number ?: '-' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Hari &amp; Tanggal</span>
                    <span class="font-black text-sipega-navy text-sm mt-0.5 block">{{ $note->meeting_date?->translatedFormat('l, d F Y') }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Waktu Pelaksanaan</span>
                    <span class="font-black text-sipega-navy text-sm mt-0.5 block">
                        {{ $note->start_time ?: '-' }}{{ $note->end_time ? ' s.d ' . $note->end_time : '' }}
                    </span>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Tempat / Ruang</span>
                    <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $note->location ?: '-' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Pimpinan Rapat</span>
                    <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $note->chairperson ?: '-' }}</span>
                </div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400 block">Notulis</span>
                    <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $note->notulis_name ?: ($note->user?->name ?? '-') }}</span>
                    @if($note->notulis_nip)
                        <span class="text-[11px] font-mono text-gray-500">NIP. {{ $note->notulis_nip }}</span>
                    @endif
                </div>
            </div>

            <!-- Peserta -->
            @if(!empty($note->participants))
                <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-3">
                    <h3 class="text-sm font-black uppercase tracking-wider text-sipega-navy">Peserta Rapat ({{ count($note->participants) }} Orang)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($note->participants as $idx => $p)
                            <div class="p-3 bg-slate-50 rounded-2xl border border-gray-100 text-xs flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-sipega-navy text-white text-[10px] font-black flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                <div class="min-w-0">
                                    <div class="font-bold text-sipega-navy truncate">{{ $p['name'] ?? '-' }}</div>
                                    @if(!empty($p['role']))
                                        <div class="text-[10px] text-gray-500 truncate">{{ $p['role'] }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Agenda, Pembahasan, Keputusan -->
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-6">
                @if(!empty($note->agenda))
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-2">Agenda / Susunan Acara</h3>
                        <div class="p-4 bg-slate-50 rounded-2xl text-xs sm:text-sm text-gray-800 whitespace-pre-line leading-relaxed">{{ $note->agenda }}</div>
                    </div>
                @endif

                <div>
                    <h3 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-2">Uraian Pembahasan / Jalannya Rapat</h3>
                    <div class="p-5 bg-slate-50 rounded-2xl text-xs sm:text-sm text-gray-800 whitespace-pre-line leading-relaxed border border-gray-100">{{ $note->discussion }}</div>
                </div>

                @if(!empty($note->decisions))
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-widest text-emerald-700 mb-2">Kesimpulan / Keputusan Rapat</h3>
                        <div class="p-5 bg-emerald-50/70 rounded-2xl text-xs sm:text-sm text-emerald-950 font-semibold whitespace-pre-line leading-relaxed border border-emerald-200">{{ $note->decisions }}</div>
                    </div>
                @endif

                @if(!empty($note->audio_path))
                    <div class="p-4 bg-slate-900 text-white rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs font-black uppercase tracking-wider">🔊 Rekaman Audio Rapat</div>
                        <audio controls src="{{ route('tools.notulen.audio', $note) }}" class="h-9 w-full sm:max-w-md"></audio>
                    </div>
                @endif
            </div>

            <!-- Rencana Tindak Lanjut -->
            @if(!empty($note->follow_ups))
                <div class="bg-white p-6 sm:p-8 rounded-[2rem] border border-gray-100 shadow-sm space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-wider text-sipega-navy">Rencana Tindak Lanjut</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-gray-50 text-[10px] font-black uppercase tracking-wider text-gray-500 border-b border-gray-200">
                                    <th class="py-3 px-4 w-10">No</th>
                                    <th class="py-3 px-4">Tugas / Tindak Lanjut</th>
                                    <th class="py-3 px-4">Penanggung Jawab</th>
                                    <th class="py-3 px-4">Batas Waktu</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($note->follow_ups as $fIdx => $fu)
                                    <tr>
                                        <td class="py-3 px-4 font-bold text-gray-400">{{ $fIdx + 1 }}</td>
                                        <td class="py-3 px-4 font-bold text-sipega-navy">{{ $fu['task'] ?? '-' }}</td>
                                        <td class="py-3 px-4 text-gray-700">{{ $fu['pic'] ?: '-' }}</td>
                                        <td class="py-3 px-4 text-gray-700">{{ $fu['deadline'] ?: '-' }}</td>
                                        <td class="py-3 px-4 text-center">
                                            @php $st = $fu['status'] ?? 'Belum'; @endphp
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase {{ $st === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : ($st === 'Proses' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800') }}">
                                                {{ $st }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @php
        $summaryLines = [
            '*NOTULEN RAPAT*',
            'Judul: ' . $note->title,
            'Hari/Tgl: ' . ($note->meeting_date?->translatedFormat('l, d F Y') ?? '-'),
            'Waktu: ' . ($note->start_time ?: '-') . ($note->end_time ? ' s.d ' . $note->end_time : ''),
            'Tempat: ' . ($note->location ?: '-'),
            'Pimpinan: ' . ($note->chairperson ?: '-'),
            'Notulis: ' . ($note->notulis_name ?: '-'),
            '',
            '*Pembahasan:*',
            $note->discussion,
        ];
        if (!empty($note->decisions)) {
            $summaryLines[] = '';
            $summaryLines[] = '*Keputusan / Kesimpulan:*';
            $summaryLines[] = $note->decisions;
        }
        if (!empty($note->follow_ups)) {
            $summaryLines[] = '';
            $summaryLines[] = '*Tindak Lanjut:*';
            foreach ($note->follow_ups as $idx => $fu) {
                $summaryLines[] = ($idx + 1) . '. ' . ($fu['task'] ?? '-') . ' (PIC: ' . ($fu['pic'] ?: '-') . ', Tenggat: ' . ($fu['deadline'] ?: '-') . ')';
            }
        }
        $summaryText = implode("\n", $summaryLines);
    @endphp

    <script>
        function copyNotulenSummary() {
            const text = @json($summaryText);
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('copyNotulenBtn');
                const original = btn.innerText;
                btn.innerText = '✅ Tersalin ke Clipboard!';
                setTimeout(() => { btn.innerText = original; }, 2000);
            });
        }
    </script>
</x-app-layout>
