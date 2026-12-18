@php
    $isApproved = $letter->status === 'Approved';
    $ttdImg = $ttdBase64 ?? '';
    $stempelImg = $stempelBase64 ?? '';
    $barcodeImg = $barcodeBase64 ?? ($qrBase64 ?? '');
@endphp

<table class="ttd-table" @if(!empty($marginTop)) style="margin-top: {{ $marginTop }};" @endif>
    <tr>
        <td style="width: 58%; vertical-align: bottom; padding-right: 100pt;"></td>
        <td style="width: 42%; vertical-align: top;">
            @if(!empty($isLampiran))
                <p>KEPALA BPMP<br>PROVINSI KALIMANTAN TIMUR</p>
                <div class="stamp-area">
                    @if($isApproved && !empty($stempelImg))
                        <img src="{{ $stempelImg }}" class="stamp-overlay" alt="Stempel Lembaga">
                    @endif
                    @if($isApproved && !empty($ttdImg))
                        <img src="{{ $ttdImg }}" class="ttd-overlay" alt="Tanda Tangan Kepala">
                    @endif
                </div>
                <p style="position: relative; z-index: 3; font-weight: bold; text-decoration: underline;">{{ strtoupper($letter->signatory_name ?? 'JARWOKO') }}</p>
                <p style="position: relative; z-index: 3;">NIP. {{ $letter->signatory_nip ?? '197003191997031001' }}</p>
            @else
                <p style="position: relative; z-index: 3;">{{ $tglSurat }}</p>
                <p style="position: relative; z-index: 3;">Kepala,</p>
                <div class="stamp-area">
                    @if($isApproved && !empty($stempelImg))
                        <img src="{{ $stempelImg }}" class="stamp-overlay" alt="Stempel Lembaga">
                    @endif
                    @if($isApproved && !empty($ttdImg))
                        <img src="{{ $ttdImg }}" class="ttd-overlay" alt="Tanda Tangan Kepala">
                    @endif
                </div>
                <p style="position: relative; z-index: 3;">{{ $letter->signatory_name ?? 'Dr. Jarwoko, M. Pd' }}</p>
                <p style="position: relative; z-index: 3;">NIP. {{ $letter->signatory_nip ?? '197003191997031001' }}</p>
            @endif
            @if($isApproved && !empty($barcodeImg))
                <div style="margin-top: 10pt;">
                    <img src="{{ $barcodeImg }}" style="width: 158pt; height: auto; display: block;" alt="Barcode PDF417 Verifikasi ST">
                </div>
            @endif
        </td>
    </tr>
</table>
