<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MeetingNote;
use App\Models\Setting;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;

class ToolsApiController extends Controller
{
    public function info(Request $request, GoogleDriveService $driveService)
    {
        $user = $request->user();

        return response()->json([
            'qrcode_enabled' => Setting::isSubmenuEnabled('submenu_tools_qrcode', 'menu_tools_digital'),
            'notulen_enabled' => Setting::isSubmenuEnabled('submenu_tools_notulen', 'menu_tools_digital'),
            'drive_enabled' => Setting::isSubmenuEnabled('submenu_tools_drive', 'menu_tools_digital'),
            'drive' => [
                'configured' => $driveService->isConfigured(),
                'auth_mode' => $driveService->getAuthMode(),
                'master_folder' => Setting::get('google_drive_master_folder', ''),
                'user_folder_url' => $user->drive_folder_link,
            ],
        ]);
    }

    public function drive(Request $request, GoogleDriveService $driveService)
    {
        $user = $request->user();

        return response()->json([
            'configured' => $driveService->isConfigured(),
            'auth_mode' => $driveService->getAuthMode(),
            'master_folder' => Setting::get('google_drive_master_folder', ''),
            'user_folder_url' => $user->drive_folder_link,
        ]);
    }

    public function notulenIndex(Request $request)
    {
        $user = $request->user();

        $query = MeetingNote::with('user:id,name');
        if (! $user->isPimpinanOrAdmin()) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhere('is_shared', true);
            });
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('number', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $notes = $query->orderByDesc('meeting_date')->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $notes->items(),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'last_page' => $notes->lastPage(),
                'per_page' => $notes->perPage(),
                'total' => $notes->total(),
            ],
        ]);
    }

    public function notulenShow(Request $request, $id)
    {
        $note = MeetingNote::with(['user:id,name,nip', 'meeting:id,title,date,location_name'])->findOrFail($id);

        if (! $note->canView($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $note]);
    }

    public function notulenStore(Request $request)
    {
        $validated = $request->validate([
            'meeting_id' => 'nullable|exists:meetings,id',
            'number' => 'nullable|string|max:120',
            'title' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'location' => 'nullable|string|max:255',
            'chairperson' => 'nullable|string|max:255',
            'participants' => 'nullable|array',
            'agenda' => 'nullable|string',
            'raw_transcript' => 'nullable|string',
            'discussion' => 'nullable|string',
            'decisions' => 'nullable|string',
            'follow_ups' => 'nullable|array',
            'status' => 'nullable|string|max:50',
            'is_shared' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $note = MeetingNote::create(array_merge($validated, [
            'user_id' => $user->id,
            'notulis_name' => $request->input('notulis_name', $user->name),
            'notulis_nip' => $request->input('notulis_nip', $user->nip),
            'status' => $validated['status'] ?? 'draft',
            'is_shared' => (bool) ($validated['is_shared'] ?? false),
        ]));

        return response()->json([
            'message' => 'Notulen rapat berhasil disimpan.',
            'data' => $note,
        ], 201);
    }

    public function notulenUpdate(Request $request, $id)
    {
        $note = MeetingNote::findOrFail($id);
        if (! $note->canManage($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'meeting_id' => 'nullable|exists:meetings,id',
            'number' => 'nullable|string|max:120',
            'title' => 'sometimes|required|string|max:255',
            'meeting_date' => 'sometimes|required|date',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'location' => 'nullable|string|max:255',
            'chairperson' => 'nullable|string|max:255',
            'participants' => 'nullable|array',
            'agenda' => 'nullable|string',
            'raw_transcript' => 'nullable|string',
            'discussion' => 'nullable|string',
            'decisions' => 'nullable|string',
            'follow_ups' => 'nullable|array',
            'status' => 'nullable|string|max:50',
            'is_shared' => 'nullable|boolean',
        ]);

        $note->update($validated);

        return response()->json([
            'message' => 'Notulen rapat berhasil diperbarui.',
            'data' => $note->fresh(),
        ]);
    }

    public function notulenDestroy(Request $request, $id)
    {
        $note = MeetingNote::findOrFail($id);
        if (! $note->canManage($request->user())) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $note->delete();

        return response()->json(['message' => 'Notulen rapat berhasil dihapus.']);
    }
}
