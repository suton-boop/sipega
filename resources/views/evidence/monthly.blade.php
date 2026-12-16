<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-sipega-navy text-white">PIMPINAN &amp; KEPEGAWAIAN &bull; AUDIT DOKUMEN</span>
                <h2 class="font-extrabold text-2xl sm:text-3xl text-sipega-navy leading-tight tracking-tight mt-1">
                    Monitoring Bukti Fisik Pegawai Bulanan 📂
                </h2>
                <p class="text-xs text-gray-500 font-medium mt-0.5">
                    Pantau kelengkapan bukti fisik SKP harian, lampiran dokumen, foto kegiatan, dan laporan perjalanan dinas seluruh pegawai periode <strong>{{ $monthLabel }}</strong>.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('performance.recap') }}" class="px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-xs font-black text-sipega-navy hover:bg-gray-50">
                    📊 Raport Capaian
                </a>
                <a href="{{ route('evidence.monthly.pdf', request()->query()) }}" target="_blank" class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-black shadow transition flex items-center gap-1.5">
                    <span>🖨️</span> Cetak Rekap PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- 5 KARTU RINGKASAN BULANAN -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-sipega-navy text-white p-5 rounded-3xl shadow-md">
                    <p class="text-[10px] font-black uppercase tracking-wider text-sipega-orange">Pegawai Aktif</p>
                    <p class="text-3xl font-black mt-1">{{ $stats['total_employees'] }}</p>
                    <p class="text-[10px] text-blue-200 mt-1 font-bold">Periode {{ $monthLabel }}</p>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-emerald-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Bukti Lengkap</p>
                    <p class="text-3xl font-black text-emerald-700 mt-1">{{ $stats['complete_count'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-1 font-bold">&ge; 80% &amp; ST Terlapor</p>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-amber-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-wider text-amber-600">Sebagian / Proses</p>
                    <p class="text-3xl font-black text-amber-600 mt-1">{{ $stats['partial_count'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-1 font-bold">Perlu dilengkapi</p>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-rose-100 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-wider text-rose-600">Belum Ada Bukti</p>
                    <p class="text-3xl font-black text-rose-600 mt-1">{{ $stats['empty_count'] }}</p>
                    <p class="text-[10px] text-gray-400 mt-1 font-bold">0 berkas tercatat</p>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-blue-100 shadow-sm col-span-2 lg:col-span-1">
                    <p class="text-[10px] font-black uppercase tracking-wider text-blue-600">Total Berkas Masuk</p>
                    <p class="text-2xl font-black text-sipega-navy mt-1">{{ $stats['total_skp_files'] }} <span class="text-xs text-gray-400">SKP</span></p>
                    <p class="text-[10px] text-gray-500 mt-1 font-bold">{{ $stats['total_travel_reports'] }} Lap. Perjadin &bull; Rata-rata {{ $stats['avg_completeness'] }}%</p>
                </div>
            </div>

            <!-- FILTER PENCARIAN -->
            <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                <form method="GET" action="{{ route('evidence.monthly') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1.5">Bulan</label>
                        <input type="month" name="month" value="{{ $month }}" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1.5">Gugus Mutu</label>
                        <select name="gugus_mutu" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                            <option value="">Semua Gugus Mutu</option>
                            @foreach($gugusMutuList as $gm)
                                <option value="{{ $gm }}" {{ $gugusMutu === $gm ? 'selected' : '' }}>{{ $gm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1.5">Status Kelengkapan</label>
                        <select name="completeness" class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                            <option value="">Semua Status</option>
                            <option value="lengkap" {{ $completeness === 'lengkap' ? 'selected' : '' }}>✅ Lengkap (&ge; 80%)</option>
                            <option value="sebagian" {{ $completeness === 'sebagian' ? 'selected' : '' }}>⏳ Sebagian / Belum Tuntas</option>
                            <option value="kosong" {{ $completeness === 'kosong' ? 'selected' : '' }}>⚠️ Belum Ada Bukti</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase tracking-wider text-gray-500 mb-1.5">Cari Pegawai</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Nama / NIP / Jabatan..." class="w-full text-xs font-bold rounded-2xl border-gray-200 focus:border-sipega-orange focus:ring-sipega-orange">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 bg-sipega-navy hover:bg-black text-white text-xs font-black rounded-2xl transition shadow">
                            Filter
                        </button>
                        <a href="{{ route('evidence.monthly', ['month' => $month]) }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-2xl transition">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- TABEL MONITORING BUKTI FISIK BULANAN -->
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="font-extrabold text-base text-sipega-navy uppercase tracking-tight">📋 Rekapitulasi Bukti Fisik Pegawai ({{ $monthLabel }})</h3>
                        <p class="text-xs text-gray-500">Mencakup realisasi agenda SKP, bukti foto, PDF e-Kinerja/Drive, lampiran dokumen, Laporan Perjadin (ST), serta bukti pendukung absensi/cuti.</p>
                    </div>
                    <span class="text-xs font-bold text-gray-500 bg-white px-3 py-1.5 rounded-xl border border-gray-200">
                        {{ $rows->total() }} Pegawai
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-gray-50 text-[10px] font-black uppercase text-gray-400 tracking-wider">
                            <tr>
                                <th class="px-5 py-4 text-left">Pegawai</th>
                                <th class="px-4 py-4 text-center">Agenda &amp; Realisasi</th>
                                <th class="px-4 py-4 text-center">Bukti SKP (Foto / PDF / Lampiran)</th>
                                <th class="px-4 py-4 text-center">Dinas Luar &amp; Perjadin</th>
                                <th class="px-4 py-4 text-center">Pendukung</th>
                                <th class="px-4 py-4 text-center">Kelengkapan</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($rows as $row)
                                @php
                                    $emp = $row['user'];
                                    $pct = (float) $row['completeness_pct'];
                                    $st = $row['completeness_status'];
                                    $badgeStyle = match($st) {
                                        'lengkap' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'sebagian' => 'bg-amber-100 text-amber-800 border-amber-200',
                                        default => 'bg-rose-100 text-rose-800 border-rose-200',
                                    };
                                    $badgeText = match($st) {
                                        'lengkap' => 'LENGKAP',
                                        'sebagian' => 'SEBAGIAN',
                                        default => 'BELUM ADA',
                                    };
                                    $barHex = match($st) {
                                        'lengkap' => '#10b981',
                                        'sebagian' => '#f59e0b',
                                        default => '#ef4444',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            @if($emp->profile_photo_url)
                                                <img src="{{ $emp->profile_photo_url }}" alt="{{ $emp->name }}" style="width:40px;height:40px;border-radius:12px;object-fit:cover;border:1px solid #e2e8f0;flex-shrink:0;" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                                <div style="display:none;width:40px;height:40px;border-radius:12px;background:#0f1e38;color:#fff;align-items:center;justify-content:center;font-weight:900;font-size:13px;flex-shrink:0;">{{ $emp->initials }}</div>
                                            @else
                                                <div style="width:40px;height:40px;border-radius:12px;background:#0f1e38;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:13px;flex-shrink:0;">{{ $emp->initials }}</div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="font-extrabold text-sipega-navy text-sm leading-tight">{{ $emp->name }}</div>
                                                <div class="text-[11px] text-gray-500">NIP: {{ $emp->nip ?: '-' }}</div>
                                                <div class="text-[10px] text-gray-400 mt-0.5">{{ $emp->position ?: 'Pegawai' }}@if($emp->gugus_mutu) &bull; {{ $emp->gugus_mutu }}@endif</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="font-black text-sipega-navy">{{ $row['realized_days'] }} <span class="text-gray-400 font-bold">/ {{ $row['agenda_days'] }} hr</span></div>
                                        <div class="text-[10px] text-gray-500 mt-0.5">{{ $row['items_completed'] }}/{{ $row['items_total'] }} item selesai</div>
                                        <div class="text-[10px] text-blue-600 font-bold">{{ $row['evaluated_days'] }} hr dinilai</div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex flex-wrap justify-center gap-1">
                                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-800 font-bold text-[10px]" title="Foto Kegiatan">🖼️ {{ $row['image_proof_count'] }}</span>
                                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 font-bold text-[10px]" title="PDF e-Kinerja">📄 {{ $row['pdf_proof_count'] }}</span>
                                            <span class="px-2 py-0.5 rounded-md bg-violet-50 text-violet-800 font-bold text-[10px]" title="Lampiran Dokumen">📎 {{ $row['attachment_count'] }}</span>
                                        </div>
                                        <div class="text-[10px] text-gray-500 mt-1">
                                            {{ $row['items_with_evidence'] }}/{{ $row['items_total'] }} item berbukti
                                            @if($row['drive_link_count'] > 0)
                                                &bull; <span class="text-sky-700 font-bold">Drive ({{ $row['drive_link_count'] }})</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        @if($row['st_count'] > 0 || $row['travel_reports_count'] > 0)
                                            <div class="font-black text-sipega-navy">
                                                {{ $row['st_reported_count'] }}/{{ $row['st_count'] }} ST Terlapor
                                            </div>
                                            <div class="text-[10px] text-gray-500 mt-0.5">
                                                {{ $row['travel_reports_count'] }} Lap. Perjadin &bull; 📷 {{ $row['travel_photos_count'] }} foto
                                            </div>
                                        @else
                                            <span class="text-[11px] text-gray-400">Tidak ada ST</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        @if($row['attendance_proof_count'] > 0 || $row['leave_attachment_count'] > 0)
                                            <div class="text-[10px] font-bold text-slate-700">
                                                @if($row['attendance_proof_count'] > 0)
                                                    <div>Absen: {{ $row['attendance_proof_count'] }}</div>
                                                @endif
                                                @if($row['leave_attachment_count'] > 0)
                                                    <div>Cuti: {{ $row['leave_attachment_count'] }}</div>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-[11px] text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $badgeStyle }}">
                                            {{ number_format($pct, 0) }}% &bull; {{ $badgeText }}
                                        </span>
                                        <div style="width: 96px; height: 6px; background: #e2e8f0; border-radius: 9999px; margin: 6px auto 0; overflow: hidden;">
                                            <div style="width: {{ min(100, max(4, $pct)) }}%; height: 100%; background: {{ $barHex }};"></div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <a href="{{ route('evidence.monthly.detail', ['userId' => $emp->id, 'month' => $month]) }}" class="inline-flex items-center gap-1 px-3.5 py-2 bg-sipega-navy hover:bg-sipega-orange text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition shadow-sm">
                                            🔍 Rincian Bukti
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                                        Tidak ada data pegawai sesuai filter pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($rows->hasPages())
                    <div class="p-5 border-t border-gray-100">
                        {{ $rows->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
