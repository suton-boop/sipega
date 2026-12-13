<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-700 text-white">02. ARSIP &bull; ARSIP KEPEGAWAIAN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Arsip Kepegawaian 🪪</h2>
                <p class="text-xs text-gray-500 font-medium">SK Kepegawaian, arsip administrasi cuti ASN, arsip periode Tukin, dan ringkasan kepegawaian.</p>
            </div>
            <form method="GET" action="{{ route('arsip.kepegawaian') }}" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / NIP / nomor..." class="rounded-xl border-gray-300 text-xs font-bold">
                <button type="submit" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black">Cari</button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- 1. SK Kepegawaian -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">📜 Arsip Surat Keputusan (SK)</h3>
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @forelse($skLetters as $sk)
                            <div class="p-3.5 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-sipega-navy truncate">{{ $sk->title }}</p>
                                    <p class="text-[10px] text-gray-400">No: {{ $sk->sk_number ?: ($sk->number ?: '-') }} &bull; {{ optional($sk->date_start)->translatedFormat('d M Y') }}</p>
                                </div>
                                <a href="{{ route('letters.pdf_sk', $sk->id) }}" class="px-3 py-1.5 bg-sipega-navy text-white rounded-lg text-[10px] font-black shrink-0">PDF</a>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada arsip SK.</p>
                        @endforelse
                    </div>
                </div>

                <!-- 2. Arsip Cuti ASN -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                    <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">🏖️ Arsip Administrasi Cuti ASN</h3>
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @forelse($leaveArchives as $lv)
                            <div class="p-3.5 rounded-xl bg-slate-50 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-sipega-navy truncate">{{ $lv->employee_name }} &bull; {{ $lv->leave_type_label ?? $lv->leave_type }}</p>
                                    <p class="text-[10px] text-gray-400">{{ optional($lv->start_date)->translatedFormat('d M Y') }} - {{ optional($lv->end_date)->translatedFormat('d M Y') }} &bull; {{ strtoupper((string) $lv->status) }}</p>
                                </div>
                                <a href="{{ route('leaves.pdf', $lv->id) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-[10px] font-black shrink-0">PDF</a>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Belum ada arsip pengajuan cuti.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- 3. Arsip Periode Tukin -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">💰 Arsip Periode Tunjangan Kinerja (Tukin)</h3>
                    <a href="{{ route('tukin.riwayat') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Riwayat Lengkap &rarr;</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @forelse($tukinPeriods as $tp)
                        <div class="p-4 rounded-2xl border {{ $tp['approved'] ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-gray-200' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-sipega-navy">{{ $tp['label'] }}</span>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-full {{ $tp['approved'] ? 'bg-emerald-600 text-white' : 'bg-amber-200 text-amber-900' }}">
                                    {{ $tp['approved'] ? 'FINAL' : 'DRAFT' }}
                                </span>
                            </div>
                            <div class="mt-3 flex items-center gap-2">
                                @if($tp['approved'] || $isPrivileged)
                                    <a href="{{ route('tukin.download_slip', ['period' => $tp['period']]) }}" class="text-[11px] font-black text-emerald-700 hover:underline">Unduh Slip</a>
                                @endif
                                @if($isPrivileged)
                                    <span class="text-gray-300">|</span>
                                    <a href="{{ route('tukin.rekapitulasi', ['period' => $tp['period']]) }}" class="text-[11px] font-bold text-sipega-navy hover:underline">Rekap</a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 italic col-span-full">Belum ada arsip periode Tukin.</p>
                    @endforelse
                </div>
            </div>

            <!-- 4. Ringkasan Data Kepegawaian -->
            <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-sipega-navy uppercase">👥 Data Pokok Kepegawaian</h3>
                    @if($isPrivileged)
                        <a href="{{ route('users.index') }}" class="text-xs font-bold text-sipega-orange hover:underline">Kelola Master Pegawai &rarr;</a>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left">Nama & NIP</th>
                                <th class="px-5 py-3 text-left">Jabatan</th>
                                <th class="px-5 py-3 text-left">Pangkat / Golongan</th>
                                <th class="px-5 py-3 text-left">Kelas Jabatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($employees as $emp)
                                <tr>
                                    <td class="px-5 py-3">
                                        <div class="font-black text-sipega-navy">{{ $emp->name }}</div>
                                        <div class="text-[11px] text-gray-400">NIP: {{ $emp->nip ?: '-' }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-gray-700 font-semibold">{{ $emp->position ?: '-' }}</td>
                                    <td class="px-5 py-3 text-gray-700">{{ $emp->golongan ?: '-' }}</td>
                                    <td class="px-5 py-3 font-black text-emerald-700">Grade {{ $emp->jobClass?->class_name ?: ($emp->grade ?: '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
