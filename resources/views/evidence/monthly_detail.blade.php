<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex items-center gap-3.5">
                @if($targetUser->profile_photo_url)
                    <img src="{{ $targetUser->profile_photo_url }}" alt="{{ $targetUser->name }}" style="width: 52px; height: 52px; border-radius: 14px; object-fit: cover; border: 2px solid #cbd5e1; flex-shrink: 0;">
                @else
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: #0f1e38; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 18px; flex-shrink: 0;">{{ $targetUser->initials }}</div>
                @endif
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">RINCIAN BUKTI FISIK BULANAN</span>
                    <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">{{ $targetUser->name }}</h2>
                    <p class="text-xs text-gray-500 font-medium">
                        NIP: {{ $targetUser->nip ?: '-' }} &bull; {{ $targetUser->position ?: 'Pegawai' }} &bull; Periode <strong>{{ $monthLabel }}</strong>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('evidence.monthly', ['month' => $month]) }}" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50">
                    &larr; Kembali ke Rekap
                </a>
                <a href="{{ route('performance.daily', ['user_id' => $targetUser->id, 'month' => $month]) }}" class="px-4 py-2 bg-sipega-orange text-white rounded-xl text-xs font-black hover:bg-orange-600">
                    📈 Grafik Performa
                </a>
                @if($targetUser->drive_folder_link)
                    <a href="{{ $targetUser->drive_folder_link }}" target="_blank" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-xs font-black hover:bg-blue-700">
                        📁 Folder Drive Pegawai
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Filter Bulan Detail -->
            <form method="GET" action="{{ route('evidence.monthly.detail', $targetUser->id) }}" class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Pilih Bulan</label>
                    <input type="month" name="month" value="{{ $month }}" class="rounded-xl border-gray-300 text-xs font-bold">
                </div>
                <button type="submit" class="px-5 py-2.5 bg-sipega-navy text-white rounded-xl text-xs font-black">Tampilkan</button>
            </form>

            <!-- Ringkasan Statistik Pegawai -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-sipega-navy text-white p-5 rounded-2xl shadow-md">
                    <p class="text-[10px] font-black uppercase text-sipega-orange">Kelengkapan Bukti</p>
                    <p class="text-3xl font-black mt-1">{{ number_format($summary['completeness_pct'], 0) }}%</p>
                    <p class="text-[10px] text-blue-200 font-bold uppercase mt-1">{{ strtoupper($summary['completeness_status']) }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Realisasi Harian</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['realized_days'] }} <span class="text-xs text-gray-400">/ {{ $summary['agenda_days'] }} hr</span></p>
                    <p class="text-[10px] text-emerald-600 font-bold mt-1">{{ $summary['items_completed'] }}/{{ $summary['items_total'] }} item selesai</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Bukti SKP &amp; Lampiran</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['total_skp_evidence'] }} <span class="text-xs text-gray-400">berkas</span></p>
                    <p class="text-[10px] text-gray-500 font-bold mt-1">Foto {{ $summary['image_proof_count'] }} &bull; PDF {{ $summary['pdf_proof_count'] }} &bull; Lampiran {{ $summary['attachment_count'] }}</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Dinas Luar &amp; Perjadin</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['st_reported_count'] }} <span class="text-xs text-gray-400">/ {{ $summary['st_count'] }} ST</span></p>
                    <p class="text-[10px] text-gray-500 font-bold mt-1">{{ $summary['travel_reports_count'] }} laporan &bull; {{ $summary['travel_photos_count'] }} foto</p>
                </div>
                <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase text-gray-400">Bukti Presensi / Cuti</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['attendance_proof_count'] + $summary['leave_attachment_count'] }} <span class="text-xs text-gray-400">berkas</span></p>
                    <p class="text-[10px] text-gray-500 font-bold mt-1">Absen {{ $summary['attendance_proof_count'] }} &bull; Cuti {{ $summary['leave_attachment_count'] }}</p>
                </div>
            </div>

            <!-- 1. DAFTAR BUKTI FISIK AGENDA & SKP HARIAN -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-slate-50/70 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-base text-sipega-navy uppercase">1. Bukti Fisik Agenda Harian &amp; SKP ({{ $agendas->count() }} Hari)</h3>
                        <p class="text-xs text-gray-500">Menampilkan uraian kegiatan, foto bukti fisik, PDF e-Kinerja, link Google Drive, dan dokumen lampiran per hari.</p>
                    </div>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($agendas as $agenda)
                        <div class="p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-3 py-1 rounded-xl bg-sipega-navy text-white text-xs font-black">
                                        {{ \Carbon\Carbon::parse($agenda->date)->translatedFormat('l, d F Y') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $agenda->realization_submitted_at ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $agenda->realization_submitted_at ? 'Realisasi Terkirim' : 'Baru Rencana' }}
                                    </span>
                                    @if($agenda->leader_rating !== null)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">
                                            Nilai Pimpinan: {{ $agenda->leader_rating }}
                                        </span>
                                    @endif
                                </div>
                                @if($agenda->proof_file_path)
                                    <a href="{{ asset('storage/' . $agenda->proof_file_path) }}" target="_blank" class="text-xs font-black text-blue-600 hover:underline">
                                        📎 Lihat Bukti Umum Agenda &rarr;
                                    </a>
                                @endif
                            </div>

                            @if($agenda->items->isNotEmpty())
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach($agenda->items as $item)
                                        @php
                                            $pPath = (string) ($item->proof_file_path ?? '');
                                            $isImg = $pPath !== '' && preg_match('/\.(jpg|jpeg|png|webp)$/i', $pPath);
                                            $isPdf = $pPath !== '' && str_ends_with(strtolower($pPath), '.pdf');
                                        @endphp
                                        <div class="p-4 rounded-2xl border border-gray-100 bg-slate-50/60 space-y-2.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <p class="font-extrabold text-sm text-sipega-navy">{{ $item->plan_description }}</p>
                                                    @if($item->rhk_text)
                                                        <p class="text-[11px] text-blue-700 font-bold mt-0.5">RHK: {{ $item->rhk_text }}</p>
                                                    @endif
                                                </div>
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $item->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                    {{ $item->status }}
                                                </span>
                                            </div>
                                            @if($item->realization_notes || $item->proof_text)
                                                <p class="text-xs text-gray-600">{{ $item->realization_notes ?: $item->proof_text }}</p>
                                            @endif

                                            @if($isImg)
                                                <a href="{{ asset('storage/' . $pPath) }}" target="_blank" class="block overflow-hidden rounded-xl border border-gray-200 bg-white">
                                                    <img src="{{ asset('storage/' . $pPath) }}" alt="Bukti Foto" style="width:100%;max-height:180px;object-fit:cover;">
                                                </a>
                                            @endif

                                            <div class="flex flex-wrap gap-2 pt-1">
                                                @if($isPdf)
                                                    <a href="{{ route('agenda.item.view_pdf', $item->id) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-black hover:bg-emerald-700">
                                                        📄 Buka PDF e-Kinerja
                                                    </a>
                                                @endif
                                                @if($item->drive_link && !str_contains($item->drive_link, '/view-pdf'))
                                                    <a href="{{ $item->drive_link }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-blue-600 text-white text-[10px] font-black hover:bg-blue-700">
                                                        ☁️ Buka Drive
                                                    </a>
                                                @endif
                                                @foreach($item->attachments as $att)
                                                    @if($att->isLink() && $att->safe_external_url)
                                                        <a href="{{ $att->safe_external_url }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-800 text-[10px] font-black hover:bg-indigo-200">
                                                            🔗 {{ $att->original_name }} (Tautan) ↗
                                                        </a>
                                                    @else
                                                        <a href="{{ $att->extension === 'pdf' ? route('agenda.attachments.preview', $att->id) : route('agenda.attachments.download', $att->id) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-violet-100 text-violet-800 text-[10px] font-black hover:bg-violet-200">
                                                            📎 {{ $att->original_name }} ({{ $att->human_size }})
                                                        </a>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-gray-500 italic">{{ $agenda->activity_plan }} — {{ $agenda->activity_realization ?: 'Belum ada detail item.' }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-xs text-gray-400">Belum ada data agenda harian pada bulan {{ $monthLabel }}.</div>
                    @endforelse
                </div>
            </div>

            <!-- 2. BUKTI DINAS LUAR & LAPORAN PERJALANAN DINAS -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-slate-50/70">
                    <h3 class="font-extrabold text-base text-sipega-navy uppercase">2. Bukti Dinas Luar (ST Approved &amp; Laporan Perjalanan Dinas)</h3>
                    <p class="text-xs text-gray-500">Daftar Surat Tugas di bulan {{ $monthLabel }} beserta laporan perjadin dan foto dokumentasinya.</p>
                </div>
                <div class="p-6 space-y-4">
                    @if($formalSTs->isNotEmpty())
                        <div class="space-y-2">
                            <p class="text-[10px] font-black uppercase text-gray-400">Surat Tugas Bulan Ini ({{ $formalSTs->count() }})</p>
                            @foreach($formalSTs as $st)
                                @php
                                    $participant = $st->users->firstWhere('id', $targetUser->id);
                                    $pivot = $participant?->pivot;
                                    $hasTr = $travelReports->contains(fn ($tr) => (int) $tr->letter_id === (int) $st->id || (!empty($st->number) && trim((string) $tr->st_number) === trim((string) $st->number)));
                                    $hasPivot = (!empty($pivot?->report_text) && !empty($pivot?->report_photo_1)) || in_array(strtolower((string) ($pivot?->report_status ?? '')), ['submitted', 'approved'], true);
                                @endphp
                                <div class="p-4 rounded-2xl border border-gray-100 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="font-extrabold text-sm text-sipega-navy">{{ $st->title }}</div>
                                        <div class="text-xs text-gray-500">No. ST: {{ $st->number ?: '-' }} &bull; {{ $st->getFormattedParticipantDates($pivot) }} &bull; {{ $st->location }}</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black {{ ($hasTr || $hasPivot) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ ($hasTr || $hasPivot) ? '✅ Sudah Dilaporkan' : '⚠️ Belum Ada Laporan' }}
                                        </span>
                                        <a href="{{ route('letters.show', $st->id) }}" class="px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[10px] font-black text-sipega-navy hover:bg-gray-100">Lihat ST</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($travelReports->isNotEmpty())
                        <div class="space-y-3 pt-2">
                            <p class="text-[10px] font-black uppercase text-gray-400">Laporan Perjalanan Dinas ({{ $travelReports->count() }})</p>
                            @foreach($travelReports as $tr)
                                <div class="p-4 rounded-2xl border border-gray-100 bg-white shadow-sm space-y-3">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div>
                                            <h4 class="font-extrabold text-sm text-sipega-navy">{{ $tr->activity_name }}</h4>
                                            <p class="text-xs text-gray-500">No. ST: {{ $tr->st_number }} &bull; {{ $tr->formatted_date_range }} &bull; {{ $tr->location }}</p>
                                        </div>
                                        <div class="flex gap-2">
                                            <a href="{{ route('travel-reports.show', $tr->id) }}" class="px-3 py-1.5 rounded-xl bg-sipega-navy text-white text-[10px] font-black">Detail</a>
                                            <a href="{{ route('travel-reports.pdf', $tr->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-red-600 text-white text-[10px] font-black">PDF</a>
                                        </div>
                                    </div>
                                    @if(!empty($tr->photos) && is_array($tr->photos))
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                            @foreach($tr->photos as $ph)
                                                @if(!empty($ph['path']))
                                                    <a href="{{ asset('storage/' . $ph['path']) }}" target="_blank" class="block rounded-xl overflow-hidden border border-gray-200">
                                                        <img src="{{ asset('storage/' . $ph['path']) }}" alt="Foto Perjadin" style="width:100%;height:110px;object-fit:cover;">
                                                        @if(!empty($ph['caption']))
                                                            <p class="p-1.5 text-[10px] text-gray-600 truncate">{{ $ph['caption'] }}</p>
                                                        @endif
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($formalSTs->isEmpty() && $travelReports->isEmpty())
                        <p class="text-xs text-gray-400 text-center py-4">Tidak ada Surat Tugas maupun Laporan Perjalanan Dinas pada bulan {{ $monthLabel }}.</p>
                    @endif
                </div>
            </div>

            <!-- 3. BUKTI PENDUKUNG PRESENSI & CUTI -->
            @if($attendanceProofs->isNotEmpty() || $leaveAttachments->isNotEmpty())
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-slate-50/70">
                    <h3 class="font-extrabold text-base text-sipega-navy uppercase">3. Bukti Pendukung Presensi &amp; Cuti</h3>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($attendanceProofs as $attLog)
                        <div class="p-4 rounded-2xl border border-gray-100 bg-slate-50 flex items-center justify-between">
                            <div>
                                <div class="font-extrabold text-xs text-sipega-navy">Klaim Presensi: {{ \Carbon\Carbon::parse($attLog->date)->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] text-gray-500">Status: {{ $attLog->status ?: 'Hadir' }} ({{ $attLog->approval_status }})</div>
                            </div>
                            <a href="{{ asset('storage/' . $attLog->proof_file_path) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-[10px] font-black">Lihat Berkas</a>
                        </div>
                    @endforeach
                    @foreach($leaveAttachments as $lv)
                        <div class="p-4 rounded-2xl border border-gray-100 bg-slate-50 flex items-center justify-between">
                            <div>
                                <div class="font-extrabold text-xs text-sipega-navy">{{ $lv->leave_type_label }} ({{ $lv->status }})</div>
                                <div class="text-[11px] text-gray-500">{{ \Carbon\Carbon::parse($lv->start_date)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($lv->end_date)->format('d/m/Y') }}</div>
                            </div>
                            <a href="{{ asset('storage/' . $lv->attachment_path) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-amber-600 text-white text-[10px] font-black">Lihat Lampiran</a>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </div>
</x-app-layout>
