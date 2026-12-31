<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MeetingParticipant;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\RateLimiter;
use Carbon\Carbon;

class MeetingController extends Controller
{
    private array $dlUsersCache = [];

    private function isCommitteeUser($user): bool
    {
        return $user && in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);
    }

    /**
     * Daftar Hadir Kegiatan (SIPEGA-Presence)
     */
    public function index()
    {
        $user = auth()->user();
        $myMeetings = MeetingLog::with('meeting')->where('user_id', $user->id)->latest()->get();
        $isCommittee = $this->isCommitteeUser($user);
        $canApproveParticipants = $user->isPimpinanOrAdmin();

        $relations = ['logs.user', 'participants.user', 'participants.submitter', 'participants.approver'];
        $baseQuery = Meeting::with($relations)
            ->where(function ($q) {
                $q->where('category', Meeting::CATEGORY_RAPAT)->orWhereNull('category');
            });

        if ($isCommittee) {
            $availableMeetings = $baseQuery->latest()->get();
        } else {
            // Tampilkan rapat di mana pegawai diundang ATAU rapat yang ditujukan untuk SEMUA
            $invitedMeetingIds = MeetingParticipant::where('user_id', $user->id)->pluck('meeting_id');
            $availableMeetings = $baseQuery
                ->where(function ($q) use ($invitedMeetingIds) {
                    $q->whereIn('id', $invitedMeetingIds)
                        ->orWhere('target_type', 'All');
                })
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
     * Daftar Hadir Apel atau Upacara (pembuatan cepat 1-klik untuk petugas)
     */
    public function apelIndex()
    {
        $user = auth()->user();
        $isCommittee = $this->isCommitteeUser($user);
        $canApproveParticipants = $user->isPimpinanOrAdmin();

        $relations = ['logs.user', 'participants.user', 'participants.submitter', 'participants.approver'];
        $baseQuery = Meeting::with($relations)
            ->whereIn('category', [Meeting::CATEGORY_APEL, Meeting::CATEGORY_UPACARA]);

        if ($isCommittee) {
            $availableMeetings = $baseQuery->orderByDesc('date')->orderByDesc('id')->get();
        } else {
            $invitedMeetingIds = MeetingParticipant::where('user_id', $user->id)->pluck('meeting_id');
            $availableMeetings = $baseQuery
                ->where(function ($q) use ($invitedMeetingIds) {
                    $q->whereIn('id', $invitedMeetingIds)
                        ->orWhere('target_type', 'All');
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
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

        Carbon::setLocale('id');
        $today = now('Asia/Makassar');
        $todayDate = $today->toDateString();
        $todayLabel = $today->translatedFormat('l, d F Y');

        $lastApel = Meeting::whereIn('category', [Meeting::CATEGORY_APEL, Meeting::CATEGORY_UPACARA])
            ->latest('id')
            ->first();

        $defaultLocation = null;
        if ($lastApel && $lastApel->location_name && $locations->contains('name', $lastApel->location_name)) {
            $defaultLocation = $locations->firstWhere('name', $lastApel->location_name);
        }
        if (!$defaultLocation) {
            $defaultLocation = $locations->first(function ($loc) {
                return (bool) preg_match('/lapangan|halaman|apel|upacara|plaza|kantor|bpmp/i', (string) $loc->name);
            }) ?: $locations->first();
        }

        $defaultRadius = (int) ($lastApel?->geofence_radius ?: 150);

        $presets = [
            [
                'key' => 'apel_pagi',
                'icon' => '🌅',
                'label' => 'Apel Pagi',
                'sub' => '07:30 WITA • Rutin',
                'category' => Meeting::CATEGORY_APEL,
                'title' => 'Apel Pagi - ' . $todayLabel,
                'start_time' => '07:30',
                'open_time' => '07:00',
                'close_time' => '08:15',
                'agenda' => 'Pelaksanaan Apel Pagi rutin pegawai.',
            ],
            [
                'key' => 'apel_sore',
                'icon' => '🌇',
                'label' => 'Apel Sore',
                'sub' => '15:45 WITA • Rutin',
                'category' => Meeting::CATEGORY_APEL,
                'title' => 'Apel Sore - ' . $todayLabel,
                'start_time' => '15:45',
                'open_time' => '15:30',
                'close_time' => '16:30',
                'agenda' => 'Pelaksanaan Apel Sore rutin pegawai.',
            ],
            [
                'key' => 'upacara_bendera',
                'icon' => '🇮🇩',
                'label' => 'Upacara Bendera',
                'sub' => '07:30 WITA • Resmi',
                'category' => Meeting::CATEGORY_UPACARA,
                'title' => 'Upacara Bendera - ' . $todayLabel,
                'start_time' => '07:30',
                'open_time' => '06:45',
                'close_time' => '08:30',
                'agenda' => 'Pelaksanaan Upacara Bendera.',
            ],
            [
                'key' => 'upacara_hari_besar',
                'icon' => '🎖️',
                'label' => 'Upacara Hari Besar',
                'sub' => '07:30 WITA • Nasional',
                'category' => Meeting::CATEGORY_UPACARA,
                'title' => 'Upacara Peringatan Hari Besar - ' . $todayLabel,
                'start_time' => '07:30',
                'open_time' => '06:45',
                'close_time' => '09:00',
                'agenda' => 'Pelaksanaan Upacara Peringatan Hari Besar Nasional.',
            ],
        ];

        $isAfternoon = (int) $today->format('H') >= 12;
        $defaultPresetKey = $isAfternoon ? 'apel_sore' : 'apel_pagi';
        $defaultPreset = collect($presets)->firstWhere('key', $defaultPresetKey) ?: $presets[0];

        $lastCreatedMeeting = session('created_meeting_id')
            ? $availableMeetings->firstWhere('id', (int) session('created_meeting_id'))
            : null;

        return view('attendance.apel', compact(
            'availableMeetings',
            'user',
            'locations',
            'allUsers',
            'isCommittee',
            'canApproveParticipants',
            'meetingSummaries',
            'totalPendingApprovals',
            'todayDate',
            'todayLabel',
            'defaultLocation',
            'defaultRadius',
            'presets',
            'defaultPreset',
            'lastApel',
            'lastCreatedMeeting'
        ));
    }

    /**
     * Ambil map user_id pegawai yang sedang Dinas Luar (DL / ST aktif) pada tanggal tertentu.
     */
    private function getDlUserIdsForDate(string $date): array
    {
        if (array_key_exists($date, $this->dlUsersCache)) {
            return $this->dlUsersCache[$date];
        }

        $dlMap = [];

        try {
            $formalSTs = \App\Models\Letter::with('users')
                ->where('type', 'ST')
                ->where('status', 'Approved')
                ->where(function ($q) use ($date) {
                    $q->where(function ($sub) use ($date) {
                        $sub->whereDate('date_start', '<=', $date)
                            ->whereRaw('COALESCE(date_end, date_start) >= ?', [$date]);
                    })->orWhereHas('users', fn ($uq) => $uq->whereNotNull('letter_user.execution_dates_list'));
                })
                ->get();

            foreach ($formalSTs as $st) {
                foreach ($st->users as $u) {
                    if (in_array($date, $st->getExecutionDatesForUser((int) $u->id), true)) {
                        $dlMap[(int) $u->id] = true;
                    }
                }
            }
        } catch (\Throwable $e) {}

        try {
            $quickSTs = \App\Models\AssignmentLetter::with('users:id')
                ->whereDate('date', '<=', $date)
                ->whereRaw('COALESCE(end_date, date) >= ?', [$date])
                ->get();

            foreach ($quickSTs as $qst) {
                foreach ($qst->users as $u) {
                    $dlMap[(int) $u->id] = true;
                }
            }
        } catch (\Throwable $e) {}

        try {
            $dlLogUserIds = \App\Models\AttendanceLog::whereDate('date', $date)
                ->whereRaw('UPPER(TRIM(status)) IN (?, ?, ?)', ['DL', 'TUGAS LUAR (ST)', 'DINAS LUAR'])
                ->pluck('user_id');

            foreach ($dlLogUserIds as $uid) {
                $dlMap[(int) $uid] = true;
            }
        } catch (\Throwable $e) {}

        $this->dlUsersCache[$date] = $dlMap;
        return $dlMap;
    }

    /**
     * Susun daftar lengkap peserta undangan (sudah scan/hadir vs belum hadir) untuk panitia & pimpinan.
     */
    private function buildMeetingAttendanceSummary(Meeting $meeting, $allUsers): array
    {
        $meeting->loadMissing(['logs.user', 'participants.user', 'participants.submitter', 'participants.approver']);

        $logsByUser = $meeting->logs->keyBy('user_id');
        $participantsByUser = $meeting->participants->keyBy('user_id');
        $meetingDateStr = Carbon::parse($meeting->date)->format('Y-m-d');
        $dlUserMap = $this->getDlUserIdsForDate($meetingDateStr);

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
            'dl' => 0,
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
            $isDl = !$hasScanned && !empty($dlUserMap[(int) $userId]);
            $remark = $participant->remark ?? null;

            if ($isDl && $status === 'Undangan') {
                $status = 'Dinas Luar';
                $remark = $remark ?: 'Dinas Luar (DL / ST aktif)';
            }

            $row = (object) [
                'user_id' => $userId,
                'user' => $invitedUser,
                'log' => $log,
                'attendance_mode' => $log ? ($log->attendance_mode ?? 'luring') : null,
                'participant' => $participant,
                'has_scanned' => $hasScanned,
                'is_dl' => $isDl,
                'status' => $status,
                'proposed_status' => $participant->proposed_status ?? null,
                'approval_status' => $approvalStatus,
                'remark' => $remark,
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
            } elseif ($status === 'Dinas Luar') {
                $counts['dl']++;
            } elseif ($status === 'Tanpa Keterangan') {
                $counts['alpa']++;
            } else {
                $counts['unmarked']++;
            }

            if (!$hasScanned && $status !== 'Dinas Luar') {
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
        if ($meeting->supportsRedeemCode() && !$meeting->redeem_code) {
            $meeting->redeem_code = Meeting::generateUniqueRedeemCode();
        }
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
     * Terbitkan ulang / rotate Redeem Code untuk rapat mode daring & hybrid.
     */
    public function rotateRedeemCode(Request $request, $id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            abort(403, 'Hanya panitia/operator yang dapat menerbitkan ulang redeem code.');
        }

        $meeting = Meeting::findOrFail($id);
        if (!$meeting->supportsRedeemCode()) {
            $msg = 'Redeem code hanya tersedia untuk kegiatan mode Daring atau Hybrid.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $request->validate([
            'ttl_minutes' => 'nullable|integer|min:0|max:1440',
        ]);

        $ttl = (int) $request->input('ttl_minutes', 0);
        $meeting->redeem_code = Meeting::generateUniqueRedeemCode();
        $meeting->redeem_expires_at = $ttl > 0 ? now('Asia/Makassar')->addMinutes($ttl) : null;
        $meeting->save();

        $formatted = $meeting->formattedRedeemCode();
        $expiryText = $meeting->redeem_expires_at
            ? ' (berlaku hingga ' . $meeting->redeem_expires_at->timezone('Asia/Makassar')->format('H:i') . ' WITA)'
            : ' (mengikuti jam buka/tutup rapat)';
        $msg = "Redeem code baru berhasil diterbitkan: {$formatted}{$expiryText}.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'redeem_code' => $meeting->redeem_code,
                'formatted_code' => $formatted,
                'redeem_expires_at' => $meeting->redeem_expires_at?->toIso8601String(),
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Klaim presensi kegiatan daring/hybrid menggunakan Redeem Code (tanpa geofence GPS).
     */
    public function redeemCode(Request $request)
    {
        $user = auth()->user();
        $rateKey = 'meeting-redeem:' . $user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $msg = "Terlalu banyak percobaan redeem code. Silakan coba lagi dalam {$seconds} detik.";
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 429)
                : back()->with('error', $msg);
        }

        $validated = $request->validate([
            'redeem_code' => 'required|string|max:32',
        ]);

        $normalized = Meeting::normalizeRedeemCode($validated['redeem_code']);
        if ($normalized === '') {
            RateLimiter::hit($rateKey, 60);
            $msg = 'Format redeem code tidak valid.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        // Redeem code HANYA berlaku untuk mode daring dan hybrid
        $meeting = Meeting::where('redeem_code', $normalized)
            ->whereIn('mode', [Meeting::MODE_DARING, Meeting::MODE_HYBRID])
            ->first();

        if (!$meeting) {
            RateLimiter::hit($rateKey, 60);
            $msg = 'Redeem code tidak ditemukan atau hanya berlaku untuk kegiatan mode Daring/Hybrid.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        if ($meeting->is_active === false) {
            $msg = 'Kegiatan ini sudah tidak aktif.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        // Jika undangan terbatas, pastikan user termasuk daftar peserta
        if (strtolower((string) $meeting->target_type) === 'specific') {
            $isInvited = MeetingParticipant::where('meeting_id', $meeting->id)
                ->where('user_id', $user->id)
                ->exists();
            if (!$isInvited) {
                $msg = 'Anda tidak termasuk dalam daftar undangan untuk kegiatan ini.';
                return $request->expectsJson()
                    ? response()->json(['success' => false, 'message' => $msg], 403)
                    : back()->with('error', $msg);
            }
        }

        $nowDt = now('Asia/Makassar');
        if ($timeError = $this->resolveMeetingTimeWindowError($meeting, $nowDt)) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $timeError], 403)
                : back()->with('error', $timeError);
        }

        if ($meeting->redeem_expires_at && $nowDt->greaterThan($meeting->redeem_expires_at)) {
            $msg = 'Redeem code sudah kedaluwarsa. Hubungi panitia untuk kode terbaru.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 403)
                : back()->with('error', $msg);
        }

        $existingLog = MeetingLog::where('meeting_id', $meeting->id)
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->where('is_valid', true)->orWhereNull('is_valid'))
            ->first();

        if ($existingLog) {
            RateLimiter::clear($rateKey);
            $modeText = ($existingLog->attendance_mode ?? 'luring') === 'daring' ? 'Daring' : 'Luring';
            $msg = "Anda sudah tercatat hadir ({$modeText}) pada kegiatan \"{$meeting->title}\".";
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $msg], 409)
                : back()->with('error', $msg);
        }

        RateLimiter::clear($rateKey);

        [$disciplineScore, $diffMinutes] = $this->calculateDisciplineScore($meeting, $nowDt);

        MeetingLog::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'check_in_time' => $nowDt,
                'check_in_lat' => null,
                'check_in_lng' => null,
                'is_valid' => true,
                'attendance_mode' => Meeting::MODE_DARING,
                'redeem_code_used' => $meeting->redeem_code,
            ]
        );

        MeetingParticipant::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'status' => 'Hadir',
                'proposed_status' => null,
                'approval_status' => 'none',
                'discipline_score' => $disciplineScore,
                'remark' => $diffMinutes > 0
                    ? "Daring - Terlambat {$diffMinutes} Menit"
                    : "Daring - Tepat Waktu",
            ]
        );

        $msg = "Presensi daring berhasil untuk \"{$meeting->title}\". Skor Disiplin: {$disciplineScore}.";
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'meeting_id' => $meeting->id,
                'meeting_title' => $meeting->title,
                'attendance_mode' => Meeting::MODE_DARING,
                'discipline_score' => $disciplineScore,
            ]);
        }

        return back()->with('success', $msg);
    }

    private function resolveMeetingTimeWindowError(Meeting $meeting, Carbon $nowDt): ?string
    {
        $nowTime = $nowDt->format('H:i:s');
        if ($meeting->open_time) {
            $openTime = strlen(trim((string) $meeting->open_time)) === 5
                ? trim((string) $meeting->open_time) . ':00'
                : trim((string) $meeting->open_time);
            if ($nowTime < $openTime) {
                return "Presensi SIPEGA belum dibuka (buka pukul {$openTime} WITA).";
            }
        }
        if ($meeting->close_time) {
            $closeTime = strlen(trim((string) $meeting->close_time)) === 5
                ? trim((string) $meeting->close_time) . ':00'
                : trim((string) $meeting->close_time);
            if ($nowTime > $closeTime) {
                return "Presensi SIPEGA sudah ditutup (tutup pukul {$closeTime} WITA).";
            }
        }

        return null;
    }

    private function calculateDisciplineScore(Meeting $meeting, Carbon $checkInTime): array
    {
        // Untuk Apel & Upacara: selama presensi masih buka (sudah lolos cek open_time / close_time),
        // pegawai tetap bisa absen dengan skor disiplin penuh (100 / tanpa potongan terlambat).
        if ($meeting->isApelOrUpacara()) {
            return [100, 0];
        }

        $meetingDateStr = Carbon::parse($meeting->date)->format('Y-m-d');
        $meetingStartStr = $meeting->start_time ? trim((string) $meeting->start_time) : '00:00:00';
        $startTime = Carbon::parse($meetingDateStr . ' ' . $meetingStartStr, 'Asia/Makassar');
        $diffMinutes = (int) round($startTime->diffInMinutes($checkInTime, false));
        $disciplineScore = $diffMinutes > 0 ? max(0, 100 - $diffMinutes) : 100;

        return [$disciplineScore, $diffMinutes];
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

        if (strtolower((string) $meeting->mode) === Meeting::MODE_DARING) {
            return response()->json([
                'success' => false,
                'message' => 'Kegiatan ini menggunakan mode Daring. Silakan presensi menggunakan Redeem Code.',
            ], 403);
        }

        // Validasi Jam Buka/Tutup (selalu menggunakan zona waktu WITA / Asia/Makassar)
        $nowDt = now('Asia/Makassar');
        if ($timeError = $this->resolveMeetingTimeWindowError($meeting, $nowDt)) {
            return response()->json(['success' => false, 'message' => $timeError], 403);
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
        $checkInTime = $nowDt;
        [$disciplineScore, $diffMinutes] = $this->calculateDisciplineScore($meeting, $checkInTime);

        // 3. Simpan Log & Update Status Peserta
        MeetingLog::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'check_in_time' => $checkInTime,
                'check_in_lat' => (float) $request->lat,
                'check_in_lng' => (float) $request->lng,
                'is_valid' => true,
                'attendance_mode' => Meeting::MODE_LURING,
                'redeem_code_used' => null,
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
        $category = strtolower((string) ($request->input('category') ?: Meeting::CATEGORY_RAPAT));
        $isApelUpacara = in_array($category, [Meeting::CATEGORY_APEL, Meeting::CATEGORY_UPACARA], true);

        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|in:rapat,apel,upacara',
            'date' => 'required|date',
            'start_time' => 'required',
            'mode' => 'nullable|in:luring,daring,hybrid',
            'location_name' => $isApelUpacara ? 'nullable|string|max:255' : 'required_unless:mode,daring|nullable|string|max:255',
            'meeting_link' => 'nullable|url|max:500',
            'redeem_ttl_minutes' => 'nullable|integer|min:0|max:1440',
            'target_type' => $isApelUpacara ? 'nullable|in:All,Specific' : 'required|in:All,Specific',
            'agenda' => 'nullable|string|max:1000',
        ]);

        $mode = strtolower((string) ($request->input('mode') ?: Meeting::MODE_LURING));
        $targetType = $request->input('target_type') ?: 'All';
        $locationName = trim((string) $request->input('location_name', ''));
        if ($mode === Meeting::MODE_DARING && $locationName === '') {
            $locationName = 'Daring (Online)';
        } elseif ($isApelUpacara && $locationName === '') {
            $locationName = 'Halaman Kantor / Lapangan';
        }

        $agenda = trim((string) $request->input('agenda', ''));
        if ($agenda === '' && $isApelUpacara) {
            $agenda = $category === Meeting::CATEGORY_UPACARA
                ? 'Pelaksanaan Upacara.'
                : 'Pelaksanaan Apel rutin pegawai.';
        }

        $gpsLat = null;
        $gpsLng = null;
        if ($mode !== Meeting::MODE_DARING) {
            $gpsLat = $this->normalizeCoordinate($request->input('gps_lat', $request->input('lat')), -90, 90);
            $gpsLng = $this->normalizeCoordinate($request->input('gps_lng', $request->input('lng')), -180, 180);
            if (($gpsLat === null || $gpsLng === null) && $locationName !== '') {
                $loc = \App\Models\Location::where('name', $locationName)->first();
                if ($loc) {
                    $gpsLat = $gpsLat ?? $this->normalizeCoordinate($loc->latitude, -90, 90);
                    $gpsLng = $gpsLng ?? $this->normalizeCoordinate($loc->longitude, -180, 180);
                }
            }
        }

        $supportsRedeem = in_array($mode, [Meeting::MODE_DARING, Meeting::MODE_HYBRID], true);
        $ttl = (int) $request->input('redeem_ttl_minutes', 0);
        $defaultRadius = $isApelUpacara ? 150 : 100;

        $meeting = Meeting::create([
            'title' => $request->title,
            'category' => $category,
            'target_type' => $targetType,
            'mode' => $mode,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'location_name' => $locationName,
            'meeting_link' => $supportsRedeem ? ($request->input('meeting_link') ?: null) : null,
            'agenda' => $agenda !== '' ? $agenda : null,
            'gps_lat' => $gpsLat,
            'gps_lng' => $gpsLng,
            'open_time' => $request->open_time,
            'close_time' => $request->close_time,
            'geofence_radius' => $request->geofence_radius ?: $defaultRadius,
            'current_qr_token' => $isApelUpacara ? \Str::random(32) : null,
            'redeem_code' => $supportsRedeem ? Meeting::generateUniqueRedeemCode() : null,
            'redeem_expires_at' => ($supportsRedeem && $ttl > 0) ? now('Asia/Makassar')->addMinutes($ttl) : null,
            'created_by' => auth()->id()
        ]);

        // Logika Pendaftaran Peserta (Invitations)
        $invitedIds = [];
        if ($targetType === 'Specific' && $request->has('user_ids')) {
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

        $label = $isApelUpacara ? $meeting->categoryLabel() : 'Kegiatan SIPEGA';
        $msg = "{$label} ({$meeting->modeLabel()}) berhasil didaftarkan dengan target: " . ($targetType === 'All' ? 'Seluruh Pegawai' : 'Undangan Terbatas');
        if ($meeting->redeem_code) {
            $msg .= ' • Redeem Code: ' . $meeting->formattedRedeemCode();
        }

        if ($request->boolean('open_qr')) {
            return redirect()->route('admin.meetings.qr', $meeting->id)->with('success', $msg);
        }

        return back()->with('success', $msg)->with('created_meeting_id', $meeting->id);
    }

    /**
     * Duplikat cepat kegiatan (Apel/Upacara/Rapat) untuk hari ini dengan 1 klik.
     */
    public function duplicateForToday(Request $request, $id)
    {
        $user = auth()->user();
        if (!$this->isCommitteeUser($user)) {
            abort(403, 'Hanya panitia/operator yang dapat menduplikasi kegiatan.');
        }

        $source = Meeting::findOrFail($id);
        $request->validate([
            'date' => 'nullable|date',
        ]);

        Carbon::setLocale('id');
        $targetDate = $request->filled('date')
            ? Carbon::parse($request->input('date'), 'Asia/Makassar')
            : now('Asia/Makassar');
        $dateStr = $targetDate->toDateString();
        $dateLabel = $targetDate->translatedFormat('l, d F Y');

        $baseTitle = trim((string) $source->title);
        if (str_contains($baseTitle, ' - ')) {
            $prefix = trim((string) preg_replace('/\s+-\s+[^-]+$/', '', $baseTitle));
            $newTitle = $prefix !== '' ? "{$prefix} - {$dateLabel}" : $baseTitle;
        } else {
            $newTitle = "{$baseTitle} - {$dateLabel}";
        }

        $supportsRedeem = $source->supportsRedeemCode();
        $newMeeting = Meeting::create([
            'title' => $newTitle,
            'category' => $source->category ?: Meeting::CATEGORY_RAPAT,
            'target_type' => $source->target_type ?: 'All',
            'mode' => $source->mode ?: Meeting::MODE_LURING,
            'date' => $dateStr,
            'start_time' => $source->start_time,
            'open_time' => $source->open_time,
            'close_time' => $source->close_time,
            'location_name' => $source->location_name,
            'meeting_link' => $supportsRedeem ? $source->meeting_link : null,
            'agenda' => $source->agenda,
            'gps_lat' => $source->gps_lat,
            'gps_lng' => $source->gps_lng,
            'geofence_radius' => $source->geofence_radius ?: 150,
            'current_qr_token' => \Str::random(32),
            'redeem_code' => $supportsRedeem ? Meeting::generateUniqueRedeemCode() : null,
            'redeem_expires_at' => null,
            'created_by' => $user->id,
            'is_active' => true,
        ]);

        $invitedIds = [];
        if (strtolower((string) $newMeeting->target_type) === 'specific') {
            $invitedIds = MeetingParticipant::where('meeting_id', $source->id)->pluck('user_id')->all();
            foreach ($invitedIds as $uid) {
                MeetingParticipant::create([
                    'meeting_id' => $newMeeting->id,
                    'user_id' => $uid,
                    'status' => 'Undangan',
                    'is_mandatory' => true,
                ]);
            }
        }

        try {
            (new \App\Services\NotificationService())->notifyMeetingInvitation($newMeeting, $invitedIds);
        } catch (\Throwable $e) {}

        $msg = "{$newMeeting->categoryLabel()} \"{$newMeeting->title}\" berhasil dibuat dari duplikasi.";
        if ($newMeeting->redeem_code) {
            $msg .= ' • Redeem Code: ' . $newMeeting->formattedRedeemCode();
        }

        if ($request->boolean('open_qr')) {
            return redirect()->route('admin.meetings.qr', $newMeeting->id)->with('success', $msg);
        }

        return back()->with('success', $msg)->with('created_meeting_id', $newMeeting->id);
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

        $request->validate([
            'category' => 'nullable|in:rapat,apel,upacara',
            'mode' => 'nullable|in:luring,daring,hybrid',
            'meeting_link' => 'nullable|url|max:500',
            'target_type' => 'nullable|in:All,Specific',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $data = $request->only([
            'title',
            'category',
            'date',
            'start_time',
            'open_time',
            'close_time',
            'location_name',
            'meeting_link',
            'agenda',
            'geofence_radius',
            'target_type',
            'is_active',
        ]);
        if (empty($data['category'])) {
            unset($data['category']);
        }

        $newMode = strtolower((string) ($request->input('mode') ?: ($meeting->mode ?: Meeting::MODE_LURING)));
        $data['mode'] = $newMode;

        if ($newMode === Meeting::MODE_DARING) {
            if (empty(trim((string) ($data['location_name'] ?? '')))) {
                $data['location_name'] = 'Daring (Online)';
            }
            $data['gps_lat'] = null;
            $data['gps_lng'] = null;
        } else {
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
        }

        if (in_array($newMode, [Meeting::MODE_DARING, Meeting::MODE_HYBRID], true)) {
            if (!$meeting->redeem_code) {
                $data['redeem_code'] = Meeting::generateUniqueRedeemCode();
            }
        } else {
            // Mode luring tidak menggunakan redeem code maupun link daring
            $data['redeem_code'] = null;
            $data['redeem_expires_at'] = null;
            $data['meeting_link'] = null;
        }

        if (array_key_exists('geofence_radius', $data) && empty($data['geofence_radius'])) {
            $data['geofence_radius'] = 100;
        }

        $meeting->update($data);

        // Sinkronisasi daftar undangan peserta jika dikirim dari form edit
        if ($request->boolean('sync_participants') && ($data['target_type'] ?? null) === 'Specific') {
            $selectedIds = collect($request->input('user_ids', []))
                ->map(fn ($uid) => (int) $uid)
                ->unique()
                ->values()
                ->all();

            $existingParticipants = MeetingParticipant::where('meeting_id', $meeting->id)
                ->get()
                ->keyBy('user_id');
            $loggedUserIds = MeetingLog::where('meeting_id', $meeting->id)
                ->pluck('user_id')
                ->map(fn ($uid) => (int) $uid)
                ->all();

            $newlyAddedIds = [];
            foreach ($selectedIds as $uid) {
                if (!$existingParticipants->has($uid)) {
                    MeetingParticipant::create([
                        'meeting_id' => $meeting->id,
                        'user_id' => $uid,
                        'status' => 'Undangan',
                        'is_mandatory' => true,
                    ]);
                    $newlyAddedIds[] = $uid;
                }
            }

            // Hapus undangan lama yang tidak dicentang, namun lindungi peserta yang sudah hadir / punya status persetujuan
            foreach ($existingParticipants as $uid => $participant) {
                $uidInt = (int) $uid;
                $isUnattendedInvitation = $participant->status === 'Undangan'
                    && ($participant->approval_status ?? 'none') === 'none'
                    && !in_array($uidInt, $loggedUserIds, true);

                if ($isUnattendedInvitation && !in_array($uidInt, $selectedIds, true)) {
                    $participant->delete();
                }
            }

            if (!empty($newlyAddedIds)) {
                try {
                    (new \App\Services\NotificationService())->notifyMeetingInvitation($meeting, $newlyAddedIds);
                } catch (\Throwable $e) {}
            }
        }

        return back()->with('success', 'Data diperbarui.');
    }

    public function downloadAttendance($id)
    {
        $meeting = Meeting::with(['logs.user', 'participants.user', 'participants.submitter', 'participants.approver'])->findOrFail($id);
        $allUsers = \App\Models\User::where('is_active', true)->orderBy('name', 'asc')->get();
        $summary = $this->buildMeetingAttendanceSummary($meeting, $allUsers);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.meeting_attendance', compact('meeting', 'summary'));
        $prefix = match (strtolower((string) ($meeting->category ?? 'rapat'))) {
            Meeting::CATEGORY_APEL => 'Daftar_Hadir_Apel_',
            Meeting::CATEGORY_UPACARA => 'Daftar_Hadir_Upacara_',
            default => 'Daftar_Hadir_',
        };
        return $pdf->download($prefix . $meeting->id . '.pdf');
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
     * Hapus kegiatan (rapat / apel / upacara) beserta log dan daftar pesertanya.
     */
    public function destroy($id)
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'Admin') {
            abort(403, 'Hanya Admin yang dapat menghapus kegiatan.');
        }

        $meeting = Meeting::findOrFail($id);
        $title = $meeting->title;
        $label = $meeting->isApelOrUpacara() ? $meeting->categoryLabel() : 'Kegiatan';

        $meeting->logs()->delete();
        $meeting->participants()->delete();
        $meeting->delete();

        return back()->with('success', "{$label} \"{$title}\" berhasil dihapus.");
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
