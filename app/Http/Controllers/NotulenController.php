<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\MeetingNote;
use App\Models\User;
use App\Services\NotulenRefinerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NotulenController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $baseQuery = MeetingNote::with(['user', 'meeting'])
            ->when(!$user->isPimpinanOrAdmin(), function ($q) use ($user) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('user_id', $user->id)
                        ->orWhere('is_shared', true);
                });
            });

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'final' => (clone $baseQuery)->where('status', 'Final')->count(),
            'draft' => (clone $baseQuery)->where('status', 'Draft')->count(),
            'shared' => (clone $baseQuery)->where('is_shared', true)->count(),
        ];

        $notes = (clone $baseQuery)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('chairperson', 'like', "%{$search}%")
                        ->orWhere('discussion', 'like', "%{$search}%");
                });
            })
            ->when(in_array($statusFilter, ['Draft', 'Final'], true), function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            })
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('tools.notulen.index', compact('notes', 'stats', 'search', 'statusFilter'));
    }

    public function create()
    {
        $user = auth()->user();
        $note = new MeetingNote([
            'meeting_date' => now('Asia/Makassar')->toDateString(),
            'start_time' => '09:00',
            'end_time' => '12:00 WITA',
            'notulis_name' => $user->name,
            'notulis_nip' => $user->nip,
            'status' => 'Draft',
            'is_shared' => false,
            'participants' => [['name' => $user->name, 'role' => 'Notulis']],
            'follow_ups' => [],
        ]);

        return view('tools.notulen.create', array_merge(
            compact('note'),
            $this->formLookups()
        ));
    }

    public function store(Request $request)
    {
        $payload = $this->validatedPayload($request);
        $payload['user_id'] = auth()->id();

        if ($request->hasFile('audio_file')) {
            $payload['audio_path'] = $request->file('audio_file')->store('notulen_audio', 'public');
        }

        $note = MeetingNote::create($payload);

        return redirect()
            ->route('tools.notulen.show', $note)
            ->with('success', 'Notulen rapat berhasil disimpan.');
    }

    public function show(MeetingNote $notulen)
    {
        $this->authorizeView($notulen);

        return view('tools.notulen.show', ['note' => $notulen->load(['user', 'meeting'])]);
    }

    public function edit(MeetingNote $notulen)
    {
        $this->authorizeManage($notulen);

        return view('tools.notulen.edit', array_merge(
            ['note' => $notulen],
            $this->formLookups()
        ));
    }

    public function update(Request $request, MeetingNote $notulen)
    {
        $this->authorizeManage($notulen);

        $payload = $this->validatedPayload($request);

        if ($request->boolean('remove_audio') && $notulen->audio_path) {
            Storage::disk('public')->delete($notulen->audio_path);
            $payload['audio_path'] = null;
        }

        if ($request->hasFile('audio_file')) {
            if ($notulen->audio_path) {
                Storage::disk('public')->delete($notulen->audio_path);
            }
            $payload['audio_path'] = $request->file('audio_file')->store('notulen_audio', 'public');
        }

        $notulen->update($payload);

        return redirect()
            ->route('tools.notulen.show', $notulen)
            ->with('success', 'Notulen rapat berhasil diperbarui.');
    }

    public function destroy(MeetingNote $notulen)
    {
        $this->authorizeManage($notulen);

        if ($notulen->audio_path) {
            Storage::disk('public')->delete($notulen->audio_path);
        }

        $notulen->delete();

        return redirect()
            ->route('tools.notulen.index')
            ->with('success', 'Notulen berhasil dihapus.');
    }

    public function generate(Request $request, NotulenRefinerService $refiner)
    {
        $data = $request->validate([
            'raw_text' => 'required|string|min:3',
            'title' => 'nullable|string|max:255',
            'participants' => 'nullable|array',
        ]);

        $refined = $refiner->refine(
            $data['raw_text'],
            $data['title'] ?? null,
            $data['participants'] ?? []
        );

        return response()->json([
            'success' => true,
            'data' => $refined,
        ]);
    }

    public function streamAudio(MeetingNote $notulen)
    {
        $this->authorizeView($notulen);

        if (!$notulen->audio_path || !Storage::disk('public')->exists($notulen->audio_path)) {
            abort(404, 'File audio notulen tidak ditemukan.');
        }

        return response()->file(Storage::disk('public')->path($notulen->audio_path));
    }

    public function downloadPdf(MeetingNote $notulen)
    {
        $this->authorizeView($notulen);

        $note = $notulen->load(['user', 'meeting']);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '_', $note->number ?: ('notulen-' . $note->id));

        return Pdf::loadView('tools.notulen.pdf', compact('note'))
            ->setPaper('a4', 'portrait')
            ->stream('Notulen_' . $safeNumber . '.pdf');
    }

    protected function formLookups(): array
    {
        return [
            'users' => User::orderBy('name')->get(['id', 'name', 'nip', 'position']),
            'meetings' => Meeting::orderByDesc('date')->take(30)->get(['id', 'title', 'date', 'start_time', 'location_name', 'agenda']),
        ];
    }

    protected function validatedPayload(Request $request): array
    {
        $validated = $request->validate([
            'meeting_id' => 'nullable|exists:meetings,id',
            'number' => 'nullable|string|max:120',
            'title' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'start_time' => 'nullable|string|max:30',
            'end_time' => 'nullable|string|max:30',
            'location' => 'nullable|string|max:255',
            'chairperson' => 'nullable|string|max:150',
            'notulis_name' => 'nullable|string|max:150',
            'notulis_nip' => 'nullable|string|max:50',
            'agenda' => 'nullable|string',
            'raw_transcript' => 'nullable|string',
            'discussion' => 'required|string',
            'decisions' => 'nullable|string',
            'status' => 'nullable|in:Draft,Final',
            'is_shared' => 'nullable|boolean',
            'audio_file' => 'nullable|file|max:25600',
            'participants' => 'nullable|array',
            'participants.*.name' => 'nullable|string|max:150',
            'participants.*.role' => 'nullable|string|max:120',
            'follow_ups' => 'nullable|array',
            'follow_ups.*.task' => 'nullable|string|max:500',
            'follow_ups.*.pic' => 'nullable|string|max:150',
            'follow_ups.*.deadline' => 'nullable|string|max:60',
            'follow_ups.*.status' => 'nullable|in:Belum,Proses,Selesai',
        ]);

        $participants = collect($request->input('participants', []))
            ->map(fn ($p) => [
                'name' => trim((string) ($p['name'] ?? '')),
                'role' => trim((string) ($p['role'] ?? '')),
            ])
            ->filter(fn ($p) => $p['name'] !== '')
            ->values()
            ->all();

        $followUps = collect($request->input('follow_ups', []))
            ->map(fn ($f) => [
                'task' => trim((string) ($f['task'] ?? '')),
                'pic' => trim((string) ($f['pic'] ?? '')),
                'deadline' => trim((string) ($f['deadline'] ?? '')),
                'status' => in_array($f['status'] ?? '', ['Belum', 'Proses', 'Selesai'], true) ? $f['status'] : 'Belum',
            ])
            ->filter(fn ($f) => $f['task'] !== '')
            ->values()
            ->all();

        return [
            'meeting_id' => $validated['meeting_id'] ?? null,
            'number' => isset($validated['number']) ? (trim($validated['number']) ?: null) : null,
            'title' => trim($validated['title']),
            'meeting_date' => $validated['meeting_date'],
            'start_time' => isset($validated['start_time']) ? (trim($validated['start_time']) ?: null) : null,
            'end_time' => isset($validated['end_time']) ? (trim($validated['end_time']) ?: null) : null,
            'location' => isset($validated['location']) ? (trim($validated['location']) ?: null) : null,
            'chairperson' => isset($validated['chairperson']) ? (trim($validated['chairperson']) ?: null) : null,
            'notulis_name' => isset($validated['notulis_name']) ? (trim($validated['notulis_name']) ?: auth()->user()->name) : auth()->user()->name,
            'notulis_nip' => isset($validated['notulis_nip']) ? (trim($validated['notulis_nip']) ?: null) : null,
            'agenda' => $validated['agenda'] ?? null,
            'raw_transcript' => $validated['raw_transcript'] ?? null,
            'discussion' => $validated['discussion'],
            'decisions' => $validated['decisions'] ?? null,
            'participants' => $participants,
            'follow_ups' => $followUps,
            'status' => $request->input('submit_action') === 'final' ? 'Final' : ($validated['status'] ?? 'Draft'),
            'is_shared' => $request->boolean('is_shared'),
        ];
    }

    protected function authorizeView(MeetingNote $note): void
    {
        if (!$note->canView(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk melihat notulen ini.');
        }
    }

    protected function authorizeManage(MeetingNote $note): void
    {
        if (!$note->canManage(auth()->user())) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah notulen ini.');
        }
    }
}
