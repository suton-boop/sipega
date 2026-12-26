<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Announcement;
use App\Models\AssignmentLetter;
use App\Models\AttendanceLog;
use App\Models\DailyAgenda;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MikPermit;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeApiController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user()->load('jobClass');
        $now = Carbon::now('Asia/Makassar');
        $today = $now->toDateString();
        $month = (int) $now->month;
        $year = (int) $now->year;

        $todayAttendance = AttendanceLog::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $monthlyLogs = AttendanceLog::where('user_id', $user->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get();

        $todayAgenda = DailyAgenda::withCount('items')
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $leaveBalance = null;
        try {
            $leaveBalance = LeaveBalance::getOrCreateForUser($user, $year);
        } catch (\Throwable $e) {
            $leaveBalance = null;
        }

        $pendingMikCount = 0;
        $pendingLeaveCount = 0;
        try {
            $pendingMikCount = $user->canApproveMik()
                ? MikPermit::pending()->count()
                : MikPermit::where('user_id', $user->id)->where('status', 'belum direspon')->count();
        } catch (\Throwable $e) {}

        try {
            $pendingLeaveCount = $user->isPimpinanOrAdmin()
                ? LeaveRequest::whereIn('status', ['pending', 'menunggu', 'submitted', 'verified'])->count()
                : LeaveRequest::where('user_id', $user->id)->whereIn('status', ['pending', 'menunggu', 'submitted', 'verified'])->count();
        } catch (\Throwable $e) {}

        $announcements = collect();
        try {
            Announcement::ensureTableExists();
            $announcements = Announcement::with('creator:id,name')
                ->where('is_active', true)
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->take(5)
                ->get()
                ->map(fn ($a) => $this->formatAnnouncement($a));
        } catch (\Throwable $e) {}

        return response()->json([
            'date' => $today,
            'period_label' => $now->locale('id')->translatedFormat('F Y'),
            'user' => new UserResource($user),
            'summary' => [
                'attendance_today' => $todayAttendance ? [
                    'date' => optional($todayAttendance->date)->format('Y-m-d'),
                    'check_in' => $todayAttendance->check_in,
                    'check_out' => $todayAttendance->check_out,
                    'status' => $todayAttendance->status,
                    'tl_minutes' => (int) ($todayAttendance->tl_minutes ?? 0),
                    'psw_minutes' => (int) ($todayAttendance->psw_minutes ?? 0),
                ] : null,
                'attendance_month' => [
                    'total_logs' => $monthlyLogs->count(),
                    'total_tl_minutes' => (int) $monthlyLogs->sum('tl_minutes'),
                    'total_psw_minutes' => (int) $monthlyLogs->sum('psw_minutes'),
                ],
                'agenda_today' => [
                    'exists' => (bool) $todayAgenda,
                    'status' => $todayAgenda?->status,
                    'items_count' => (int) ($todayAgenda?->items_count ?? 0),
                    'realization_submitted' => (bool) $todayAgenda?->realization_submitted_at,
                ],
                'leave_balance' => $leaveBalance ? [
                    'year' => (int) $leaveBalance->year,
                    'remaining_quota' => (int) $leaveBalance->remaining_quota,
                    'remaining_n1' => (int) $leaveBalance->remaining_n1,
                    'remaining_n2' => (int) $leaveBalance->remaining_n2,
                    'used_quota' => (int) $leaveBalance->used_quota,
                ] : null,
                'pending_mik' => $pendingMikCount,
                'pending_leaves' => $pendingLeaveCount,
                'rhk_count' => $user->rhks()->count(),
            ],
            'announcements' => $announcements,
            'menus' => [
                'home' => Setting::isMenuEnabled('menu_home'),
                'arsip' => Setting::isMenuEnabled('menu_arsip'),
                'kinerja' => Setting::isMenuEnabled('menu_kinerja'),
                'presensi' => Setting::isMenuEnabled('menu_presensi'),
                'kedinasan' => Setting::isMenuEnabled('menu_presensi_kedinasan'),
                'tools' => Setting::isMenuEnabled('menu_tools_digital'),
                'mik' => Setting::isMenuEnabled('menu_mik'),
                'cuti' => Setting::isMenuEnabled('menu_cuti'),
            ],
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $request->user();
        $category = $request->input('category', 'all');
        $items = collect();

        // Cuti
        try {
            if ($user->isPimpinanOrAdmin()) {
                $pendingLeaves = LeaveRequest::whereIn('status', ['pending', 'menunggu', 'submitted', 'verified'])
                    ->latest()->take(10)->get();
                foreach ($pendingLeaves as $leave) {
                    $items->push([
                        'category' => 'cuti',
                        'type' => 'approval_required',
                        'ref_id' => $leave->id,
                        'badge' => 'Persetujuan Cuti',
                        'title' => "Pengajuan Cuti: {$leave->employee_name}",
                        'description' => ($leave->leave_type_label ?? $leave->leave_type) . ' (' . optional($leave->start_date)->format('d M Y') . ' - ' . optional($leave->end_date)->format('d M Y') . ')',
                        'timestamp' => optional($leave->created_at)->toIso8601String(),
                    ]);
                }
            }

            $myLeaves = LeaveRequest::where('user_id', $user->id)->latest()->take(5)->get();
            foreach ($myLeaves as $leave) {
                $items->push([
                    'category' => 'cuti',
                    'type' => 'status',
                    'ref_id' => $leave->id,
                    'badge' => 'Status Cuti',
                    'title' => 'Permohonan Cuti ' . strtoupper((string) $leave->status),
                    'description' => ($leave->leave_type_label ?? $leave->leave_type) . ' • ' . ($leave->reason ?: '-'),
                    'timestamp' => optional($leave->updated_at ?? $leave->created_at)->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {}

        // MiK
        try {
            if ($user->canApproveMik()) {
                $pendingMiks = MikPermit::pending()->latest()->take(10)->get();
                foreach ($pendingMiks as $mik) {
                    $items->push([
                        'category' => 'mik',
                        'type' => 'approval_required',
                        'ref_id' => $mik->id,
                        'badge' => 'Persetujuan MiK',
                        'title' => "Izin Keluar ({$mik->type}): {$mik->employee_name}",
                        'description' => "Tujuan: " . ($mik->destination ?: '-') . " • Keluar {$mik->formatted_out_time}",
                        'timestamp' => optional($mik->created_at)->toIso8601String(),
                    ]);
                }
            }

            $myMiks = MikPermit::where('user_id', $user->id)->latest()->take(5)->get();
            foreach ($myMiks as $mik) {
                $items->push([
                    'category' => 'mik',
                    'type' => 'status',
                    'ref_id' => $mik->id,
                    'badge' => 'MiK Anda',
                    'title' => 'Izin ' . ucfirst((string) $mik->type) . ' - ' . ucfirst((string) $mik->status),
                    'description' => ($mik->destination ?: '-') . ' • ' . optional($mik->date)->format('d M Y'),
                    'timestamp' => optional($mik->updated_at ?? $mik->created_at)->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {}

        // Surat Tugas & SK
        try {
            $myLetters = $user->letters()->regular()->latest('letters.created_at')->take(5)->get();
            foreach ($myLetters as $letter) {
                $items->push([
                    'category' => 'surat',
                    'type' => 'letter',
                    'ref_id' => $letter->id,
                    'badge' => $letter->type ?: 'Surat',
                    'title' => $letter->title ?: ('Surat Nomor ' . ($letter->number ?: '-')),
                    'description' => 'No: ' . ($letter->number ?: 'Draft') . ' • Status: ' . ($letter->status ?: '-'),
                    'timestamp' => optional($letter->created_at)->toIso8601String(),
                ]);
            }

            $myAssignments = AssignmentLetter::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
                ->latest()->take(5)->get();
            foreach ($myAssignments as $assignment) {
                $items->push([
                    'category' => 'surat',
                    'type' => 'assignment',
                    'ref_id' => $assignment->id,
                    'badge' => 'Surat Tugas',
                    'title' => $assignment->title ?: ('ST ' . ($assignment->letter_number ?: '-')),
                    'description' => 'No: ' . ($assignment->letter_number ?: '-') . ' • ' . ($assignment->location ?: '-'),
                    'timestamp' => optional($assignment->created_at)->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {}

        // Rapat
        try {
            $invitedIds = MeetingParticipant::where('user_id', $user->id)->pluck('meeting_id');
            $meetings = Meeting::where(function ($query) use ($invitedIds) {
                $query->whereIn('id', $invitedIds)->orWhere('target_type', 'All');
            })
                ->whereDate('date', '>=', Carbon::today('Asia/Makassar')->toDateString())
                ->orderBy('date')
                ->take(5)
                ->get();

            foreach ($meetings as $meeting) {
                $items->push([
                    'category' => 'rapat',
                    'type' => 'meeting',
                    'ref_id' => $meeting->id,
                    'badge' => 'Rapat / Kegiatan',
                    'title' => $meeting->title,
                    'description' => ($meeting->location_name ?: '-') . ' • ' . $meeting->date . ' ' . substr((string) $meeting->start_time, 0, 5),
                    'timestamp' => optional($meeting->created_at)->toIso8601String(),
                ]);
            }
        } catch (\Throwable $e) {}

        if ($category && $category !== 'all') {
            $items = $items->where('category', $category)->values();
        } else {
            $items = $items->sortByDesc('timestamp')->values();
        }

        return response()->json([
            'category' => $category,
            'count' => $items->count(),
            'data' => $items->values(),
        ]);
    }

    public function announcements(Request $request)
    {
        Announcement::ensureTableExists();

        $query = Announcement::with('creator:id,name')->where('is_active', true);

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $announcements = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $announcements->getCollection()->map(fn ($a) => $this->formatAnnouncement($a))->values(),
            'meta' => [
                'current_page' => $announcements->currentPage(),
                'last_page' => $announcements->lastPage(),
                'per_page' => $announcements->perPage(),
                'total' => $announcements->total(),
            ],
        ]);
    }

    public function storeAnnouncement(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            return response()->json(['message' => 'Tidak memiliki hak akses membuat pengumuman.'], 403);
        }

        Announcement::ensureTableExists();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'nullable|string|max:50',
            'is_pinned' => 'nullable|boolean',
        ]);

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'] ?? 'umum',
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'is_active' => true,
            'published_at' => now(),
            'created_by' => $user->id,
        ]);

        return response()->json([
            'message' => 'Pengumuman berhasil diterbitkan.',
            'data' => $this->formatAnnouncement($announcement->load('creator:id,name')),
        ], 201);
    }

    public function destroyAnnouncement(Request $request, $id)
    {
        $user = $request->user();
        if (! in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            return response()->json(['message' => 'Tidak memiliki hak akses menghapus pengumuman.'], 403);
        }

        Announcement::ensureTableExists();

        $announcement = Announcement::findOrFail($id);
        $announcement->delete();

        return response()->json(['message' => 'Pengumuman berhasil dihapus.']);
    }

    protected function formatAnnouncement(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'content' => $a->content,
            'category' => $a->category,
            'is_pinned' => (bool) $a->is_pinned,
            'published_at' => optional($a->published_at ?? $a->created_at)->toIso8601String(),
            'creator_name' => $a->creator?->name,
        ];
    }
}
