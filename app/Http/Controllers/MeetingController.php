<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MeetingParticipant;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Carbon\Carbon;

class MeetingController extends Controller
{
    /**
     * Daftar Hadir Kegiatan (SIPEGA-Presence)
     */
    public function index()
    {
        $user = auth()->user();
        $myMeetings = MeetingLog::with('meeting')->where('user_id', $user->id)->latest()->get();
        $isCommittee = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);
        $canApproveParticipants = $user->isPimpinanOrAdmin();

        $relations = ['logs.user', 'participants.user', 'participants.submitter', 'participants.approver'];
        if ($isCommittee) {
            $availableMeetings = Meeting::with($relations)->latest()->get();
        } else {
            // Tampilkan rapat di mana pegawai diundang ATAU rapat yang ditujukan untuk SEMUA
            $invitedMeetingIds = MeetingParticipant::where('user_id', $user->id)->pluck('meeting_id');
            $availableMeetings = Meeting::with($relations)
                ->whereIn('id', $invitedMeetingIds)
                ->orWhere('target_type', 'All')
                ->latest()
                ->get();
        }

        $locations = \App\Models\Location::orderBy('name', 'asc')->get();
        $allUsers = \App\Models\User::where('is_active', true)->orderBy('name', 'asc')->get();

        $meetingSummaries = [];
        $totalPendingApprovals = 0;
        if ($isCommittee) {
            foreach ($availableMeetings as $meeting) {
                $summary = $this->buildMeetingAttendanceSummary($meeting, $allUsers);
                $meetingSummaries[$meeting->id] = $summary;
                $totalPendingApprovals += $summary['counts']['pending_approval'];
            }
        }

