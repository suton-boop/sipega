<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MeetingController;
use App\Models\AttendanceLog;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MeetingParticipant;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiApiController extends Controller
{
    public function daily(Request $request)
    {
        $date = $request->input('date', Carbon::today('Asia/Makassar')->toDateString());

        $log = AttendanceLog::where('user_id', $request->user()->id)
            ->whereDate('date', $date)
            ->first();

        return response()->json([
            'date' => $date,
            'data' => $log ? [
                'id' => $log->id,
                'date' => optional($log->date)->format('Y-m-d'),
                'check_in' => $log->check_in,
                'check_out' => $log->check_out,
                'tl_minutes' => (int) ($log->tl_minutes ?? 0),
                'psw_minutes' => (int) ($log->psw_minutes ?? 0),
                'status' => $log->status,
                'notes' => $log->notes,
                'approval_status' => $log->approval_status,
                'source' => $log->source,
            ] : null,
        ]);
    }

    public function logs(Request $request)
    {
        $now = Carbon::now('Asia/Makassar');
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        $logs = AttendanceLog::where('user_id', $request->user()->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderByDesc('date')
            ->paginate((int) $request->input('per_page', 31));

        return response()->json([
            'month' => $month,
            'year' => $year,
            'data' => $logs->getCollection()->map(fn ($log) => [
                'id' => $log->id,
                'date' => optional($log->date)->format('Y-m-d'),
                'check_in' => $log->check_in,
                'check_out' => $log->check_out,
                'tl_minutes' => (int) ($log->tl_minutes ?? 0),
                'psw_minutes' => (int) ($log->psw_minutes ?? 0),
                'status' => $log->status,
                'notes' => $log->notes,
                'approval_status' => $log->approval_status,
                'source' => $log->source,
            ])->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function meetings(Request $request)
    {
        $user = $request->user();

        if (in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            $availableMeetings = Meeting::latest('date')->take(30)->get();
        } else {
            $invitedMeetingIds = MeetingParticipant::where('user_id', $user->id)->pluck('meeting_id');
            $availableMeetings = Meeting::where(function ($q) use ($invitedMeetingIds) {
                $q->whereIn('id', $invitedMeetingIds)->orWhere('target_type', 'All');
            })->latest('date')->take(30)->get();
        }

        $myLogs = MeetingLog::with('meeting:id,title,date,start_time,location_name')
            ->where('user_id', $user->id)
            ->latest()
            ->take(30)
            ->get();

        return response()->json([
            'available_meetings' => $availableMeetings->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->title,
                'date' => $m->date,
                'start_time' => $m->start_time,
                'open_time' => $m->open_time,
                'close_time' => $m->close_time,
                'mode' => $m->mode ?? 'luring',
                'supports_redeem_code' => $m->supportsRedeemCode(),
                'redeem_expires_at' => $m->redeem_expires_at?->toIso8601String(),
                'location_name' => $m->location_name,
                'meeting_link' => $m->meeting_link,
                'gps_lat' => $m->gps_lat,
                'gps_lng' => $m->gps_lng,
                'geofence_radius' => $m->geofence_radius,
                'target_type' => $m->target_type,
                'is_active' => (bool) $m->is_active,
            ])->values(),
            'my_meeting_logs' => $myLogs,
        ]);
    }

    public function checkInMeeting(Request $request)
    {
        return app(MeetingController::class)->checkIn($request);
    }

    public function redeemMeetingCode(Request $request)
    {
        return app(MeetingController::class)->redeemCode($request);
    }

    public function summary(Request $request)
    {
        $now = Carbon::now('Asia/Makassar');
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        $logs = AttendanceLog::where('user_id', $request->user()->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get();

        $byStatus = $logs->groupBy(fn ($log) => strtolower(trim((string) ($log->status ?: 'unknown'))))
            ->map(fn ($group) => $group->count())
            ->toArray();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'summary' => [
                'total_records' => $logs->count(),
                'total_tl_minutes' => (int) $logs->sum('tl_minutes'),
                'total_psw_minutes' => (int) $logs->sum('psw_minutes'),
                'late_days' => $logs->where('tl_minutes', '>', 0)->count(),
                'early_leave_days' => $logs->where('psw_minutes', '>', 0)->count(),
                'by_status' => $byStatus,
            ],
        ]);
    }
}
