<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-700 text-white">06. TUNJANGAN KINERJA (TUKIN) &bull; DASHBOARD TUKIN</span>
                <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Dashboard Tunjangan Kinerja 💰</h2>
                <p class="text-xs text-gray-500 font-medium">Ringkasan capaian, status persetujuan final, dan pintasan cepat modul Tukin.</p>
            </div>
            <form method="GET" action="{{ route('tukin.dashboard') }}" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-xs font-black">
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $periodLabel = \Carbon\Carbon::parse($period . '-01')->translatedFormat('F Y');
            @endphp

            <!-- Status Approval Banner -->
            <div class="p-5 rounded-[2rem] border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 {{ $isApproved ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                <div>
                    <h4 class="text-sm font-black {{ $isApproved ? 'text-emerald-900' : 'text-amber-900' }}">
                        {{ $isApproved ? "✓ Periode {$periodLabel} Telah Disetujui (Approved Final)" : "⏳ Periode {$periodLabel} Masih Draft / Belum Approve Final" }}
                    </h4>
                    <p class="text-xs {{ $isApproved ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                        {{ $isApproved ? 'Disetujui oleh ' . ($approvalInfo['approved_by'] ?? 'Admin/Kepegawaian') . '. Slip resmi PDF dapat diunduh.' : 'Slip resmi PDF baru dapat dicetak oleh pegawai setelah disetujui Admin/Kepegawaian.' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $canManage ? route('tukin.index', ['period' => $period]) : route('tukin.pegawai', ['month' => $period]) }}" class="px-4 py-2 bg-sipega-navy text-white rounded-xl text-xs font-black">
                        Perhitungan Tukin &rarr;
                    </a>
                    <a href="{{ route('tukin.laporan', ['period' => $period]) }}" class="px-4 py-2 bg-white border border-gray-200 text-sipega-navy rounded-xl text-xs font-black">
                        Laporan Tukin
                    </a>
                </div>
            </div>

            @if($canManage)
                <!-- Executive Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Total Pegawai</p>
                        <p class="text-2xl font-black text-sipega-navy mt-1">{{ $summary['total_pegawai'] }}</p>
                        <p class="text-[11px] text-gray-500 mt-1">{{ $summary['pegawai_terpotong'] }} terkena potongan</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Plafon Bruto</p>
                        <p class="text-xl font-black text-sipega-navy mt-1">Rp {{ number_format($summary['total_base'], 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Total Potongan</p>
                        <p class="text-xl font-black text-rose-600 mt-1">-Rp {{ number_format($summary['total_deduction'], 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                        <p class="text-[10px] font-black uppercase text-gray-400">Estimasi PPh 21</p>
                        <p class="text-xl font-black text-amber-600 mt-1">Rp {{ number_format($summary['total_tax'], 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-sipega-navy text-white p-5 rounded-2xl shadow-md">
                        <p class="text-[10px] font-black uppercase text-sipega-orange">Total Netto</p>
                        <p class="text-xl font-black mt-1">Rp {{ number_format($summary['total_netto'], 0, ',', '.') }}</p>
                    </div>
                </div>

                @if($gradeGroups->isNotEmpty())
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100">
                    <h3 class="text-sm font-black text-sipega-navy uppercase mb-4">Distribusi per Kelas Jabatan ({{ $periodLabel }})</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
                        @foreach($gradeGroups as $grade => $data)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-gray-100">
                                <span class="text-[10px] font-black text-gray-400 uppercase">Grade {{ $grade ?: '-' }}</span>
                                <p class="text-sm font-black text-sipega-navy mt-0.5">{{ $data['count'] }} Pegawai</p>
                                <p class="text-[11px] font-bold text-emerald-700 mt-0.5">Rp {{ number_format($data['netto'], 0, ',', '.') }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            @endif

            <!-- Personal Tukin Card -->
            @php
                $nettoMe = $myCalc ? $myCalc->netto_amount : ($myTukin['final_tukin'] ?? 0);
                $baseMe = $myCalc ? $myCalc->base_amount : ($myTukin['base_tukin'] ?? 0);
                $dedMe = $myCalc ? $myCalc->total_deduction : ($myTukin['total_penalty_amount'] ?? 0);
            @endphp
            <div class="bg-white p-6 sm:p-8 rounded-[2rem] shadow-sm border border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <span class="text-[10px] font-black uppercase text-emerald-700 tracking-wider">Tukin Pribadi Anda &bull; {{ $periodLabel }}</span>
                    <h3 class="text-3xl font-black text-sipega-navy mt-1">Rp {{ number_format($nettoMe, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-500 mt-1">Plafon: Rp {{ number_format($baseMe, 0, ',', '.') }} &bull; Total Potongan: -Rp {{ number_format($dedMe, 0, ',', '.') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('tukin.pegawai', ['month' => $period]) }}" class="px-4 py-2.5 bg-emerald-600 text-white rounded-xl text-xs font-black">Rincian Tukin Saya</a>
                    <a href="{{ route('tukin.komponen', ['period' => $period]) }}" class="px-4 py-2.5 bg-slate-100 text-sipega-navy rounded-xl text-xs font-black">Komponen Potongan</a>
                    <a href="{{ route('tukin.riwayat') }}" class="px-4 py-2.5 bg-slate-100 text-sipega-navy rounded-xl text-xs font-black">Riwayat Tukin</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