        return view('attendance.index', compact(
            'myMeetings',
            'availableMeetings',
            'user',
            'locations',
            'allUsers',
            'isCommittee',
            'canApproveParticipants',
            'meetingSummaries',
            'totalPendingApprovals'
        ));
    }

    /**
     * Susun daftar lengkap peserta undangan (sudah scan/hadir vs belum hadir) untuk panitia & pimpinan.
     */
    private function buildMeetingAttendanceSummary(Meeting $meeting, $allUsers): array
    {
        $meeting->loadMissing(['logs.user', 'participants.user', 'participants.submitter', 'participants.approver']);

        $logsByUser = $meeting->logs->keyBy('user_id');
        $participantsByUser = $meeting->participants->keyBy('user_id');

        $invitedMap = collect();
        $isAllTarget = strtolower((string) $meeting->target_type) === 'all';

        if ($isAllTarget) {
            foreach ($allUsers as $u) {
                $invitedMap->put($u->id, $u);
            }
        }
        foreach ($meeting->participants as $p) {
            if ($p->user) {
                $invitedMap->put($p->user_id, $p->user);
            }
        }
        foreach ($meeting->logs as $log) {
            if ($log->user) {
                $invitedMap->put($log->user_id, $log->user);
            }
        }

        $allRows = collect();
        $absentRows = collect();
        $pendingApprovalRows = collect();
        $counts = [
            'invited' => 0,
            'hadir' => 0,
            'izin' => 0,
            'alpa' => 0,
            'unmarked' => 0,
            'pending_approval' => 0,
            'absent_total' => 0,
        ];

        foreach ($invitedMap->sortBy(fn ($u) => mb_strtolower((string) $u->name)) as $userId => $invitedUser) {
            $log = $logsByUser->get($userId);
            $participant = $participantsByUser->get($userId);
            $hasScanned = $log !== null && $log->is_valid !== false;
            $status = $hasScanned ? 'Hadir' : ($participant->status ?? 'Undangan');
            $approvalStatus = $participant->approval_status ?? 'none';

            $row = (object) [
                'user_id' => $userId,
                'user' => $invitedUser,
                'log' => $log,
                'participant' => $participant,
                'has_scanned' => $hasScanned,
                'status' => $status,
                'proposed_status' => $participant->proposed_status ?? null,
                'approval_status' => $approvalStatus,
                'remark' => $participant->remark ?? null,
                'submitter' => $participant->submitter ?? null,
                'submitted_at' => $participant->submitted_at ?? null,
                'approver' => $participant->approver ?? null,
                'approved_at' => $participant->approved_at ?? null,
                'approval_note' => $participant->approval_note ?? null,
            ];

            $allRows->push($row);
            $counts['invited']++;

            if ($status === 'Hadir') {
                $counts['hadir']++;
            } elseif ($status === 'Izin') {
                $counts['izin']++;
            } elseif ($status === 'Tanpa Keterangan') {
                $counts['alpa']++;
            } else {
                $counts['unmarked']++;
            }

            if (!$hasScanned) {
                $absentRows->push($row);
                $counts['absent_total']++;
            }

            if ($participant && $approvalStatus === 'pending') {
                $pendingApprovalRows->push($row);
                $counts['pending_approval']++;
            }
        }

        return [
            'all_rows' => $allRows,
            'absent_rows' => $absentRows,
            'pending_approval_rows' => $pendingApprovalRows,
            'counts' => $counts,
        ];
    }

    /**
     * Panitia menetapkan usulan status (Izin / Tanpa Keterangan / Hadir manual) untuk peserta yang tidak scan,
     * lalu mengajukannya ke Pimpinan untuk disetujui.
     */
    public function submitParticipantStatuses(Request $request, $id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            abort(403, 'Hanya panitia/operator yang dapat mengajukan status peserta rapat.');
        }

        $meeting = Meeting::findOrFail($id);

        $request->validate([
            'participants' => 'required|array',
            'participants.*.proposed_status' => 'nullable|in:Izin,Tanpa Keterangan,Hadir',
            'participants.*.remark' => 'nullable|string|max:255',
        ]);

        $submittedCount = 0;
        $now = now();

        foreach ($request->input('participants', []) as $userId => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $proposed = trim((string) ($entry['proposed_status'] ?? ''));
            if ($proposed === '') {
                continue;
            }
            $remark = trim((string) ($entry['remark'] ?? ''));

            // Jangan ganggu peserta yang sudah melakukan scan QR valid kecuali panitia memang koreksi
            $hasValidScan = MeetingLog::where('meeting_id', $meeting->id)
                ->where('user_id', (int) $userId)
                ->where(fn ($q) => $q->where('is_valid', true)->orWhereNull('is_valid'))
                ->exists();
            if ($hasValidScan) {
                continue;
            }

            $existing = MeetingParticipant::where('meeting_id', $meeting->id)
                ->where('user_id', (int) $userId)
                ->first();

            MeetingParticipant::updateOrCreate(
                ['meeting_id' => $meeting->id, 'user_id' => (int) $userId],
                [
                    'status' => $existing->status ?? 'Undangan',
                    'is_mandatory' => $existing ? $existing->is_mandatory : true,
                    'proposed_status' => $proposed,
                    'approval_status' => 'pending',
                    'remark' => $remark !== '' ? $remark : ($existing->remark ?? null),
                    'submitted_by' => $user->id,
                    'submitted_at' => $now,
                    'approved_by' => null,
                    'approved_at' => null,
                    'approval_note' => null,
                ]
            );
            $submittedCount++;
        }

        if ($submittedCount === 0) {
            return back()->with('error', 'Pilih minimal satu status usulan (Izin / Tanpa Keterangan / Hadir) sebelum mengajukan ke Pimpinan.');
        }

        try {
            (new \App\Services\NotificationService())->notifyMeetingStatusSubmitted($meeting, $submittedCount, $user);
        } catch (\Throwable $e) {}

        return back()->with('success', "{$submittedCount} usulan status peserta berhasil diajukan ke Pimpinan untuk persetujuan.");
    }

    /**
     * Pimpinan / Kasubag / Admin menyetujui atau menolak usulan status peserta dari panitia.
     */
    public function approveParticipantStatuses(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || !$user->isPimpinanOrAdmin()) {
            abort(403, 'Hanya Pimpinan/Kasubag/Admin yang berwenang menyetujui status peserta rapat.');
        }

        $meeting = Meeting::findOrFail($id);
        $now = now();

        if ($request->input('action') === 'approve_all') {
            $pending = MeetingParticipant::where('meeting_id', $meeting->id)
                ->where('approval_status', 'pending')
                ->get();

            if ($pending->isEmpty()) {
                return back()->with('error', 'Tidak ada usulan status peserta yang menunggu persetujuan.');
            }

            foreach ($pending as $p) {
                $finalStatus = in_array($p->proposed_status, ['Hadir', 'Izin', 'Tanpa Keterangan'], true)
                    ? $p->proposed_status
                    : 'Tanpa Keterangan';
                $p->update([
                    'status' => $finalStatus,
                    'approval_status' => 'approved',
                    'approved_by' => $user->id,
                    'approved_at' => $now,
                    'approval_note' => $request->input('approval_note') ?: 'Disetujui pimpinan',
                    'discipline_score' => $finalStatus === 'Hadir' && $p->discipline_score === null ? 100 : $p->discipline_score,
                ]);
                try {
                    (new \App\Services\NotificationService())->notifyMeetingStatusDecided($p, $user);
                } catch (\Throwable $e) {}
            }

            return back()->with('success', "{$pending->count()} usulan status peserta berhasil disetujui sekaligus.");
        }

        $request->validate([
            'participant_id' => 'required|integer|exists:meeting_participants,id',
            'decision' => 'required|in:approved,rejected',
            'approval_note' => 'nullable|string|max:255',
        ]);

        $participant = MeetingParticipant::where('meeting_id', $meeting->id)
            ->findOrFail($request->input('participant_id'));

        if ($request->input('decision') === 'approved') {
            $finalStatus = in_array($participant->proposed_status, ['Hadir', 'Izin', 'Tanpa Keterangan'], true)
                ? $participant->proposed_status
                : $participant->status;

            $participant->update([
                'status' => $finalStatus,
                'approval_status' => 'approved',
                'approved_by' => $user->id,
                'approved_at' => $now,
                'approval_note' => $request->input('approval_note') ?: 'Disetujui pimpinan',
                'discipline_score' => $finalStatus === 'Hadir' && $participant->discipline_score === null ? 100 : $participant->discipline_score,
            ]);

            try {
                (new \App\Services\NotificationService())->notifyMeetingStatusDecided($participant, $user);
            } catch (\Throwable $e) {}

            return back()->with('success', "Status peserta berhasil disetujui menjadi '{$finalStatus}'.");
        }

        $participant->update([
            'approval_status' => 'rejected',
            'approved_by' => $user->id,
            'approved_at' => $now,
            'approval_note' => $request->input('approval_note') ?: 'Ditolak pimpinan — silakan tinjau ulang',
        ]);

        try {
            (new \App\Services\NotificationService())->notifyMeetingStatusDecided($participant, $user);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Usulan status peserta ditolak dan dikembalikan ke panitia untuk ditinjau ulang.');
    }

    /**
     * Tampilkan QR Code Absensi Rapat Dinamis
     */
    public function showQr($id)
    {
        $meeting = Meeting::findOrFail($id);
        $meeting->current_qr_token = \Str::random(32);
        $meeting->save();

        $qrData = json_encode([
            'id' => $meeting->id,
            'token' => $meeting->current_qr_token,
            'lat' => $meeting->gps_lat,
            'lng' => $meeting->gps_lng,
            'radius' => $meeting->geofence_radius ?? 100
        ]);

        $qrCode = QrCode::size(400)->color(0, 51, 102)->format('svg')->generate($qrData);
        return view('admin.meetings.qr', compact('meeting', 'qrCode'));
    }

    /**
     * Endpoint API/Web Check-in (Scan QR)
     * Ditambah Logika Kedisiplinan Rapat
     */
    public function checkIn(Request $request)
    {
        $request->validate([
            'meeting_id' => 'required|exists:meetings,id',
            'token' => 'required',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'accuracy' => 'nullable|numeric|min:0',
            'device_id' => 'required'
        ]);

        $user = auth()->user();
        if ($user->device_id && $user->device_id !== $request->device_id) {
            return response()->json(['success' => false, 'message' => 'SIPEGA: Akun terdaftar di perangkat lain.'], 403);
        }
        
        if (!$user->device_id) $user->update(['device_id' => $request->device_id]);

        $meeting = Meeting::findOrFail($request->meeting_id);
        
        // Validasi Jam Buka/Tutup (selalu menggunakan zona waktu WITA / Asia/Makassar)
        $nowDt = now('Asia/Makassar');
        $nowTime = $nowDt->format('H:i:s');
        if ($meeting->open_time) {
            $openTime = strlen(trim((string) $meeting->open_time)) === 5
                ? trim((string) $meeting->open_time) . ':00'
                : trim((string) $meeting->open_time);
            if ($nowTime < $openTime) {
                return response()->json(['success' => false, 'message' => "Presensi SIPEGA belum dibuka (buka pukul {$openTime} WITA)."], 403);
            }
        }
        if ($meeting->close_time) {
            $closeTime = strlen(trim((string) $meeting->close_time)) === 5
                ? trim((string) $meeting->close_time) . ':00'
                : trim((string) $meeting->close_time);
            if ($nowTime > $closeTime) {
                return response()->json(['success' => false, 'message' => "Presensi SIPEGA sudah ditutup (tutup pukul {$closeTime} WITA)."], 403);
            }
        }

        if (!$meeting->current_qr_token || !hash_equals((string) $meeting->current_qr_token, (string) $request->token)) {
            return response()->json(['success' => false, 'message' => 'QR Code kedaluwarsa.'], 403);
        }

        // Geofence Check (dengan fallback koordinat Master Lokasi & toleransi akurasi GPS dalam ruangan)
        [$targetLat, $targetLng] = $this->resolveMeetingCoordinates($meeting);
        $baseRadius = max(20.0, (float) ($meeting->geofence_radius ?: 100));
        $reportedAccuracy = $request->filled('accuracy') && is_numeric($request->accuracy)
            ? max(0.0, (float) $request->accuracy)
            : 0.0;
        // Batasi toleransi akurasi maksimal 75m agar tidak bisa disalahgunakan untuk mem-bypass geofence
        $accuracyTolerance = min($reportedAccuracy, 75.0);
        $effectiveRadius = $baseRadius + $accuracyTolerance;

        if ($targetLat !== null && $targetLng !== null) {
            $distance = $this->calculateDistance($targetLat, $targetLng, (float) $request->lat, (float) $request->lng);
            if ($distance > $effectiveRadius) {
                $selisih = round($distance - $effectiveRadius, 1);
                $accInfo = $reportedAccuracy > 0 ? ", akurasi GPS ±" . round($reportedAccuracy, 1) . "m" : '';
                return response()->json([
                    'success' => false,
                    'message' => "Posisi di luar area (" . round($distance, 1) . "m dari titik rapat, batas " . round($baseRadius, 0) . "m" . ($accuracyTolerance > 0 ? " + toleransi " . round($accuracyTolerance, 0) . "m" : '') . "{$accInfo}). Anda berada {$selisih}m di luar area yang diizinkan. Pastikan GPS HP dalam mode akurasi tinggi dan coba scan ulang."
                ], 403);
            }
        }

        // --- LOGIKA KEDISIPLINAN RAPAT SIPEGA ---
        $meetingDateStr = Carbon::parse($meeting->date)->format('Y-m-d');
        $meetingStartStr = $meeting->start_time ? trim((string) $meeting->start_time) : '00:00:00';
        $startTime = Carbon::parse($meetingDateStr . ' ' . $meetingStartStr, 'Asia/Makassar');
        $checkInTime = $nowDt;
        $diffMinutes = (int) round($startTime->diffInMinutes($checkInTime, false)); // Positif jika terlambat

        // Jika datang sebelum rapat, skor 100. Jika telat, potong skor.
        $disciplineScore = 100;
        if ($diffMinutes > 0) {
            $disciplineScore = max(0, 100 - $diffMinutes); // Potong 1 poin per menit telat
        }

        // 3. Simpan Log & Update Status Peserta
        MeetingLog::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'check_in_time' => $checkInTime,
                'check_in_lat' => (float) $request->lat,
                'check_in_lng' => (float) $request->lng,
                'is_valid' => true
            ]
        );

        // Update Tabel Peserta Rapat (dan bersihkan usulan pending lama bila peserta akhirnya berhasil scan)
        MeetingParticipant::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'status' => 'Hadir',
                'proposed_status' => null,
                'approval_status' => 'none',
                'discipline_score' => $disciplineScore,
                'remark' => $diffMinutes > 0 ? "Terlambat {$diffMinutes} Menit" : "Tepat Waktu"
            ]
        );

        return response()->json(['success' => true, 'message' => "Presensi SIPEGA Berhasil. Skor Disiplin: {$disciplineScore}."]);
    }

    private function normalizeCoordinate($value, float $min, float $max): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = str_replace(',', '.', trim((string) $value));
        if (!is_numeric($normalized)) {
            return null;
        }
        $float = (float) $normalized;
        if ($float < $min || $float > $max) {
            return null;
        }
        return $float;
    }

    private function resolveMeetingCoordinates(Meeting $meeting): array
    {
        $lat = $this->normalizeCoordinate($meeting->gps_lat, -90, 90);
        $lng = $this->normalizeCoordinate($meeting->gps_lng, -180, 180);

        // Fallback ke Master Lokasi jika koordinat rapat kosong atau 0,0
        if (($lat === null || $lng === null || (abs($lat) < 0.0001 && abs($lng) < 0.0001)) && trim((string) $meeting->location_name) !== '') {
            $loc = \App\Models\Location::where('name', trim((string) $meeting->location_name))->first();
            if ($loc) {
                $lat = $this->normalizeCoordinate($loc->latitude, -90, 90);
                $lng = $this->normalizeCoordinate($loc->longitude, -180, 180);
            }
        }

        if ($lat === null || $lng === null || (abs($lat) < 0.0001 && abs($lng) < 0.0001)) {
            return [null, null];
        }

        return [$lat, $lng];
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000.0;
        $latFrom = deg2rad((float) $lat1); $lonFrom = deg2rad((float) $lon1);
        $latTo = deg2rad((float) $lat2); $lonTo = deg2rad((float) $lon2);
        $h = pow(sin(($latTo - $latFrom) / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin(($lonTo - $lonFrom) / 2), 2);
        $angle = 2 * asin(sqrt(min(1.0, max(0.0, $h))));
        return $angle * $earthRadius;
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'required',
            'location_name' => 'required',
            'target_type' => 'required|in:All,Specific'
        ]);

        $gpsLat = $this->normalizeCoordinate($request->input('gps_lat', $request->input('lat')), -90, 90);
        $gpsLng = $this->normalizeCoordinate($request->input('gps_lng', $request->input('lng')), -180, 180);
        if (($gpsLat === null || $gpsLng === null) && $request->filled('location_name')) {
            $loc = \App\Models\Location::where('name', $request->location_name)->first();
            if ($loc) {
                $gpsLat = $gpsLat ?? $this->normalizeCoordinate($loc->latitude, -90, 90);
                $gpsLng = $gpsLng ?? $this->normalizeCoordinate($loc->longitude, -180, 180);
            }
        }

        $meeting = Meeting::create([
            'title' => $request->title,
            'target_type' => $request->target_type,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'location_name' => $request->location_name,
            'agenda' => $request->agenda,
            'gps_lat' => $gpsLat,
            'gps_lng' => $gpsLng,
            'open_time' => $request->open_time,
            'close_time' => $request->close_time,
            'geofence_radius' => $request->geofence_radius ?: 100,
            'created_by' => auth()->id()
        ]);

        // Logika Pendaftaran Peserta (Invitations)
        $invitedIds = [];
        if ($request->target_type === 'Specific' && $request->has('user_ids')) {
            foreach ($request->user_ids as $userId) {
                MeetingParticipant::create([
                    'meeting_id' => $meeting->id,
                    'user_id' => $userId,
                    'status' => 'Undangan',
                    'is_mandatory' => true
                ]);
                $invitedIds[] = $userId;
            }
        }

        try {
            (new \App\Services\NotificationService())->notifyMeetingInvitation($meeting, $invitedIds);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Kegiatan SIPEGA berhasil didaftarkan dengan target: ' . ($request->target_type === 'All' ? 'Seluruh Pegawai' : 'Undangan Terbatas'));
    }

    /**
     * Baru: Mengundang Peserta ke Rapat
     */
    public function invite(Request $request, $id)
    {
        $meeting = Meeting::findOrFail($id);
        $request->validate(['user_ids' => 'required|array']);

        foreach ($request->user_ids as $userId) {
            MeetingParticipant::updateOrCreate(
                ['meeting_id' => $meeting->id, 'user_id' => $userId],
                ['status' => 'Undangan', 'is_mandatory' => true]
            );
        }

        try {
            (new \App\Services\NotificationService())->notifyMeetingInvitation($meeting, $request->user_ids);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Peserta berhasil diundang ke rapat SIPEGA.');
    }

    public function update(Request $request, $id)
    {
        $meeting = Meeting::findOrFail($id);

        $data = $request->only([
            'title',
            'date',
            'start_time',
            'open_time',
            'close_time',
            'location_name',
            'agenda',
            'geofence_radius',
            'target_type',
            'is_active',
        ]);

        // Form edit mengirim 'lat'/'lng' sedangkan kolom database adalah 'gps_lat'/'gps_lng'
        $rawLat = $request->input('gps_lat', $request->input('lat'));
        $rawLng = $request->input('gps_lng', $request->input('lng'));
        $gpsLat = $this->normalizeCoordinate($rawLat, -90, 90);
        $gpsLng = $this->normalizeCoordinate($rawLng, -180, 180);

        if (($gpsLat === null || $gpsLng === null) && $request->filled('location_name')) {
            $loc = \App\Models\Location::where('name', $request->location_name)->first();
            if ($loc) {
                $gpsLat = $gpsLat ?? $this->normalizeCoordinate($loc->latitude, -90, 90);
                $gpsLng = $gpsLng ?? $this->normalizeCoordinate($loc->longitude, -180, 180);
            }
        }

        if ($gpsLat !== null) {
            $data['gps_lat'] = $gpsLat;
        }
        if ($gpsLng !== null) {
            $data['gps_lng'] = $gpsLng;
        }
        if (array_key_exists('geofence_radius', $data) && empty($data['geofence_radius'])) {
            $data['geofence_radius'] = 100;
        }

        $meeting->update($data);
        return back()->with('success', 'Data diperbarui.');
    }

    public function downloadAttendance($id)
    {
        $meeting = Meeting::with(['logs.user', 'participants.user', 'participants.submitter', 'participants.approver'])->findOrFail($id);
        $allUsers = \App\Models\User::where('is_active', true)->orderBy('name', 'asc')->get();
        $summary = $this->buildMeetingAttendanceSummary($meeting, $allUsers);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.meeting_attendance', compact('meeting', 'summary'));
        return $pdf->download('Daftar_Hadir_' . $meeting->id . '.pdf');
    }

    /**
     * Baru: Download Notulensi Rapat SIPEGA
     */
    public function downloadMinutes($id)
    {
        $meeting = Meeting::findOrFail($id);
        if (!$meeting->minutes_text) return back()->with('error', 'Notulensi belum diisi.');
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.meeting_minutes', compact('meeting'));
        return $pdf->download('Notulensi_' . $meeting->id . '.pdf');
    }

    /**
     * Baru: Print QR Code Absensi
     */
    public function printQr($id)
    {
        $meeting = Meeting::findOrFail($id);
        if (!$meeting->current_qr_token) {
            $meeting->current_qr_token = \Str::random(32);
            $meeting->save();
        }
        $qrData = json_encode([
            'id' => $meeting->id,
            'token' => $meeting->current_qr_token,
            'lat' => $meeting->gps_lat,
            'lng' => $meeting->gps_lng,
            'radius' => $meeting->geofence_radius ?? 100
        ]);
        $qrCode = QrCode::size(500)->color(0, 51, 102)->format('svg')->generate($qrData);

        return view('admin.meetings.print_qr', compact('meeting', 'qrCode'));
    }
}
