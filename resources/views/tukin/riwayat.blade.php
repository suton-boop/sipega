<x-app-layout>
    <x-slot name="header">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-indigo-700 text-white">06. TUNJANGAN KINERJA (TUKIN) &bull; RIWAYAT TUKIN</span>
            <h2 class="font-black text-2xl text-sipega-navy mt-1 tracking-tight">Riwayat Tunjangan Kinerja 🕒</h2>
            <p class="text-xs text-gray-500 font-medium">Histori periode perhitungan, status persetujuan final, dan pencairan Tukin.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if($canManage)
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">Riwayat Periode Perhitungan Satker</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Periode</th>
                                    <th class="px-5 py-3 text-center">Pegawai</th>
                                    <th class="px-5 py-3 text-right">Total Plafon</th>
                                    <th class="px-5 py-3 text-right">Total Potongan</th>
                                    <th class="px-5 py-3 text-right">Total Netto</th>
                                    <th class="px-5 py-3 text-center">Status Final</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($periods as $row)
                                    <tr>
                                        <td class="px-5 py-3 font-black text-sipega-navy">{{ \Carbon\Carbon::parse($row->period . '-01')->translatedFormat('F Y') }}</td>
                                        <td class="px-5 py-3 text-center font-bold">{{ $row->total_pegawai }}</td>
                                        <td class="px-5 py-3 text-right">Rp {{ number_format($row->total_base, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right text-rose-600 font-bold">-Rp {{ number_format($row->total_deduction, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right text-emerald-700 font-black">Rp {{ number_format($row->total_netto, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $row->is_approved ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $row->is_approved ? 'Approved Final' : 'Draft' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right space-x-2">
                                            <a href="{{ route('tukin.index', ['period' => $row->period]) }}" class="text-sipega-navy font-black hover:underline">Buka</a>
                                            <a href="{{ route('tukin.rekapitulasi', ['period' => $row->period]) }}" class="text-sipega-orange font-black hover:underline">Rekap</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-5 py-10 text-center text-gray-400">Belum ada riwayat perhitungan Tukin.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-[2rem] shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100">
                        <h3 class="text-sm font-black text-sipega-navy uppercase">Riwayat Tukin Anda ({{ $user->name }})</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-xs">
                            <thead class="bg-slate-50 text-[10px] font-black text-gray-400 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Periode</th>
                                    <th class="px-5 py-3 text-center">Grade</th>
                                    <th class="px-5 py-3 text-right">Plafon</th>
                                    <th class="px-5 py-3 text-right">Potongan</th>
                                    <th class="px-5 py-3 text-right">Netto</th>
                                    <th class="px-5 py-3 text-center">Status</th>
                                    <th class="px-5 py-3 text-right">Slip PDF</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($myHistory as $item)
                                    <tr>
                                        <td class="px-5 py-3 font-black text-sipega-navy">{{ \Carbon\Carbon::parse($item->period . '-01')->translatedFormat('F Y') }}</td>
                                        <td class="px-5 py-3 text-center font-bold">{{ $item->grade }}</td>
                                        <td class="px-5 py-3 text-right">Rp {{ number_format($item->base_amount, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right text-rose-600 font-bold">-Rp {{ number_format($item->total_deduction, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-right text-emerald-700 font-black">Rp {{ number_format($item->netto_amount, 0, ',', '.') }}</td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $item->period_approved ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $item->period_approved ? 'Approved' : 'Draft' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if($item->period_approved)
                                                <a href="{{ route('tukin.download_slip', ['period' => $item->period]) }}" class="text-emerald-700 font-black hover:underline">Unduh PDF</a>
                                            @else
                                                <span class="text-gray-400">Menunggu Approve</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-5 py-10 text-center text-gray-400">Belum ada riwayat perhitungan Tukin tersimpan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
