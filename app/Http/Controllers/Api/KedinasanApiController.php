<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\Letter;
use App\Models\TravelReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KedinasanApiController extends Controller
{
    public function dailyReport(Request $request)
    {
        $now = Carbon::now('Asia/Makassar');
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        $logs = AttendanceLog::where('user_id', $request->user()->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')
            ->get()
            ->map(fn ($log) => [
                'date' => optional($log->date)->format('Y-m-d'),
                'check_in' => $log->check_in,
                'check_out' => $log->check_out,
                'tl_minutes' => (int) ($log->tl_minutes ?? 0),
                'psw_minutes' => (int) ($log->psw_minutes ?? 0),
                'status' => $log->status,
                'notes' => $log->notes,
            ]);

        return response()->json([
            'month' => $month,
            'year' => $year,
            'total_days' => $logs->count(),
            'data' => $logs,
        ]);
    }

    public function letters(Request $request)
    {
        $user = $request->user();
        $privileged = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);

        $query = Letter::regular();
        if (! $privileged) {
            $query->where(function ($sub) use ($user) {
                $sub->where('created_by', $user->id)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('number', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $letters = $query->orderByDesc('date_start')->paginate((int) $request->input('per_page', 20));

        return response()->json([
            'data' => $letters->getCollection()->map(fn ($letter) => [
                'id' => $letter->id,
                'type' => $letter->type,
                'category' => $letter->category,
                'number' => $letter->number,
                'sk_number' => $letter->sk_number,
                'title' => $letter->title,
                'date_start' => optional($letter->date_start)->format('Y-m-d'),
                'date_end' => optional($letter->date_end)->format('Y-m-d'),
                'location' => $letter->location,
                'status' => $letter->status,
                'verify_url' => $letter->verification_token ? route('letters.verify_public', $letter->verification_token) : null,
            ])->values(),
            'meta' => [
                'current_page' => $letters->currentPage(),
                'last_page' => $letters->lastPage(),
                'per_page' => $letters->perPage(),
                'total' => $letters->total(),
            ],
        ]);
    }

    public function showLetter(Request $request, $id)
    {
        $user = $request->user();
        $privileged = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);

        $letter = Letter::regular()->with(['users:id,name,nip,position,golongan', 'externalParticipants'])->findOrFail($id);

        if (! $privileged && $letter->created_by !== $user->id && ! $letter->users->contains('id', $user->id)) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json([
            'data' => [
                'id' => $letter->id,
                'type' => $letter->type,
                'category' => $letter->category,
                'st_model' => $letter->st_model,
                'number' => $letter->number,
                'sk_number' => $letter->sk_number,
                'title' => $letter->title,
                'date_start' => optional($letter->date_start)->format('Y-m-d'),
                'date_end' => optional($letter->date_end)->format('Y-m-d'),
                'location' => $letter->location,
                'address' => $letter->address,
                'purpose' => $letter->purpose,
                'basis' => $letter->basis,
                'status' => $letter->status,
                'signatory_name' => $letter->signatory_name,
                'signatory_nip' => $letter->signatory_nip,
                'verify_url' => $letter->verification_token ? route('letters.verify_public', $letter->verification_token) : null,
                'participants' => $letter->users->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nip' => $u->nip,
                    'position' => $u->position,
                    'golongan' => $u->golongan,
                ])->values(),
                'external_participants' => $letter->externalParticipants,
            ],
        ]);
    }

    public function travelReports(Request $request)
    {
        $user = $request->user();
        $privileged = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);

        $query = TravelReport::query();
        if (! $privileged) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('st_number', 'like', "%{$q}%")
                    ->orWhere('activity_name', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $reports = $query->orderByDesc('start_date')->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $reports->items(),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    public function showTravelReport(Request $request, $id)
    {
        $report = TravelReport::with('letter:id,number,title')->findOrFail($id);
        $user = $request->user();

        if ($report->user_id !== $user->id && ! in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $report]);
    }

    public function storeTravelReport(Request $request)
    {
        $validated = $request->validate([
            'letter_id' => 'nullable|exists:letters,id',
            'st_number' => 'required|string|max:255',
            'st_date' => 'nullable|date',
            'activity_name' => 'required|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'date_range_text' => 'nullable|string|max:255',
            'location' => 'required|string',
            'purpose' => 'nullable|string',
            'target_audience' => 'nullable|string',
            'output' => 'nullable|string',
            'description' => 'required|string',
            'conclusion' => 'nullable|string',
            'signed_place' => 'nullable|string|max:100',
            'signed_date' => 'nullable|date',
            'photos.*' => 'nullable|image|max:10240',
        ]);

        $user = $request->user();
        $photosList = [];

        if ($request->hasFile('photos')) {
            $captions = $request->input('photo_captions', []);
            foreach ($request->file('photos') as $index => $photoFile) {
                if ($photoFile && $photoFile->isValid()) {
                    $photosList[] = [
                        'path' => $photoFile->store('travel_reports/photos', 'public'),
                        'caption' => $captions[$index] ?? '',
                    ];
                }
            }
        }

        $report = TravelReport::create([
            'user_id' => $user->id,
            'letter_id' => $validated['letter_id'] ?? null,
            'employee_name' => $request->input('employee_name', $user->name),
            'employee_nip' => $request->input('employee_nip', $user->nip),
            'employee_position' => $request->input('employee_position', $user->position),
            'st_number' => $validated['st_number'],
            'st_date' => $validated['st_date'] ?? null,
            'activity_name' => $validated['activity_name'],
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'date_range_text' => $validated['date_range_text'] ?? null,
            'location' => $validated['location'],
            'purpose' => $validated['purpose'] ?? null,
            'target_audience' => $validated['target_audience'] ?? null,
            'output' => $validated['output'] ?? null,
            'description' => $validated['description'],
            'conclusion' => $validated['conclusion'] ?? null,
            'signed_place' => $validated['signed_place'] ?? 'Samarinda',
            'signed_date' => $validated['signed_date'] ?? now()->toDateString(),
            'photos' => $photosList,
            'status' => 'submitted',
        ]);

        return response()->json([
            'message' => 'Laporan perjalanan dinas berhasil disimpan.',
            'data' => $report,
        ], 201);
    }

    public function destroyTravelReport(Request $request, $id)
    {
        $report = TravelReport::findOrFail($id);
        $user = $request->user();

        if ($report->user_id !== $user->id && ! in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $report->delete();

        return response()->json(['message' => 'Laporan perjalanan dinas berhasil dihapus.']);
    }
}
