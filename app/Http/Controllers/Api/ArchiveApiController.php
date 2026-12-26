<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssignmentLetter;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\PiketPublication;
use App\Models\TravelReport;
use App\Models\TukinCalculation;
use App\Models\User;
use Illuminate\Http\Request;

class ArchiveApiController extends Controller
{
    protected function isPrivileged(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])
            || $user->canManageTukin()
            || $user->hasRole('Ketua GM');
    }

    public function pribadi(Request $request)
    {
        $user = $request->user();

        $agendas = DailyAgenda::where('user_id', $user->id)
            ->whereNotNull('realization_submitted_at')
            ->orderByDesc('date')
            ->take(30)
            ->get(['id', 'date', 'status', 'leader_rating', 'realization_submitted_at']);

        $assignments = AssignmentLetter::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->orderByDesc('date')
            ->take(30)
            ->get(['id', 'letter_number', 'title', 'date', 'end_date', 'location', 'type']);

        $formalLetters = $user->letters()
            ->regular()
            ->orderByDesc('date_start')
            ->take(30)
            ->get(['letters.id', 'letters.type', 'letters.number', 'letters.title', 'letters.date_start', 'letters.date_end', 'letters.status', 'letters.verification_token']);

        $travelReports = TravelReport::where('user_id', $user->id)
            ->orderByDesc('start_date')
            ->take(20)
            ->get(['id', 'st_number', 'activity_name', 'start_date', 'end_date', 'location', 'status']);

        $leaves = LeaveRequest::where('user_id', $user->id)
            ->orderByDesc('start_date')
            ->take(20)
            ->get(['id', 'request_number', 'leave_type', 'start_date', 'end_date', 'duration_amount', 'duration_unit', 'status']);

        return response()->json([
            'agendas' => $agendas,
            'assignments' => $assignments,
            'formal_letters' => $formalLetters,
            'travel_reports' => $travelReports,
            'leaves' => $leaves,
        ]);
    }

    public function surat(Request $request)
    {
        $user = $request->user();
        $privileged = $this->isPrivileged($user);
        $q = trim((string) $request->input('q', ''));
        $type = $request->input('type');

        $lettersQuery = Letter::regular();
        if (! $privileged) {
            $lettersQuery->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            });
        }
        if ($type) {
            $lettersQuery->where('type', $type);
        }
        if ($q !== '') {
            $lettersQuery->where(function ($sub) use ($q) {
                $sub->where('number', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $letters = $lettersQuery->orderByDesc('date_start')->take(40)->get([
            'id', 'type', 'category', 'number', 'sk_number', 'title',
            'date_start', 'date_end', 'location', 'status', 'verification_token',
        ]);

        $assignmentsQuery = AssignmentLetter::query();
        if (! $privileged) {
            $assignmentsQuery->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            });
        }
        if ($q !== '') {
            $assignmentsQuery->where(function ($sub) use ($q) {
                $sub->where('letter_number', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $assignments = $assignmentsQuery->orderByDesc('date')->take(30)->get([
            'id', 'letter_number', 'title', 'date', 'end_date', 'location', 'type',
        ]);

        return response()->json([
            'letters' => $letters,
            'assignments' => $assignments,
        ]);
    }

    public function kepegawaian(Request $request)
    {
        $user = $request->user();
        $privileged = $this->isPrivileged($user);

        $skQuery = Letter::regular()->where('type', 'SK');
        if (! $privileged) {
            $skQuery->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            });
        }
        $skLetters = $skQuery->orderByDesc('date_start')->take(30)->get([
            'id', 'number', 'sk_number', 'title', 'date_start', 'status',
        ]);

        $leavesQuery = LeaveRequest::query();
        if (! $privileged) {
            $leavesQuery->where('user_id', $user->id);
        }
        $leaves = $leavesQuery->orderByDesc('start_date')->take(30)->get([
            'id', 'request_number', 'employee_name', 'leave_type', 'start_date', 'end_date', 'duration_amount', 'duration_unit', 'status',
        ]);

        $tukinPeriods = collect();
        try {
            $tukinPeriods = TukinCalculation::where('user_id', $user->id)
                ->orderByDesc('period')
                ->pluck('period')
                ->unique()
                ->values();
        } catch (\Throwable $e) {}

        return response()->json([
            'sk_letters' => $skLetters,
            'leaves' => $leaves,
            'tukin_periods' => $tukinPeriods,
        ]);
    }

    public function kedinasan(Request $request)
    {
        $user = $request->user();
        $privileged = $this->isPrivileged($user);

        $meetingsQuery = Meeting::query();
        if (! $privileged) {
            $meetingsQuery->where(function ($sub) use ($user) {
                $sub->where('target_type', 'All')
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id));
            });
        }
        $meetings = $meetingsQuery->orderByDesc('date')->take(30)->get([
            'id', 'title', 'date', 'start_time', 'location_name', 'target_type', 'is_active',
        ]);

        $publications = collect();
        try {
            $publications = PiketPublication::latest()->take(15)->get();
        } catch (\Throwable $e) {}

        return response()->json([
            'meetings' => $meetings,
            'piket_publications' => $publications,
        ]);
    }

    public function pencarian(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if ($q === '') {
            return response()->json([
                'query' => '',
                'results' => [
                    'letters' => [],
                    'assignments' => [],
                    'travel_reports' => [],
                    'meetings' => [],
                    'leaves' => [],
                ],
            ]);
        }

        $user = $request->user();
        $privileged = $this->isPrivileged($user);

        $letters = Letter::regular()->where(function ($sub) use ($q) {
            $sub->where('number', 'like', "%{$q}%")
                ->orWhere('title', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%");
        })
            ->when(! $privileged, fn ($query) => $query->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            }))
            ->latest('date_start')->take(15)->get(['id', 'type', 'number', 'title', 'date_start', 'status']);

        $assignments = AssignmentLetter::where(function ($sub) use ($q) {
            $sub->where('letter_number', 'like', "%{$q}%")
                ->orWhere('title', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%");
        })
            ->when(! $privileged, fn ($query) => $query->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            }))
            ->latest('date')->take(15)->get(['id', 'letter_number', 'title', 'date', 'location']);

        $travelReports = TravelReport::where(function ($sub) use ($q) {
            $sub->where('st_number', 'like', "%{$q}%")
                ->orWhere('activity_name', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%");
        })
            ->when(! $privileged, fn ($query) => $query->where('user_id', $user->id))
            ->latest('start_date')->take(15)->get(['id', 'st_number', 'activity_name', 'start_date', 'location', 'status']);

        $meetings = Meeting::where(function ($sub) use ($q) {
            $sub->where('title', 'like', "%{$q}%")
                ->orWhere('location_name', 'like', "%{$q}%");
        })
            ->latest('date')->take(15)->get(['id', 'title', 'date', 'location_name']);

        $leaves = LeaveRequest::where(function ($sub) use ($q) {
            $sub->where('request_number', 'like', "%{$q}%")
                ->orWhere('employee_name', 'like', "%{$q}%")
                ->orWhere('reason', 'like', "%{$q}%");
        })
            ->when(! $privileged, fn ($query) => $query->where('user_id', $user->id))
            ->latest('start_date')->take(15)->get(['id', 'request_number', 'employee_name', 'leave_type', 'start_date', 'status']);

        return response()->json([
            'query' => $q,
            'results' => [
                'letters' => $letters,
                'assignments' => $assignments,
                'travel_reports' => $travelReports,
                'meetings' => $meetings,
                'leaves' => $leaves,
            ],
        ]);
    }
}
