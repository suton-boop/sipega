<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-sipega-navy leading-tight">
                @php
                    $qrHeading = match (strtolower((string) ($meeting->category ?? 'rapat'))) {
                        'apel' => '📸 QR Code Presensi Apel SIPEGA',
                        'upacara' => '📸 QR Code Presensi Upacara SIPEGA',
                        default => '📸 QR Code Presensi Rapat SIPEGA',
                    };
                    $backRoute = method_exists($meeting, 'isApelOrUpacara') && $meeting->isApelOrUpacara()
                        ? route('attendance.apel', ['tab' => 'riwayat'])
                        : route('attendance.index', ['tab' => 'riwayat']);
                @endphp
                {{ $qrHeading }}
            </h2>
            <a href="{{ $backRoute }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-sipega-navy rounded-xl text-[11px] font-black uppercase tracking-wider transition">
                ← Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-2xl sm:rounded-[3rem] border-t-[12px] border-sipega-navy p-12 text-center">
                @if(session('success'))
                    <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl px-4 py-3 text-xs font-bold">
                        ✓ {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl px-4 py-3 text-xs font-bold">
                        ⚠ {{ session('error') }}
                    </div>
                @endif

                <div class="mb-4">
                    @php
                        $mMode = strtolower((string) ($meeting->mode ?? 'luring'));
                    @endphp
                    <span class="inline-block px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-widest {{ $mMode === 'daring' ? 'bg-emerald-100 text-emerald-700' : ($mMode === 'hybrid' ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-700') }}">
                        Mode Kegiatan: {{ $meeting->modeLabel() }}
                    </span>
                </div>

                <h3 class="text-4xl font-black text-sipega-navy mb-2">{{ $meeting->title }}</h3>
                <p class="text-gray-400 font-bold uppercase tracking-widest text-sm mb-8">BPMP KALTIM - DIGITAL ATTENDANCE</p>

                @if($meeting->supportsRedeemCode())
                    <div class="bg-emerald-50 border-2 border-emerald-200 rounded-[2rem] p-6 mb-8 max-w-xl mx-auto">
                        <p class="text-xs font-black text-emerald-700 uppercase tracking-widest mb-2">🔑 Redeem Code Presensi Daring</p>
                        <p class="text-4xl md:text-5xl font-black text-sipega-navy tracking-[0.2em] select-all">
                            {{ $meeting->formattedRedeemCode() ?: '-' }}
                        </p>
                        <p class="text-xs font-bold text-emerald-700 mt-2">
                            @if($meeting->redeem_expires_at)
                                Berlaku hingga {{ $meeting->redeem_expires_at->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA
                            @else
                                Berlaku mengikuti jam buka/tutup rapat
                            @endif
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                            @if($meeting->formattedRedeemCode())
                                <button type="button" onclick="copyQrRedeemCode('{{ $meeting->formattedRedeemCode() }}', this)" class="px-4 py-2 bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-xl text-xs font-black uppercase transition cursor-pointer">
                                    Salin Kode
                                </button>
                            @endif
                            <form action="{{ route('admin.meetings.redeem-code.rotate', $meeting->id) }}" method="POST" class="inline-flex items-center gap-2">
                                @csrf
                                <select name="ttl_minutes" class="border border-emerald-200 rounded-xl px-2.5 py-2 text-[11px] font-bold bg-white text-gray-700">
                                    <option value="0">Ikuti Jam Rapat</option>
                                    <option value="15">15 Menit</option>
                                    <option value="30">30 Menit</option>
                                    <option value="60">60 Menit</option>
                                </select>
                                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black uppercase transition cursor-pointer">
                                    ↻ Ganti Kode
                                </button>
                            </form>
                        </div>
                        @if($meeting->meeting_link)
                            <div class="mt-3 pt-3 border-t border-emerald-200">
                                <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener" class="text-xs font-bold text-blue-700 hover:underline">
                                    🔗 {{ $meeting->meeting_link }}
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                @if($mMode !== 'daring')
                    <div class="flex justify-center mb-10 p-6 bg-gray-50 rounded-[3rem] border-4 border-dashed border-gray-200 inline-block mx-auto relative group">
                        <div class="bg-white p-8 rounded-[2rem] shadow-xl group-hover:scale-105 transition-transform duration-500">
                            {!! $qrCode !!}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-left max-w-lg mx-auto mb-10">
                        <div class="bg-sipega-navy/5 p-6 rounded-3xl border border-sipega-navy/10">
                            <p class="text-[10px] font-black text-sipega-navy uppercase tracking-widest opacity-60">📍 Lokasi GPS</p>
                            <p class="font-bold text-gray-800">{{ $meeting->gps_lat }}, {{ $meeting->gps_lng }}</p>
                        </div>
                        <div class="bg-orange-50 p-6 rounded-3xl border border-orange-200">
                            <p class="text-[10px] font-black text-sipega-orange uppercase tracking-widest opacity-60">📏 Geofence Radius</p>
                            <p class="font-bold text-gray-800">{{ $meeting->geofence_radius ?? 100 }} Meter</p>
                        </div>
                    </div>

                    <div class="bg-sipega-navy p-6 rounded-3xl text-white flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center text-2xl animate-spin-slow">🔄</div>
                            <div class="text-left">
                                <p class="text-xs font-bold opacity-80 uppercase tracking-widest">Dynamic Token Active</p>
                                <p class="text-lg font-black tracking-tighter">{{ substr($meeting->current_qr_token, 0, 16) }}...</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-black opacity-60 italic">Scan via Android SIPEGA</p>
                            <p class="text-xs font-black text-orange-400 uppercase tracking-widest">Anti-Cheat Mode ON</p>
                        </div>
                    </div>

                    <p class="mt-8 text-gray-400 text-xs italic">
                        Sistem ini memverifikasi posisi koordinat peserta secara real-time. Melakukan absensi QR di luar radius {{ $meeting->geofence_radius ?? 100 }}m akan ditolak otomatis.
                        @if($mMode === 'hybrid')
                            Peserta daring menggunakan Redeem Code di atas tanpa pengecekan radius GPS.
                        @endif
                    </p>
                @else
                    <p class="mt-4 text-gray-500 text-xs font-medium">
                        Kegiatan ini berlangsung secara <b>Daring</b>. Peserta login ke SIPEGA → menu <b>{{ method_exists($meeting, 'isApelOrUpacara') && $meeting->isApelOrUpacara() ? 'Daftar Hadir Apel / Upacara' : 'Daftar Hadir Kegiatan' }}</b> → masukkan Redeem Code di atas.
                    </p>
                @endif

                <script>
                    function copyQrRedeemCode(code, btn) {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(code).then(() => {
                                const orig = btn.innerText;
                                btn.innerText = 'Tersalin ✓';
                                setTimeout(() => { btn.innerText = orig; }, 2000);
                            }).catch(() => prompt('Salin Redeem Code:', code));
                        } else {
                            prompt('Salin Redeem Code:', code);
                        }
                    }
                </script>

            </div>
        </div>
    </div>

    <style>
        @keyframes spin-slow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin-slow {
            animation: spin-slow 8s linear infinite;
        }
    </style>
</x-app-layout>
