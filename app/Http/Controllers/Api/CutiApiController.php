<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CutiApiController extends Controller
{
    public function __construct(protected LeaveService $leaveService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $year = (int) $request->input('year', Carbon::now('Asia/Makassar')->year);
        $privileged = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);

        $query = LeaveRequest::query();
        if (! $privileged || $request->boolean('mine', true)) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('employee_name', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        $leaves = $query->latest()->paginate((int) $request->input('per_page', 15));
        $balance = LeaveBalance::getOrCreateForUser($user, $year);

        return response()->json([
            'balance' => $balance,
            'data' => $leaves->items(),
            'meta' => [
                'current_page' => $leaves->currentPage(),
                'last_page' => $leaves->lastPage(),
                'per_page' => $leaves->perPage(),
                'total' => $leaves->total(),
            ],
        ]);
    }

    public function show(Request $request, $id)
    {
        $leave = LeaveRequest::with(['user:id,name,nip,position', 'supervisor:id,name,nip', 'approver:id,name,nip'])->findOrFail($id);
        $user = $request->user();

        if ($leave->user_id !== $user->id
            && $leave->supervisor_id !== $user->id
            && $leave->approver_id !== $user->id
            && ! $user->isPimpinanOrAdmin()
            && $user->role !== 'Operator') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $leave]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'leave_type' => 'required|string',
            'duration_amount' => 'required|integer|min:1',
            'duration_unit' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'leave_address' => 'required|string',
            'phone_number' => 'required|string',
            'supervisor_id' => 'nullable|exists:users,id',
            'approver_id' => 'nullable|exists:users,id',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $user = $request->user();

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentType = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('leaves/attachments', 'public');
            $attachmentType = $file->getClientMimeType();
        }

        $params = $request->all();
        $params['has_attachment'] = ! empty($attachmentPath);
        $aiResult = $this->leaveService->verifyLeaveEligibility($user, $params, $request->file('attachment'));

        if (($aiResult['status'] ?? null) === 'Ditolak' && ! in_array($user->role, ['Admin', 'Kasubag'])) {
            return response()->json([
                'message' => 'Pengajuan tidak dapat diproses karena melanggar regulasi ASN.',
                'errors' => $aiResult['errors'] ?? [],
            ], 422);
        }

        $currentYear = (int) Carbon::parse($validated['start_date'])->year;
        $balance = LeaveBalance::getOrCreateForUser($user, $currentYear);
        $kepala = LeaveRequest::resolveKepalaUser();
        $employeePosition = $request->input('employee_position', $user->position ?? '-');

        $approver = ! empty($validated['approver_id'])
            ? User::find($validated['approver_id'])
            : $kepala;

        if (LeaveRequest::usesKepalaAsDirectSupervisor($employeePosition)) {
            $supervisor = $kepala ?? $approver;
        } elseif (! empty($validated['supervisor_id'])) {
            $supervisor = User::find($validated['supervisor_id']);
        } else {
            $supervisor = null;
        }

        $requestNumber = 'CUTI/' . date('Ymd') . '/' . str_pad(LeaveRequest::count() + 1, 4, '0', STR_PAD_LEFT);

        $leave = LeaveRequest::create([
            'user_id' => $user->id,
            'request_number' => $requestNumber,
            'request_date' => now()->toDateString(),
            'employee_name' => $user->name,
            'employee_nip' => $user->nip ?? '-',
            'employee_position' => $employeePosition,
            'employee_status' => $user->effective_status_kepegawaian,
            'work_duration' => $user->getMasaKerjaText($validated['start_date']),
            'work_unit' => $user->unit_kerja ?? 'BPMP Kalimantan Timur',
            'leave_type' => $validated['leave_type'],
            'reason' => $validated['reason'],
            'duration_amount' => $validated['duration_amount'],
            'duration_unit' => $validated['duration_unit'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'quota_n2' => $balance->remaining_n2,
            'year_n2' => (string) ($currentYear - 2),
            'quota_n1' => $balance->remaining_n1,
            'year_n1' => (string) ($currentYear - 1),
            'quota_n' => $balance->remaining_quota,
            'year_n' => (string) $currentYear,
            'note_cuti_besar' => $request->input('note_cuti_besar', '-'),
            'note_cuti_sakit' => $request->input('note_cuti_sakit', '-'),
            'note_cuti_melahirkan' => $request->input('note_cuti_melahirkan', '-'),
            'note_cuti_alasan_penting' => $request->input('note_cuti_alasan_penting', '-'),
            'note_cltn' => $request->input('note_cltn', '-'),
            'leave_address' => $validated['leave_address'],
            'phone_number' => $validated['phone_number'],
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'attachment_type' => $attachmentType,
            'supervisor_id' => $supervisor?->id,
            'supervisor_name' => $supervisor?->name,
            'supervisor_nip' => $supervisor?->nip,
            'supervisor_position' => $supervisor?->position,
            'approver_id' => $approver?->id,
            'approver_name' => $approver?->name,
            'approver_nip' => $approver?->nip,
            'approver_position' => $approver?->position,
            'status' => 'Menunggu',
            'ai_validation_status' => $aiResult['status'] ?? null,
            'ai_validation_summary' => $aiResult['summary'] ?? null,
            'ai_validation_details' => $aiResult,
        ]);

        return response()->json([
            'message' => 'Permohonan cuti berhasil diajukan.',
            'data' => $leave,
        ], 201);
    }

    public function balances(Request $request)
    {
        $user = $request->user();
        $year = (int) $request->input('year', Carbon::now('Asia/Makassar')->year);

        if ($request->input('scope') === 'satker') {
            if (! in_array($user->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
            $balances = LeaveBalance::with('user:id,name,nip,position')
                ->where('year', $year)
                ->get();

            return response()->json(['year' => $year, 'data' => $balances]);
        }

        return response()->json([
            'year' => $year,
            'data' => LeaveBalance::getOrCreateForUser($user, $year),
        ]);
    }

    public function approvals(Request $request)
    {
        $user = $request->user();
        $isManager = in_array($user->role, ['Admin', 'Kasubag', 'Pimpinan']);

        $query = LeaveRequest::query();
        if (! $isManager) {
            $query->where(function ($q) use ($user) {
                $q->where('supervisor_id', $user->id)
                  ->orWhere('approver_id', $user->id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $leaves = $query->latest()->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $leaves->items(),
            'meta' => [
                'current_page' => $leaves->currentPage(),
                'last_page' => $leaves->lastPage(),
                'per_page' => $leaves->perPage(),
                'total' => $leaves->total(),
            ],
        ]);
    }

    public function processApproval(Request $request, $id)
    {
        $validated = $request->validate([
            'action_type' => 'required|in:supervisor,approver',
            'decision' => 'required|in:DISETUJUI,PERUBAHAN,DITANGGUHKAN,TIDAK DISETUJUI',
            'notes' => 'nullable|string',
        ]);

        $leave = LeaveRequest::with('user')->findOrFail($id);
        $user = $request->user();

        if ($validated['action_type'] === 'supervisor') {
            $canAct = $leave->requires_kepala_supervisor
                ? in_array($user->role, ['Admin', 'Pimpinan'])
                : ($leave->supervisor_id === $user->id || in_array($user->role, ['Admin', 'Kasubag', 'Pimpinan']));

            if (! $canAct) {
                return response()->json(['message' => 'Anda bukan atasan langsung yang ditugaskan.'], 403);
            }

            $signatory = ($leave->requires_kepala_supervisor && $user->role === 'Admin')
                ? (LeaveRequest::resolveKepalaUser() ?? $user)
                : $user;

            $leave->supervisor_name = $signatory->name;
            $leave->supervisor_nip = $signatory->nip;
            $leave->supervisor_position = $signatory->position;
            $leave->supervisor_decision = $validated['decision'];
            $leave->supervisor_notes = $validated['notes'] ?? null;
            $leave->supervisor_action_at = now();
            $leave->status = $validated['decision'] === 'DISETUJUI'
                ? 'Disetujui Atasan'
                : ($validated['decision'] === 'TIDAK DISETUJUI' ? 'Tidak Disetujui' : $validated['decision']);
            $leave->save();

            return response()->json([
                'message' => 'Pertimbangan atasan langsung berhasil disimpan.',
                'data' => $leave->fresh(),
            ]);
        }

        if ($leave->approver_id !== $user->id && ! in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            return response()->json(['message' => 'Akses pejabat berwenang ditolak.'], 403);
        }

        $leave->approver_name = $user->name;
        $leave->approver_nip = $user->nip;
        $leave->approver_position = $user->position ?? 'Kepala BPMP Kalimantan Timur';
        $leave->approver_decision = $validated['decision'];
        $leave->approver_notes = $validated['notes'] ?? null;
        $leave->approver_action_at = now();

        if ($validated['decision'] === 'DISETUJUI') {
            $leave->status = 'Disetujui';
            $this->leaveService->deductBalanceOnApproval($leave);
        } elseif ($validated['decision'] === 'TIDAK DISETUJUI') {
            $leave->status = 'Ditolak';
        } else {
            $leave->status = $validated['decision'];
        }
        $leave->save();

        return response()->json([
            'message' => 'Keputusan pejabat berwenang berhasil ditetapkan.',
            'data' => $leave->fresh(),
        ]);
    }
}
