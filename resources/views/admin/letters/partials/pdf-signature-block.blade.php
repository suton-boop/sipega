@php
    $isApproved = $letter->status === 'Approved';
    $ttdImg = $ttdBase64 ?? '';
    $stempelImg = $stempelBase64 ?? '';
    $qrImg = $qrBase64 ?? '';
@endphp

<table class="ttd-table" @if(!empty($marginTop)) style="margin-top: {{ $marginTop }};" @endif>
    <tr>
        <td style="width: 58%; vertical-align: bottom; padding-right: 100pt;">
            @if($isApproved && !empty($qrImg))
                <div style="width: 54pt; background-color: #0f172a; border-radius: 5pt; padding: 2.5pt; text-align: center;">
                    <div style="background-color: #ffffff; border-radius: 3pt; padding: 3pt;">
                        <img src="{{ $qrImg }}" style="width: 48pt; height: 48pt; display: block;" alt="QR Verifikasi ST">
                    </div>
                    <div style="color: #ffffff; font-family: Arial, Helvetica, sans-serif; font-size: 7.5pt; font-weight: bold; letter-spacing: 0.3px; padding: 3pt 0 1.5pt 0; line-height: 1;">SCAN HERE</div>
                </div>
            @endif
        </td>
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
        </td>
    </tr>
</table>
