<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">02. ARSIP &bull; ARSIP PRIBADI</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Arsip Pribadi Pegawai 🗂️</h2>
                <p class="text-xs text-gray-500 font-medium">Kumpulan dokumen pribadi milik <strong>{{ $user->name }}</strong> (Slip Tukin, Laporan SKP, Surat Tugas, Perjadin, dan Cuti).</p>
            </div>
            <a href="{{ route('arsip.pencarian') }}" class="px-4 py-2 bg-sipega-orange text-white rounded-xl text-xs font-black hover:bg-orange-600 transition">
                🔍 Pencarian Arsip &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $isSlipActive = (\App\Models\Setting::get('show_slip_tukin', '1') == '1') && (\App\Models\Setting::get('is_tukin_active', '1') == '1');
                $isApproved = \App\Models\TukinCalculation::isPeriodApproved($currentPeriod);
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- 1. Slip Tukin -->
                @if($isSlipActive)
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl">💰</div>
                            <div>
                                <h3 class="text-sm font-black text-sipega-navy uppercase">Arsip Slip Tukin</h3>
                                <p class="text-[11px] text-gray-400 font-bold">Periode {{ $currentMonth }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 leading-relaxed mb-4">Unduh slip tunjangan kinerja resmi Anda atau lihat riwayat slip bulan sebelumnya.</p>
                    </div>
                    <div class="space-y-2">
                        @if($isApproved || auth()->user()->canManageTukin())
                            <a href="{{ route('tukin.download_slip', ['period' => $currentPeriod]) }}" class="block w-full text-center py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl transition">
                                Unduh Slip {{ $currentMonth }} (PDF)
                            </a>
                        @else
                            <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-[11px] font-bold text-amber-800 text-center">
                                Slip bulan berjalan menunggu Approve Final.
                            </div>
                        @endif
                        <a href="{{ route('tukin.riwayat') }}" class="block w-full text-center py-2 px-4 bg-slate-100 hover:bg-slate-200 text-sipega-navy text-xs font-bold rounded-xl transition">
                            Lihat Semua Riwayat Slip &rarr;
                        </a>
                    </div>
                </div>
                @endif

                <!-- 2. Laporan Harian SKP -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-orange-100 text-sipega-orange flex items-center justify-center text-xl">📝</div>
                            <div>
                                <h3 class="text-sm font-black text-sipega-navy uppercase">Laporan Harian & SKP</h3>
                                <p class="text-[11px] text-gray-400 font-bold">{{ $agendas->count() }} arsip terbaru</p>
                            </div>
                        </div>
                        <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                            @forelse($agendas->take(6) as $ag)
                                <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-sipega-navy">{{ \Carbon\Carbon::parse($ag->date)->translatedFormat('d M Y') }}</span>
                                    <a href="{{ route('evidence.download', ['date' => $ag->date]) }}" class="text-[10px] font-black text-sipega-orange hover:underline">Cetak PDF</a>
                                </div>
                            @empty
                                <p class="text-xs text-gray-400 italic">Belum ada laporan harian terealisasi.</p>
                            @endforelse
                        </div>
                    </div>
                    <a href="{{ route('evidence.index') }}" class="mt-4 block w-full text-center py-2 px-4 bg-slate-100 hover:bg-slate-200 text-sipega-navy text-xs font-bold rounded-xl transition">
                        Buka Bukti Fisik SKP &rarr;
                    </a>
                </div>

                <!-- 3. Surat Tugas & Surat Formal Pribadi -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl">✉️</div>
                            <div>
                                <h3 class="text-sm font-black text-sipega-navy uppercase">Surat Tugas Pribadi</h3>
                                <p class="text-[11px] text-gray-400 font-bold">{{ $formalLetters->count() + $assignments->count() }} dokumen</p>
                            </div>
                        </div>
                        <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                            @foreach($formalLetters->take(4) as $fl)
                                <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-sipega-navy truncate">{{ $fl->title ?: $fl->number }}</p>
                                        <p class="text-[10px] text-gray-400">{{ optional($fl->date_start)->translatedFormat('d M Y') }}</p>
                                    </div>
                                    <a href="{{ $fl->type === 'SK' ? route('letters.pdf_sk', $fl->id) : route('letters.pdf_st', $fl->id) }}" class="text-[10px] font-black text-blue-600 shrink-0 hover:underline">PDF</a>
                                </div>
                            @endforeach
                            @foreach($assignments->take(4) as $st)
                                <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-sipega-navy truncate">{{ $st->title }}</p>
                                        <p class="text-[10px] text-gray-400">{{ \Carbon\Carbon::parse($st->date)->translatedFormat('d M Y') }}</p>
                                    </div>
                                    <a href="{{ route('assign.pdf', $st->id) }}" class="text-[10px] font-black text-blue-600 shrink-0 hover:underline">PDF</a>
                                </div>
                            @endforeach
                            @if($formalLetters->isEmpty() && $assignments->isEmpty())
                                <p class="text-xs text-gray-400 italic">Belum ada surat tugas pribadi.</p>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('arsip.surat') }}" class="mt-4 block w-full text-center py-2 px-4 bg-slate-100 hover:bg-slate-200 text-sipega-navy text-xs font-bold rounded-xl transition">
                        Lihat Arsip Surat &rarr;
                    </a>
                </div>
            </div>

            <!-- Baris 2: Perjalanan Dinas & Cuti Pribadi -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">🧳 Arsip Laporan Perjalanan Dinas Pribadi</h3>
                        <a href="{{ route('travel-reports.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Kelola &rarr;</a>
                    </div>
                    <div class="space-y-2">
                        @forelse($travelReports->take(5) as $tr)
                            <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-sipega-navy truncate">{{ $tr->activity_name }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $tr->location }} &bull; {{ $tr->formatted_date_range }}</p>
                                </div>
                                <a href="{{ route('travel-reports.pdf', $tr->id) }}" class="text-[10px] font-black text-sipega-orange shrink-0 hover:underline">PDF</a>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada laporan perjalanan dinas.</p>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">🏖️ Arsip Pengajuan Cuti Pribadi</h3>
                        <a href="{{ route('leaves.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Kelola &rarr;</a>
                    </div>
                    <div class="space-y-2">
                        @forelse($leaves->take(5) as $lv)
                            <div class="p-3 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-sipega-navy truncate">{{ $lv->leave_type_label ?? $lv->leave_type }}</p>
                                    <p class="text-[10px] text-gray-400">{{ optional($lv->start_date)->translatedFormat('d M Y') }} - {{ optional($lv->end_date)->translatedFormat('d M Y') }} &bull; {{ strtoupper((string) $lv->status) }}</p>
                                </div>
                                <a href="{{ route('leaves.pdf', $lv->id) }}" class="text-[10px] font-black text-emerald-700 shrink-0 hover:underline">PDF</a>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada arsip cuti.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
