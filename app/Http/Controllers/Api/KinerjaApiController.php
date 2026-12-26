<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Controller;
use App\Models\DailyAgenda;
use App\Models\DailyAgendaAttachment;
use App\Models\DailyAgendaItem;
use App\Models\EmployeeSchedule;
use App\Models\Meeting;
use App\Models\UserRhk;
use App\Services\GoogleDriveService;
use App\Support\AgendaDocumentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class KinerjaApiController extends Controller
{
    public function rhks(Request $request)
    {
        $rhks = UserRhk::where('user_id', $request->user()->id)
            ->orderByDesc('year')
            ->orderBy('classification', 'desc')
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

        $classification = trim((string) ($validated['classification'] ?? 'Utama'));
        if ($classification === '') {
            $classification = 'Utama';
        }

        $targetQuarter = trim((string) ($validated['target_quarter'] ?? 'Semua'));
        if ($targetQuarter === '') {
            $targetQuarter = 'Semua';
        }

        $rhk = UserRhk::create([
            'user_id' => $request->user()->id,
            'rhk_desc' => trim($validated['rhk_desc']),
            'classification' => $classification,
            'target_quarter' => $targetQuarter,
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
        $user = $request->user();
        $date = $request->input('date', Carbon::today('Asia/Makassar')->toDateString());

        $agenda = DailyAgenda::with(['items.attachments'])
            ->where('user_id', $user->id)
            ->whereDate('date', $date)
            ->first();

        $userRhks = UserRhk::where('user_id', $user->id)
            ->orderByDesc('year')
            ->orderBy('classification', 'desc')
            ->orderBy('id')
            ->get();

        // Hitung skor kesiapan e-Kinerja (0 - 100%) persis seperti versi web
        $totalItems = $agenda ? $agenda->items->count() : 0;
        $readinessScore = 0;
        $readinessColor = 'Merah';
        $itemsReadiness = [];

        if ($totalItems > 0) {
            $sumScores = 0;
            foreach ($agenda->items as $item) {
                $itemScore = $this->calculateItemReadiness($item, $user->drive_folder_link);
                $itemsReadiness[$item->id] = $itemScore;
                $sumScores += $itemScore;
            }
            $readinessScore = (int) round($sumScores / $totalItems);
            if ($readinessScore >= 80) {
                $readinessColor = 'Hijau';
            } elseif ($readinessScore >= 50) {
                $readinessColor = 'Kuning';
            }
        }

        // Saran agenda terintegrasi (Mandiri, Surat Tugas Approved, Rapat Dinas)
        $mySchedules = [];
        try {
            $mySchedules = EmployeeSchedule::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->orderBy('start_time')
                ->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'type' => 'schedule',
                    'title' => $s->title,
                    'plan_description' => trim($s->title . ($s->location ? ' di ' . $s->location : '') . ($s->remark ? ' (' . $s->remark . ')' : '')),
                    'start_time' => $s->start_time ? substr((string) $s->start_time, 0, 5) : '08:00',
                    'end_time' => '10:00',
                    'location' => $s->location,
                    'remark' => $s->remark,
                ])->values();
        } catch (\Throwable $e) {
            Log::warning('Kinerja API schedules suggestion error: ' . $e->getMessage());
        }

        $dutyLetters = [];
        try {
            $dutyLetters = $user->letters()
                ->regular()
                ->where('status', 'Approved')
                ->where(function ($q) use ($date) {
                    $q->whereDate('date_start', '<=', $date)
                        ->where(function ($sq) use ($date) {
                            $sq->whereDate('date_end', '>=', $date)
                                ->orWhereNull('date_end');
                        });
                })
                ->get()
                ->map(fn ($dl) => [
                    'id' => $dl->id,
                    'type' => 'st',
                    'title' => $dl->title,
                    'number' => $dl->number,
                    'plan_description' => trim('Melaksanakan tugas dinas luar: ' . $dl->title . ($dl->location ? ' di ' . $dl->location : '') . ($dl->number ? ' sesuai ST No: ' . $dl->number : '')),
                    'start_time' => '08:00',
                    'end_time' => '16:00',
                    'location' => $dl->location,
                ])->values();
        } catch (\Throwable $e) {
            Log::warning('Kinerja API ST suggestion error: ' . $e->getMessage());
        }

        $meetings = [];
        try {
            $meetings = Meeting::whereDate('date', $date)
                ->where(function ($query) use ($user) {
                    $query->where('target_type', 'All')
                        ->orWhereHas('participants', function ($q) use ($user) {
                            $q->where('user_id', $user->id);
                        });
                })
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'type' => 'meeting',
                    'title' => $m->title,
                    'plan_description' => trim('Mengikuti rapat dinas: ' . $m->title . (($m->location_name ?: $m->location) ? ' di ' . ($m->location_name ?: $m->location) : '')),
                    'start_time' => $m->start_time ? substr((string) $m->start_time, 0, 5) : '09:00',
                    'end_time' => $m->end_time ? substr((string) $m->end_time, 0, 5) : '11:00',
                    'location' => $m->location_name ?: $m->location,
                ])->values();
        } catch (\Throwable $e) {
            Log::warning('Kinerja API meetings suggestion error: ' . $e->getMessage());
        }

        $driveConfigured = false;
        try {
            $driveConfigured = (new GoogleDriveService())->isConfigured();
        } catch (\Throwable $e) {
            $driveConfigured = false;
        }

        $agendaData = null;
        if ($agenda) {
            $agendaData = $agenda->toArray();
            $agendaData['items'] = $agenda->items
                ->map(fn ($it) => $this->formatAgendaItem($it, $date, $user->drive_folder_link))
                ->values();
        }

        return response()->json([
            'date' => $date,
            'data' => $agendaData,
            'readiness' => [
                'score' => $readinessScore,
                'color' => $readinessColor,
                'items' => (object) $itemsReadiness,
            ],
            'drive' => [
                'configured' => $driveConfigured,
                'folder_link' => $user->drive_folder_link,
            ],
            'rhks' => $userRhks,
            'suggestions' => [
                'schedules' => $mySchedules,
                'duty_letters' => $dutyLetters,
                'meetings' => $meetings,
            ],
        ]);
    }

    public function storeAgendaItem(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Makassar');

        // Normalisasi drive_link bila diketik tanpa skema https://
        $normalizedDriveLink = $this->normalizeDriveLink($request->input('drive_link'));
        if ($request->has('drive_link')) {
            $request->merge(['drive_link' => $normalizedDriveLink]);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'plan_description' => 'required|string|max:2000',
            'item_id' => 'nullable|integer',
            'rhk_text' => 'nullable|string|max:1000',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'realization_notes' => 'nullable|string|max:2000',
            'proof_text' => 'nullable|string|max:1000',
            'drive_link' => 'nullable|url|max:1000',
            'status' => 'nullable|string|max:50',
            'workflow_phase' => 'nullable|string|max:50',
            'evaluation_notes' => 'nullable|string|max:2000',
            'improvement_plan' => 'nullable|string|max:2000',
            'proof_file' => 'nullable|file|extensions:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'nullable|file|extensions:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
            'document_files' => 'nullable|array|max:' . AgendaDocumentService::MAX_FILES_PER_ITEM,
            'document_files.*' => 'nullable|file|extensions:pdf,doc,docx,xls,xlsx|max:' . AgendaDocumentService::MAX_FILE_KB,
            'attachment_links' => 'nullable|array|max:' . AgendaDocumentService::MAX_FILES_PER_ITEM,
            'attachment_links.*.url' => 'nullable|string|max:2048',
            'attachment_links.*.label' => 'nullable|string|max:200',
            'attachment_links_json' => 'nullable|string|max:10000',
            'merge_pdf_attachments' => 'nullable',
        ]);

        // Jika item_id dikirim, arahkan ke update seperti versi web
        if (! empty($validated['item_id'])) {
            return $this->updateAgendaItem($request, $validated['item_id']);
        }

        $docService = new AgendaDocumentService();
        $mergePdf = $this->parseBooleanFlag($request->input('merge_pdf_attachments'));
        [$photoFiles, $docFiles] = $this->extractUploadedFiles($request);

        try {
            $linkEntries = $this->extractAndValidateLinks($request, $docService);
            if (count($docFiles) + count($linkEntries) > AgendaDocumentService::MAX_FILES_PER_ITEM) {
                return response()->json([
                    'message' => 'Maksimal ' . AgendaDocumentService::MAX_FILES_PER_ITEM . ' lampiran (berkas/link) per kegiatan.',
                ], 422);
            }
            foreach ($docFiles as $docFile) {
                $docService->assertValidUploadedDocument($docFile);
            }
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // WAJIB isi activity_plan karena kolom di tabel daily_agendas NOT NULL tanpa default
        $agenda = DailyAgenda::firstOrCreate(
            ['user_id' => $user->id, 'date' => $validated['date']],
            [
                'activity_plan' => $validated['plan_description'],
                'submitted_at' => $now,
                'status' => 'Submitted',
            ]
        );

        [$photoPaths, $dbPath] = $this->storeWatermarkedPhotos($photoFiles, $user, $now);

        $itemStatus = $this->normalizeItemStatus(
            $validated['status'] ?? null,
            $validated['realization_notes'] ?? null
        );

        $item = DailyAgendaItem::create([
            'daily_agenda_id' => $agenda->id,
            'plan_description' => $validated['plan_description'],
            'rhk_text' => $validated['rhk_text'] ?? null,
            'start_time' => ! empty($validated['start_time']) ? $validated['start_time'] : '08:00',
            'end_time' => ! empty($validated['end_time']) ? $validated['end_time'] : '10:00',
            'realization_notes' => $validated['realization_notes'] ?? null,
            'proof_text' => $validated['proof_text'] ?? null,
            'proof_file_path' => $dbPath,
            'drive_link' => $validated['drive_link'] ?? $user->drive_folder_link,
            'workflow_phase' => $validated['workflow_phase'] ?? null,
            'evaluation_notes' => $validated['evaluation_notes'] ?? null,
            'improvement_plan' => $validated['improvement_plan'] ?? null,
            'status' => $itemStatus,
        ]);

        foreach ($docFiles as $docFile) {
            $docService->storeForItem($item, $user, $docFile, $mergePdf);
        }
        foreach ($linkEntries as $linkEntry) {
            $docService->storeLinkForItem($item, $user, $linkEntry['url'], $linkEntry['label']);
        }

        if ((! empty($validated['realization_notes']) || $itemStatus === 'completed') && ! $agenda->realization_submitted_at) {
            $agenda->update(['realization_submitted_at' => $now]);
        }

        // Otomatis hasilkan PDF bukti dukung & coba sinkronkan ke Google Drive bila Drive link manual tidak diisi
        if (empty($validated['drive_link'])) {
            $this->safeGenerateEvidencePdf($item, $photoPaths);
        }

        $fresh = $item->fresh(['attachments', 'dailyAgenda']);

        return response()->json([
            'message' => 'Item agenda berhasil ditambahkan.',
            'data' => $this->formatAgendaItem($fresh, $validated['date'], $user->drive_folder_link),
        ], 201);
    }

    public function updateAgendaItem(Request $request, $id)
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Makassar');

        $item = DailyAgendaItem::with(['dailyAgenda', 'attachments'])->findOrFail($id);
        if (! $item->dailyAgenda || (int) $item->dailyAgenda->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($request->has('drive_link')) {
            $request->merge(['drive_link' => $this->normalizeDriveLink($request->input('drive_link'))]);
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
            'workflow_phase' => 'nullable|string|max:50',
            'evaluation_notes' => 'nullable|string|max:2000',
            'improvement_plan' => 'nullable|string|max:2000',
            'proof_file' => 'nullable|file|extensions:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
            'proof_files' => 'nullable|array',
            'proof_files.*' => 'nullable|file|extensions:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:10240',
            'document_files' => 'nullable|array|max:' . AgendaDocumentService::MAX_FILES_PER_ITEM,
            'document_files.*' => 'nullable|file|extensions:pdf,doc,docx,xls,xlsx|max:' . AgendaDocumentService::MAX_FILE_KB,
            'attachment_links' => 'nullable|array|max:' . AgendaDocumentService::MAX_FILES_PER_ITEM,
            'attachment_links.*.url' => 'nullable|string|max:2048',
            'attachment_links.*.label' => 'nullable|string|max:200',
            'attachment_links_json' => 'nullable|string|max:10000',
            'merge_pdf_attachments' => 'nullable',
        ]);

        $docService = new AgendaDocumentService();
        $mergePdf = $this->parseBooleanFlag($request->input('merge_pdf_attachments'));
        [$photoFiles, $docFiles] = $this->extractUploadedFiles($request);

        try {
            $linkEntries = $this->extractAndValidateLinks($request, $docService);
            $existingCount = $item->attachments()->count();
            if ($existingCount + count($docFiles) + count($linkEntries) > AgendaDocumentService::MAX_FILES_PER_ITEM) {
                $remaining = max(0, AgendaDocumentService::MAX_FILES_PER_ITEM - $existingCount);
                return response()->json([
                    'message' => 'Maksimal ' . AgendaDocumentService::MAX_FILES_PER_ITEM . " lampiran (berkas/link) per kegiatan (tersisa {$remaining} slot).",
                ], 422);
            }
            foreach ($docFiles as $docFile) {
                $docService->assertValidUploadedDocument($docFile);
            }
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        [$photoPaths, $dbPath] = $this->storeWatermarkedPhotos($photoFiles, $user, $now);

        $updateData = [];
        foreach ([
            'plan_description',
            'rhk_text',
            'start_time',
            'end_time',
            'realization_notes',
            'proof_text',
            'drive_link',
            'workflow_phase',
            'evaluation_notes',
            'improvement_plan',
        ] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        if (array_key_exists('status', $validated) && $validated['status'] !== null && trim($validated['status']) !== '') {
            $updateData['status'] = $this->normalizeItemStatus($validated['status'], $validated['realization_notes'] ?? $item->realization_notes);
        } elseif (! empty($validated['realization_notes']) && $item->status === 'pending') {
            $updateData['status'] = 'completed';
        }

        if ($dbPath) {
            $updateData['proof_file_path'] = $dbPath;
        }

        if (! empty($updateData)) {
            $item->update($updateData);
        }

        foreach ($docFiles as $docFile) {
            $docService->storeForItem($item, $user, $docFile, $mergePdf);
        }
        foreach ($linkEntries as $linkEntry) {
            $docService->storeLinkForItem($item, $user, $linkEntry['url'], $linkEntry['label']);
        }

        $effectiveNotes = $updateData['realization_notes'] ?? $item->realization_notes;
        $effectiveStatus = $updateData['status'] ?? $item->status;
        if ((! empty($effectiveNotes) || $effectiveStatus === 'completed') && ! $item->dailyAgenda->realization_submitted_at) {
            $item->dailyAgenda->update(['realization_submitted_at' => $now]);
        }

        $hasManualDriveLink = array_key_exists('drive_link', $validated) && ! empty($validated['drive_link']);
        if (! $hasManualDriveLink && (! empty($photoPaths) || ! empty($docFiles) || ! empty($linkEntries) || ! empty($updateData))) {
            $this->safeGenerateEvidencePdf($item, $photoPaths);
        }

        $fresh = $item->fresh(['attachments', 'dailyAgenda']);

        return response()->json([
            'message' => 'Item agenda berhasil diperbarui.',
            'data' => $this->formatAgendaItem($fresh, optional($fresh->dailyAgenda)->date, $user->drive_folder_link),
        ]);
    }

    public function regenerateItemPdf(Request $request, $id)
    {
        $user = $request->user();
        $item = DailyAgendaItem::with('dailyAgenda')->findOrFail($id);
        if (! $item->dailyAgenda || (int) $item->dailyAgenda->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $this->safeGenerateEvidencePdf($item, []);
        $fresh = $item->fresh(['attachments', 'dailyAgenda']);
        $synced = ! empty($fresh->drive_file_id) || str_contains((string) $fresh->drive_link, 'drive.google.com/file/d/');

        return response()->json([
            'message' => $synced
                ? 'PDF bukti dukung berhasil diunggah ke Google Drive.'
                : 'PDF bukti dukung diperbarui (sinkronisasi Drive belum aktif/gagal).',
            'synced' => $synced,
            'data' => $this->formatAgendaItem($fresh, optional($fresh->dailyAgenda)->date, $user->drive_folder_link),
        ]);
    }

    public function destroyAgendaItem(Request $request, $id)
    {
        $item = DailyAgendaItem::with(['dailyAgenda', 'attachments'])->findOrFail($id);
        if (! $item->dailyAgenda || (int) $item->dailyAgenda->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        try {
            (new AgendaDocumentService())->deleteAllForItem($item);
        } catch (\Throwable $e) {
            Log::warning('Gagal hapus lampiran item agenda: ' . $e->getMessage());
        }
        $item->delete();

        return response()->json(['message' => 'Item agenda berhasil dihapus.']);
    }

    public function destroyAttachment(Request $request, $attachmentId)
    {
        $user = $request->user();
        $attachment = DailyAgendaAttachment::with('item.dailyAgenda')->findOrFail($attachmentId);

        if ((int) $attachment->user_id !== (int) $user->id && $user->role !== 'Admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $item = $attachment->item;
        (new AgendaDocumentService())->deleteAttachment($attachment);

        if ($item) {
            $this->safeGenerateEvidencePdf($item, []);
        }

        return response()->json(['message' => 'Lampiran berhasil dihapus.']);
    }

    public function evidence(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now('Asia/Makassar');
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);
        $date = $request->input('date');

        $query = DailyAgendaItem::with(['dailyAgenda:id,user_id,date,status', 'attachments'])
            ->whereHas('dailyAgenda', function ($q) use ($user, $month, $year, $date) {
                $q->where('user_id', $user->id);
                if (! empty($date)) {
                    $q->whereDate('date', $date);
                } else {
                    $q->whereYear('date', $year)->whereMonth('date', $month);
                }
            })
            ->orderByDesc('id');

        $items = $query->get();

        $stats = [
            'total' => $items->count(),
            'completed' => $items->where('status', 'completed')->count(),
            'progress' => $items->where('status', 'progress')->count(),
            'pending' => $items->where('status', 'pending')->count(),
            'changed' => $items->where('status', 'changed')->count(),
        ];

        $formatted = $items
            ->map(fn ($it) => $this->formatAgendaItem($it, optional($it->dailyAgenda)->date, $user->drive_folder_link))
            ->values();

        return response()->json([
            'month' => $month,
            'year' => $year,
            'count' => $formatted->count(),
            'stats' => $stats,
            'data' => $formatted,
        ]);
    }

    public function schedules(Request $request)
    {
        $user = $request->user();
        $query = EmployeeSchedule::where('user_id', $user->id);

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereYear('date', (int) $request->input('year'))
                ->whereMonth('date', (int) $request->input('month'));
        }

        $schedules = $query->orderByDesc('date')->orderBy('start_time')->get();

        $dutyLetters = [];
        try {
            $letterQuery = $user->letters()
                ->regular()
                ->where('status', 'Approved');

            if ($request->filled('month') && $request->filled('year')) {
                $m = (int) $request->input('month');
                $y = (int) $request->input('year');
                $start = Carbon::createFromDate($y, $m, 1)->startOfMonth()->toDateString();
                $end = Carbon::createFromDate($y, $m, 1)->endOfMonth()->toDateString();
                $letterQuery->whereDate('date_start', '<=', $end)
                    ->whereRaw('COALESCE(date_end, date_start) >= ?', [$start]);
            } else {
                $letterQuery->where('date_start', '>=', now()->subMonths(2)->startOfMonth()->toDateString());
            }

            $dutyLetters = $letterQuery->orderByDesc('date_start')
                ->get()
                ->map(fn ($dl) => [
                    'id' => $dl->id,
                    'category' => $dl->category ?? 'DL',
                    'number' => $dl->number,
                    'title' => $dl->title,
                    'location' => $dl->location,
                    'date_start' => optional($dl->date_start)->format('Y-m-d'),
                    'date_end' => optional($dl->date_end)->format('Y-m-d'),
                ])->values();
        } catch (\Throwable $e) {
            Log::warning('Kinerja API duty letters error: ' . $e->getMessage());
        }

        return response()->json([
            'data' => $schedules,
            'duty_letters' => $dutyLetters,
        ]);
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

    // =========================================================================
    // Helper Privat
    // =========================================================================

    private function normalizeItemStatus(?string $status, ?string $realizationNotes = null): string
    {
        $s = strtolower(trim((string) $status));
        return match ($s) {
            'completed', 'done', 'selesai' => 'completed',
            'progress', 'in_progress', 'proses', 'progres' => 'progress',
            'changed', 'berubah', 'ganti' => 'changed',
            'pending', 'menunggu' => 'pending',
            default => ! empty($realizationNotes) ? 'completed' : 'pending',
        };
    }

    private function normalizeDriveLink(?string $url): ?string
    {
        $clean = trim((string) $url);
        if ($clean === '') {
            return null;
        }
        if (! str_contains($clean, '://') && ! str_contains($clean, ' ') && str_contains($clean, '.')) {
            return 'https://' . $clean;
        }
        return $clean;
    }

    private function parseBooleanFlag($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function extractUploadedFiles(Request $request): array
    {
        $filesToProcess = [];
        if ($request->hasFile('proof_files')) {
            $pf = $request->file('proof_files');
            $filesToProcess = is_array($pf) ? $pf : [$pf];
        } elseif ($request->hasFile('proof_file')) {
            $filesToProcess = [$request->file('proof_file')];
        }

        $docFiles = [];
        if ($request->hasFile('document_files')) {
            $df = $request->file('document_files');
            $docFiles = array_values(array_filter(is_array($df) ? $df : [$df]));
        }

        $photoFiles = [];
        foreach ($filesToProcess as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (in_array($ext, AgendaDocumentService::ALLOWED_EXTENSIONS, true)) {
                $docFiles[] = $file;
            } else {
                $photoFiles[] = $file;
            }
        }

        return [$photoFiles, $docFiles];
    }

    private function extractAndValidateLinks(Request $request, AgendaDocumentService $docService): array
    {
        $rawLinks = $request->input('attachment_links', []);
        if (empty($rawLinks) && $request->filled('attachment_links_json')) {
            $decoded = json_decode((string) $request->input('attachment_links_json'), true);
            if (is_array($decoded)) {
                $rawLinks = $decoded;
            }
        }

        $linkEntries = [];
        foreach ((array) $rawLinks as $linkRow) {
            if (! is_array($linkRow)) {
                continue;
            }
            $rawUrl = trim((string) ($linkRow['url'] ?? ''));
            if ($rawUrl === '') {
                continue;
            }
            $linkEntries[] = $docService->assertValidLink($rawUrl, $linkRow['label'] ?? null);
        }

        return $linkEntries;
    }

    private function storeWatermarkedPhotos(array $photoFiles, $user, Carbon $now): array
    {
        if (empty($photoFiles)) {
            return [[], null];
        }

        $destinationDir = storage_path('app/public/agendas');
        if (! file_exists($destinationDir)) {
            @mkdir($destinationDir, 0777, true);
        }

        $photoPaths = [];
        $dbPath = null;

        foreach ($photoFiles as $idx => $file) {
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = 'evidence_' . $user->id . '_' . time() . '_' . ($idx + 1) . '_' . bin2hex(random_bytes(2)) . '.' . $extension;
            $targetPath = $destinationDir . DIRECTORY_SEPARATOR . $filename;

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                try {
                    $manager = new ImageManager(new Driver());
                    $image = $manager->read($file->getRealPath());
                    $image->scaleDown(width: 1280);

                    $watermarkText = "SIPEGA e-KINERJA\nPegawai: " . $user->name . "\nWaktu: " . $now->format('d/m/Y H:i') . ' WITA (Foto ' . ($idx + 1) . ')';
                    $image->drawRectangle(10, 10, function ($rectangle) {
                        $rectangle->size(430, 65);
                        $rectangle->background('rgba(0,0,0,0.6)');
                    });
                    $image->text($watermarkText, 20, 25, function ($font) {
                        $font->file(3);
                        $font->color('#ffffff');
                        $font->align('left');
                        $font->valign('top');
                        $font->lineHeight(1.4);
                    });
                    $image->toJpeg(85)->save($targetPath);
                } catch (\Throwable $e) {
                    $file->move($destinationDir, $filename);
                }
            } else {
                $file->move($destinationDir, $filename);
            }

            $photoPaths[] = $targetPath;
            if (! $dbPath) {
                $dbPath = 'agendas/' . $filename;
            }
        }

        return [$photoPaths, $dbPath];
    }

    private function safeGenerateEvidencePdf(DailyAgendaItem $item, array $photoPaths = []): void
    {
        try {
            app(AgendaController::class)->generateItemEvidencePdf($item, $photoPaths);
        } catch (\Throwable $e) {
            Log::warning('Kinerja API generateItemEvidencePdf gagal: ' . $e->getMessage());
        }
    }

    private function calculateItemReadiness(DailyAgendaItem $item, ?string $userDriveFolderLink): int
    {
        $score = 0;
        if (! empty($item->rhk_text)) {
            $score += 20;
        }
        if (! empty($item->start_time) && ! empty($item->end_time)) {
            $score += 20;
        }
        if (! empty($item->plan_description)) {
            $score += 20;
        }
        if (! empty($item->realization_notes) || strtolower((string) $item->status) === 'completed') {
            $score += 20;
        }
        if (! empty($item->drive_link) || ! empty($userDriveFolderLink)) {
            $score += 20;
        }
        return $score;
    }

    private function formatAgendaItem(DailyAgendaItem $item, ?string $date = null, ?string $userDriveFolderLink = null): array
    {
        $data = $item->toArray();
        $driveLink = (string) ($item->drive_link ?? '');
        $isDriveSynced = $driveLink !== '' && str_contains($driveLink, 'drive.google.com/file/d/');
        $proofPath = trim((string) ($item->proof_file_path ?? ''));
        $proofFileUrl = null;
        if ($proofPath !== '') {
            if (str_starts_with($proofPath, 'http://') || str_starts_with($proofPath, 'https://')) {
                $proofFileUrl = $proofPath;
            } else {
                $proofFileUrl = asset('storage/' . ltrim($proofPath, '/'));
            }
        }

        $data['pdf_url'] = route('agenda.item.view_pdf', $item->id);
        $data['proof_file_url'] = $proofFileUrl;
        $data['is_drive_synced'] = $isDriveSynced;
        $data['readiness_score'] = $this->calculateItemReadiness($item, $userDriveFolderLink);
        if ($date && empty($data['date'])) {
            $data['date'] = $date;
        }

        return $data;
    }
}
