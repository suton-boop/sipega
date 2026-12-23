<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyAgenda;
use App\Models\DailyAgendaItem;
use App\Models\EmployeeSchedule;
use App\Models\UserRhk;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KinerjaApiController extends Controller
{
    public function rhks(Request $request)
    {
        $rhks = UserRhk::where('user_id', $request->user()->id)
            ->orderByDesc('year')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $rhks]);
    }

    public function storeRhk(Request $request)
    {
        $validated = $request->validate([
            'rhk_desc' => 'required|string|max:1000',
            'classification' => 'nullable|string|max:100',
            'target_quarter' => 'nullable|string|max:50',
            'year' => 'nullable|integer|min:2020|max:2100',
        ]);

        $rhk = UserRhk::create([
            'user_id' => $request->user()->id,
            'rhk_desc' => $validated['rhk_desc'],
            'classification' => $validated['classification'] ?? 'Utama',
            'target_quarter' => $validated['target_quarter'] ?? null,
            'year' => $validated['year'] ?? (int) Carbon::now('Asia/Makassar')->year,
        ]);

        return response()->json([
            'message' => 'RHK berhasil ditambahkan.',
            'data' => $rhk,
        ], 201);
    }

    public function destroyRhk(Request $request, $id)
    {
        $rhk = UserRhk::where('user_id', $request->user()->id)->findOrFail($id);
        $rhk->delete();

        return response()->json(['message' => 'RHK berhasil dihapus.']);
    }

    public function agenda(Request $request)
    {
        $date = $request->input('date', Carbon::today('Asia/Makassar')->toDateString());

        $agenda = DailyAgenda::with(['items.attachments'])
            ->where('user_id', $request->user()->id)
            ->whereDate('date', $date)
            ->first();

        return response()->json([
            'date' => $date,
            'data' => $agenda,
        ]);
    }

    public function storeAgendaItem(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'plan_description' => 'required|string|max:2000',
            'rhk_text' => 'nullable|string|max:1000',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'realization_notes' => 'nullable|string|max:2000',
            'proof_text' => 'nullable|string|max:1000',
            'drive_link' => 'nullable|url|max:1000',
        ]);

        $user = $request->user();
        $agenda = DailyAgenda::firstOrCreate(
            ['user_id' => $user->id, 'date' => $validated['date']],
            ['status' => 'Draft']
        );

        $item = DailyAgendaItem::create([
            'daily_agenda_id' => $agenda->id,
            'plan_description' => $validated['plan_description'],
            'rhk_text' => $validated['rhk_text'] ?? null,
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'realization_notes' => $validated['realization_notes'] ?? null,
            'proof_text' => $validated['proof_text'] ?? null,
            'drive_link' => $validated['drive_link'] ?? null,
            'status' => 'Pending',
        ]);

        return response()->json([
            'message' => 'Item agenda berhasil ditambahkan.',
            'data' => $item,
        ], 201);
    }

    public function updateAgendaItem(Request $request, $id)
    {
        $item = DailyAgendaItem::with('dailyAgenda')->findOrFail($id);
        if (! $item->dailyAgenda || $item->dailyAgenda->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'plan_description' => 'sometimes|required|string|max:2000',
            'rhk_text' => 'nullable|string|max:1000',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'realization_notes' => 'nullable|string|max:2000',
            'proof_text' => 'nullable|string|max:1000',
            'drive_link' => 'nullable|url|max:1000',
            'status' => 'nullable|string|max:50',
        ]);

        $item->update($validated);

        if (! empty($validated['realization_notes']) && ! $item->dailyAgenda->realization_submitted_at) {
            $item->dailyAgenda->update(['realization_submitted_at' => now()]);
        }

        return response()->json([
            'message' => 'Item agenda berhasil diperbarui.',
            'data' => $item->fresh('attachments'),
        ]);
    }

    public function destroyAgendaItem(Request $request, $id)
    {
        $item = DailyAgendaItem::with('dailyAgenda')->findOrFail($id);
        if (! $item->dailyAgenda || $item->dailyAgenda->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $item->delete();

        return response()->json(['message' => 'Item agenda berhasil dihapus.']);
    }

    public function evidence(Request $request)
    {
        $now = Carbon::now('Asia/Makassar');
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        $items = DailyAgendaItem::with(['dailyAgenda:id,user_id,date,status', 'attachments'])
            ->whereHas('dailyAgenda', function ($q) use ($request, $month, $year) {
                $q->where('user_id', $request->user()->id)
                  ->whereYear('date', $year)
                  ->whereMonth('date', $month);
            })
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'count' => $items->count(),
            'data' => $items,
        ]);
    }

    public function schedules(Request $request)
    {
        $query = EmployeeSchedule::where('user_id', $request->user()->id);

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereYear('date', (int) $request->input('year'))
                  ->whereMonth('date', (int) $request->input('month'));
        }

        $schedules = $query->orderByDesc('date')->orderBy('start_time')->get();

        return response()->json(['data' => $schedules]);
    }

    public function storeSchedule(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'nullable|string|max:10',
            'location' => 'nullable|string|max:255',
            'remark' => 'nullable|string|max:1000',
        ]);

        $schedule = EmployeeSchedule::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'date' => $validated['date'],
            'start_time' => $validated['start_time'] ?? null,
            'location' => $validated['location'] ?? null,
            'remark' => $validated['remark'] ?? null,
        ]);

        return response()->json([
            'message' => 'Agenda individu berhasil ditambahkan.',
            'data' => $schedule,
        ], 201);
    }

    public function destroySchedule(Request $request, $id)
    {
        $schedule = EmployeeSchedule::where('user_id', $request->user()->id)->findOrFail($id);
        $schedule->delete();

        return response()->json(['message' => 'Agenda individu berhasil dihapus.']);
    }
}
