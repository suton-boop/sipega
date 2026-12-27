<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Surat Tugas - SIPEGA BPMP Kaltim</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/favicon-sipega.png') }}?v=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 sm:p-6 font-sans text-slate-800">
    <div class="max-w-2xl w-full bg-white rounded-[2rem] shadow-2xl border border-slate-200 overflow-hidden">
        @if($isValid && $letter)
            <div class="bg-gradient-to-r from-emerald-600 to-teal-700 px-6 py-6 text-white flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">✅</div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-emerald-100 block">BPMP Provinsi Kalimantan Timur</span>
                    <h1 class="text-lg sm:text-xl font-black tracking-tight">SURAT TUGAS TERVERIFIKASI &amp; VALID</h1>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-5 text-xs sm:text-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 block">Nomor Surat Tugas</span>
                        <span class="font-mono font-black text-sipega-navy text-sm">{{ $letter->number ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 block">Tanggal Pelaksanaan</span>
                        <span class="font-bold text-slate-800">{{ $letter->formatted_execution_dates }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 block">Nama Kegiatan</span>
                        <span class="font-black text-slate-900">{{ $letter->title }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 block">Tempat Pelaksanaan</span>
                        <span class="font-semibold text-slate-700">{{ $letter->location ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-slate-400 block">Pejabat Penandatangan</span>
                        <span class="font-semibold text-slate-700">{{ $letter->signatory_name ?? 'Dr. Jarwoko, M. Pd' }}</span>
                    </div>
                </div>

                <div>
                    @php $allPeople = $letter->combined_participants; @endphp
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-500 mb-2">Personil Ditugaskan ({{ $allPeople->count() }} Orang)</h2>
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden">
                        @foreach($allPeople as $idx => $p)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-3 bg-white">
                                <div>
                                    <div class="font-bold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                        <span>{{ $idx + 1 }}. {{ $p->name }}</span>
                                        @if($p->is_external)
                                            <span class="px-1.5 py-0.5 bg-indigo-50 text-indigo-700 border border-indigo-200 rounded text-[9px] font-black uppercase">Eksternal</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        @if($p->is_external)
                                            {{ $p->institution ?: 'Mitra Eksternal' }}{{ (!empty($p->nip) && $p->nip !== '-') ? ' • NIP. ' . $p->nip : '' }}
                                        @else
                                            NIP. {{ $p->nip ?? '-' }}
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right text-[11px] font-semibold text-slate-600">
                                    {{ $p->formatted_dates }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs text-emerald-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <strong>Status Pengesahan:</strong> Disetujui Resmi oleh
                        <span>{{ $letter->approver?->name ?? 'Kasubag / Pimpinan' }}</span>
                    </div>
                    <div class="font-mono text-[11px] text-emerald-700">
                        {{ $letter->approved_at ? $letter->approved_at->translatedFormat('d F Y H:i') . ' WITA' : '' }}
                    </div>
                </div>
            </div>
        @else
            <div class="bg-gradient-to-r from-rose-600 to-red-700 px-6 py-6 text-white flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">⚠️</div>
                <div>
                    <span class="text-[10px] font-black uppercase tracking-widest text-rose-100 block">Verifikasi Dokumen SIPEGA</span>
                    <h1 class="text-lg sm:text-xl font-black tracking-tight">DOKUMEN TIDAK VALID / BELUM DISETUJUI</h1>
                </div>
            </div>
            <div class="p-6 sm:p-8 text-sm text-slate-600 space-y-3">
                <p>Surat Tugas dengan kode verifikasi ini tidak ditemukan, masih berstatus <b>Draft</b>, atau persetujuannya telah dibatalkan oleh pejabat berwenang.</p>
                <p class="text-xs text-slate-400">Silakan hubungi subbagian Tata Usaha / Kepegawaian BPMP Provinsi Kalimantan Timur untuk konfirmasi lebih lanjut.</p>
            </div>
        @endif
    </div>
</body>
</html>
