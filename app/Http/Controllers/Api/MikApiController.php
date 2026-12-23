<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MikPermit;
use App\Models\User;
use Illuminate\Http\Request;

class MikApiController extends Controller
{
    public function dashboard(Request $request)
    {
        $date = $request->input('date');

        $kantorQuery = MikPermit::kantor();
        $ruanganQuery = MikPermit::ruangan();

        if ($date) {
            $kantorQuery->whereDate('date', $date);
            $ruanganQuery->whereDate('date', $date);
        }

        return response()->json([
            'date' => $date,
            'stats_kantor' => [
                'belum_direspon' => (clone $kantorQuery)->where('status', 'belum direspon')->count(),
                'disetujui' => (clone $kantorQuery)->where('status', 'disetujui')->count(),
                'tidak_disetujui' => (clone $kantorQuery)->where('status', 'tidak disetujui')->count(),
                'dibatalkan' => (clone $kantorQuery)->where('status', 'dibatalkan')->count(),
            ],
            'stats_ruangan' => [
                'belum_direspon' => (clone $ruanganQuery)->where('status', 'belum direspon')->count(),
                'disetujui' => (clone $ruanganQuery)->where('status', 'disetujui')->count(),
                'tidak_disetujui' => (clone $ruanganQuery)->where('status', 'tidak disetujui')->count(),
                'dibatalkan' => (clone $ruanganQuery)->where('status', 'dibatalkan')->count(),
            ],
            'recent_kantor' => (clone $kantorQuery)->latest('id')->take(10)->get(),
            'recent_ruangan' => (clone $ruanganQuery)->latest('id')->take(10)->get(),
        ]);
    }

    public function index(Request $request)
    {
        $query = MikPermit::query();

        if ($request->boolean('mine')) {
            $query->where('user_id', $request->user()->id);
        }
        if ($request->filled('type') && in_array($request->input('type'), ['kantor', 'ruangan'])) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->input('date'));
        }

        $permits = $query->latest('date')->latest('out_time')
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => $permits->items(),
            'meta' => [
                'current_page' => $permits->currentPage(),
                'last_page' => $permits->lastPage(),
                'per_page' => $permits->perPage(),
                'total' => $permits->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:kantor,ruangan',
            'date' => 'required|date',
            'out_time' => 'required|string|max:10',
            'estimated_return_time' => 'nullable|string|max:10',
            'destination' => 'nullable|string|max:255',
            'purpose' => 'required|string',
            'responder_role' => 'required|string|max:120',
        ]);

        $user = $request->user();
        $responderId = null;
        $responderName = $validated['responder_role'];

        if (in_array($validated['responder_role'], ['Kasubbag. Umum', 'Kasubag. Umum'], true)) {
            $kasubag = User::where('role', 'Kasubag')->orWhere('position', 'like', '%Kasubag%')->first();
            if ($kasubag) {
                $responderId = $kasubag->id;
                $responderName = $kasubag->name;
            }
        } elseif ($validated['responder_role'] === 'Kepala') {
            $kepala = User::where('role', 'Pimpinan')->orWhere('position', 'like', '%Kepala%')->first();
            if ($kepala) {
                $responderId = $kepala->id;
                $responderName = $kepala->name;
            }
        }

        $permit = MikPermit::create([
            'user_id' => $user->id,
            'type' => $validated['type'],
            'employee_name' => $user->name,
            'employee_nip' => $user->nip,
            'employee_position' => $user->position,
            'gugus_mutu' => $user->gugus_mutu,
            'date' => $validated['date'],
            'out_time' => $validated['out_time'],
            'return_time' => null,
            'estimated_return_time' => $validated['estimated_return_time'] ?? null,
            'destination' => $validated['destination'] ?? null,
            'purpose' => $validated['purpose'],
            'status' => 'belum direspon',
            'responder_role' => $validated['responder_role'],
            'responder_id' => $responderId,
            'responder_name' => $responderName,
        ]);

        return response()->json([
            'message' => 'Permohonan izin keluar berhasil dikirim.',
            'data' => $permit,
        ], 201);
    }

    public function markReturned(Request $request, $id)
    {
        $permit = MikPermit::findOrFail($id);
        $user = $request->user();

        if ($permit->user_id !== $user->id && ! $user->canApproveMik()) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $returnTime = $request->input('return_time', now()->format('H:i:s'));
        $permit->update(['return_time' => $returnTime]);

        return response()->json([
            'message' => 'Waktu kembali berhasil dicatat.',
            'data' => $permit->fresh(),
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $permit = MikPermit::findOrFail($id);
        $user = $request->user();

        if ($permit->user_id !== $user->id && ! in_array($user->role, ['Admin', 'Kasubag', 'Pimpinan'])) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $permit->update([
            'status' => 'dibatalkan',
            'cancelled_at' => now(),
        ]);

        return response()->json([
            'message' => 'Permohonan izin berhasil dibatalkan.',
            'data' => $permit->fresh(),
        ]);
    }

    public function approvals(Request $request)
    {
        $user = $request->user();
        if (! $user->canApproveMik()) {
            return response()->json(['message' => 'Akses persetujuan MiK ditolak.'], 403);
        }

        $query = MikPermit::query();
        if ($request->filled('type') && in_array($request->input('type'), ['kantor', 'ruangan'])) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $permits = $query->latest('date')->latest('out_time')
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'counts' => [
                'pending_all' => MikPermit::where('status', 'belum direspon')->count(),
                'pending_kantor' => MikPermit::where('type', 'kantor')->where('status', 'belum direspon')->count(),
                'pending_ruangan' => MikPermit::where('type', 'ruangan')->where('status', 'belum direspon')->count(),
            ],
            'data' => $permits->items(),
            'meta' => [
                'current_page' => $permits->currentPage(),
                'last_page' => $permits->lastPage(),
                'per_page' => $permits->perPage(),
                'total' => $permits->total(),
            ],
        ]);
    }

    public function processApproval(Request $request, $id)
    {
        $user = $request->user();
        if (! $user->canApproveMik()) {
            return response()->json(['message' => 'Akses persetujuan MiK ditolak.'], 403);
        }

        $decision = $request->input('decision', $request->input('status'));
        if (! in_array($decision, ['disetujui', 'tidak disetujui'])) {
            return response()->json(['message' => 'Keputusan tidak valid.'], 422);
        }

        $permit = MikPermit::findOrFail($id);
        $responderRole = $permit->responder_role;
        if ($user->role === 'Pimpinan' || stripos((string) $user->position, 'Kepala') !== false) {
            $responderRole = 'Kepala';
        } elseif ($user->role === 'Kasubag' || stripos((string) $user->position, 'Kasubag') !== false) {
            $responderRole = 'Kasubbag. Umum';
        } elseif ($user->gugus_mutu) {
            preg_match('/GM\s*(\d)/i', (string) $user->gugus_mutu, $matches);
            $gmNum = $matches[1] ?? '';
            $responderRole = $gmNum ? 'Ketua Gugus ' . $gmNum : 'Ketua Gugus Mutu';
        }

        $permit->update([
            'status' => $decision,
            'responder_id' => $user->id,
            'responder_name' => $user->name,
            'responder_role' => $responderRole,
            'responder_notes' => $request->input('notes', $request->input('note')),
            'responded_at' => now(),
        ]);

        return response()->json([
            'message' => "Izin pegawai berhasil ditandai '{$decision}'.",
            'data' => $permit->fresh(),
        ]);
    }
}
