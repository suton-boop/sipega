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

            return back()->with('success', "Status peserta berhasil disetujui menjadi '{$finalStatus}'.");
        }

        $participant->update([
            'approval_status' => 'rejected',
            'approved_by' => $user->id,
            'approved_at' => $now,
            'approval_note' => $request->input('approval_note') ?: 'Ditolak pimpinan — silakan tinjau ulang',
        ]);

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
            'radius' => $meeting->geofence_radius ?? 50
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
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
            'device_id' => 'required'
        ]);

        $user = auth()->user();
        if ($user->device_id && $user->device_id !== $request->device_id) {
            return response()->json(['success' => false, 'message' => 'SIPEGA: Akun terdaftar di perangkat lain.'], 403);
        }
        
        if (!$user->device_id) $user->update(['device_id' => $request->device_id]);

        $meeting = Meeting::findOrFail($request->meeting_id);
        
        // Validasi Jam Buka/Tutup
        $nowTime = now()->format('H:i:s');
        if ($meeting->open_time && $nowTime < $meeting->open_time) {
            return response()->json(['success' => false, 'message' => "Presensi SIPEGA belum dibuka."], 403);
        }
        if ($meeting->close_time && $nowTime > $meeting->close_time) {
            return response()->json(['success' => false, 'message' => "Presensi SIPEGA sudah ditutup."], 403);
        }

        if ($meeting->current_qr_token !== $request->token) {
            return response()->json(['success' => false, 'message' => 'QR Code kedaluwarsa.'], 403);
        }

        // Geofence Check
        $distance = $this->calculateDistance($meeting->gps_lat, $meeting->gps_lng, $request->lat, $request->lng);
        if ($distance > ($meeting->geofence_radius ?? 100)) {
            return response()->json(['success' => false, 'message' => "Posisi terlalu jauh (" . round($distance, 1) . "m). SIPEGA melacak Anda berada " . round($distance - ($meeting->geofence_radius ?? 100), 1) . "m di luar area yang diizinkan."], 403);
        }

        // --- LOGIKA KEDISIPLINAN RAPAT SIPEGA ---
        $startTime = Carbon::parse($meeting->date . ' ' . $meeting->start_time);
        $checkInTime = now();
        $diffMinutes = $startTime->diffInMinutes($checkInTime, false); // Positif jika terlambat
        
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
                'check_in_lat' => $request->lat,
                'check_in_lng' => $request->lng,
                'is_valid' => true
            ]
        );

        // Update Tabel Peserta Rapat (Jika ada di daftar undangan)
        MeetingParticipant::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'status' => 'Hadir',
                'discipline_score' => $disciplineScore,
                'remark' => $diffMinutes > 0 ? "Terlambat {$diffMinutes} Menit" : "Tepat Waktu"
            ]
        );

        return response()->json(['success' => true, 'message' => "Presensi SIPEGA Berhasil. Skor Disiplin: {$disciplineScore}."]);
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000;
        $latFrom = deg2rad($lat1); $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2); $lonTo = deg2rad($lon2);
        $angle = 2 * asin(sqrt(pow(sin(($latTo - $latFrom) / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin(($lonTo - $lonFrom) / 2), 2)));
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

        $meeting = Meeting::create([
            'title' => $request->title,
            'target_type' => $request->target_type,
            'date' => $request->date,
            'start_time' => $request->start_time,
            'location_name' => $request->location_name,
            'agenda' => $request->agenda,
            'gps_lat' => $request->lat,
            'gps_lng' => $request->lng,
            'open_time' => $request->open_time,
            'close_time' => $request->close_time,
            'geofence_radius' => $request->geofence_radius ?? 100,
            'created_by' => auth()->id()
        ]);

        // Logika Pendaftaran Peserta (Invitations)
        if ($request->target_type === 'Specific' && $request->has('user_ids')) {
            foreach ($request->user_ids as $userId) {
                MeetingParticipant::create([
                    'meeting_id' => $meeting->id,
                    'user_id' => $userId,
                    'status' => 'Undangan',
                    'is_mandatory' => true
                ]);
            }
        }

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

        return back()->with('success', 'Peserta berhasil diundang ke rapat SIPEGA.');
    }

    public function update(Request $request, $id)
    {
        $meeting = Meeting::findOrFail($id);
        $meeting->update($request->all());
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
        $qrData = json_encode(['id' => $meeting->id, 'token' => $meeting->current_qr_token]);
        $qrCode = QrCode::size(500)->color(0, 51, 102)->format('svg')->generate($qrData);
        
        return view('admin.meetings.print_qr', compact('meeting', 'qrCode'));
    }
}
