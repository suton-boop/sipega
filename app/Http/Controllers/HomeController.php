<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AssignmentLetter;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\MikPermit;
use App\Models\TukinCalculation;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Halaman Notifikasi Terpadu Pegawai & Pimpinan
     */
    public function notifications(Request $request)
    {
        $user = auth()->user();
        $category = $request->get('category', 'all');
        $items = collect();
        $now = Carbon::now('Asia/Makassar');
        $isApprover = in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator', 'Ketua GM']) || $user->hasRole('Ketua GM');

        // 1. Notifikasi Cuti ASN
        try {
            if ($user->isPimpinanOrAdmin()) {
                $pendingLeaves = LeaveRequest::whereIn('status', ['pending', 'menunggu', 'submitted', 'verified'])
                    ->latest()
                    ->take(10)
                    ->get();
                foreach ($pendingLeaves as $leave) {
                    $items->push([
                        'category' => 'cuti',
                        'badge' => 'Persetujuan Cuti',
                        'badge_color' => 'bg-amber-100 text-amber-800',
                        'icon' => '🏖️',
                        'title' => "Pengajuan Cuti: {$leave->employee_name}",
                        'desc' => ($leave->leave_type_label ?? $leave->leave_type) . ' (' . optional($leave->start_date)->format('d M Y') . ' - ' . optional($leave->end_date)->format('d M Y') . ')',
                        'time' => $leave->created_at,
                        'url' => route('leaves.approvals'),
                        'action_label' => 'Tinjau Pengajuan',
                    ]);
                }
            }

            $myLeaves = LeaveRequest::where('user_id', $user->id)->latest()->take(5)->get();
            foreach ($myLeaves as $leave) {
                $items->push([
                    'category' => 'cuti',
                    'badge' => 'Status Cuti Anda',
                    'badge_color' => $leave->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($leave->status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800'),
                    'icon' => '🏖️',
                    'title' => 'Permohonan Cuti ' . strtoupper((string) $leave->status),
                    'desc' => ($leave->leave_type_label ?? $leave->leave_type) . ' • ' . ($leave->reason ?: '-'),
                    'time' => $leave->updated_at ?? $leave->created_at,
                    'url' => route('leaves.show', $leave->id),
                    'action_label' => 'Lihat Detail',
                ]);
            }
        } catch (\Throwable $e) {}

        // 2. Notifikasi MiK (Monitoring Izin Karyawan)
        try {
            if ($user->canApproveMik()) {
                $pendingMiks = MikPermit::pending()->latest()->take(10)->get();
                foreach ($pendingMiks as $mik) {
                    $items->push([
                        'category' => 'mik',
                        'badge' => 'Persetujuan MiK',
                        'badge_color' => 'bg-blue-100 text-blue-800',
                        'icon' => '🏢',
                        'title' => "Izin Keluar ({$mik->type}): {$mik->employee_name}",
                        'desc' => "Tujuan: {$mik->destination} • Keluar {$mik->formatted_out_time}",
                        'time' => $mik->created_at,
                        'url' => route('mik.approvals'),
                        'action_label' => 'Respon Izin',
                    ]);
                }
            }

            $myMiks = MikPermit::where('user_id', $user->id)->latest()->take(5)->get();
            foreach ($myMiks as $mik) {
                $items->push([
                    'category' => 'mik',
                    'badge' => 'MiK Anda',
                    'badge_color' => 'bg-slate-100 text-slate-700',
                    'icon' => '🏢',
                    'title' => 'Izin ' . ucfirst($mik->type) . ' - ' . ucfirst($mik->status),
                    'desc' => ($mik->destination ?: '-') . ' • ' . optional($mik->date)->format('d M Y'),
                    'time' => $mik->updated_at ?? $mik->created_at,
                    'url' => route('mik.index'),
                    'action_label' => 'Buka MiK',
                ]);
            }
        } catch (\Throwable $e) {}

        // 3. Notifikasi Surat Tugas & SK
        try {
            $myLetters = $user->letters()->regular()->latest('letters.created_at')->take(5)->get();
            foreach ($myLetters as $letter) {
                $items->push([
                    'category' => 'surat',
                    'badge' => $letter->type ?: 'Surat',
                    'badge_color' => 'bg-indigo-100 text-indigo-800',
                    'icon' => '✉️',
                    'title' => $letter->title ?: ('Surat Nomor ' . ($letter->number ?: '-')),
                    'desc' => 'No: ' . ($letter->number ?: 'Draft') . ' • Status: ' . ($letter->status ?: '-'),
                    'time' => $letter->created_at,
                    'url' => route('letters.show', $letter->id),
                    'action_label' => 'Lihat Surat',
                ]);
            }

            $myAssignments = AssignmentLetter::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
                ->latest()->take(5)->get();
            foreach ($myAssignments as $st) {
                $items->push([
                    'category' => 'surat',
                    'badge' => 'Surat Tugas',
                    'badge_color' => 'bg-blue-100 text-blue-800',
                    'icon' => '📄',
                    'title' => $st->title,
                    'desc' => 'Tanggal Tugas: ' . Carbon::parse($st->date)->translatedFormat('d M Y'),
                    'time' => $st->created_at,
                    'url' => route('arsip.pribadi'),
                    'action_label' => 'Buka Arsip',
                ]);
            }
        } catch (\Throwable $e) {}

        // 4. Notifikasi Kinerja / Agenda
        try {
            if ($isApprover) {
                $pendingEval = DailyAgenda::whereNotNull('realization_submitted_at')
                    ->whereNull('leader_rating')
                    ->whereHas('user', fn ($q) => $q->realPegawai())
                    ->count();
                if ($pendingEval > 0) {
                    $items->push([
                        'category' => 'kinerja',
                        'badge' => 'Evaluasi Kinerja',
                        'badge_color' => 'bg-orange-100 text-orange-800',
                        'icon' => '🎯',
                        'title' => "{$pendingEval} Realisasi Agenda Menunggu Penilaian",
                        'desc' => 'Pegawai telah mengirimkan realisasi harian yang perlu dievaluasi pimpinan.',
                        'time' => $now,
                        'url' => route('leader.agenda.index'),
                        'action_label' => 'Nilai Sekarang',
                    ]);
                }
            }

            $myEvaluated = DailyAgenda::where('user_id', $user->id)
                ->whereNotNull('leader_rating')
                ->latest('updated_at')
                ->take(3)
                ->get();
            foreach ($myEvaluated as $ag) {
                $items->push([
                    'category' => 'kinerja',
                    'badge' => 'Penilaian SKP',
                    'badge_color' => 'bg-emerald-100 text-emerald-800',
                    'icon' => '✅',
                    'title' => 'Agenda Tanggal ' . Carbon::parse($ag->date)->translatedFormat('d M Y') . ' Dinilai',
                    'desc' => 'Nilai Pimpinan: ' . $ag->leader_rating . ($ag->leader_feedback ? ' • ' . $ag->leader_feedback : ''),
                    'time' => $ag->updated_at,
                    'url' => route('agenda.index', ['date' => $ag->date]),
                    'action_label' => 'Lihat Agenda',
                ]);
            }
        } catch (\Throwable $e) {}

        // 5. Notifikasi Rapat Mendatang
        try {
            $meetings = Meeting::where('date', '>=', $now->toDateString())
                ->where(function ($query) use ($user) {
                    $query->where('target_type', 'all')
                          ->orWhere('target_type', 'All')
                          ->orWhereHas('participants', fn ($q) => $q->where('user_id', $user->id));
                })
                ->orderBy('date', 'asc')
                ->take(5)
                ->get();
            foreach ($meetings as $meeting) {
                $items->push([
                    'category' => 'rapat',
                    'badge' => 'Agenda Rapat',
                    'badge_color' => 'bg-sky-100 text-sky-800',
                    'icon' => '📅',
                    'title' => $meeting->title,
                    'desc' => Carbon::parse($meeting->date)->translatedFormat('d M Y') . ' • ' . ($meeting->start_time ?? '-') . ' • ' . ($meeting->location_name ?? 'Ruang Rapat'),
                    'time' => $meeting->created_at ?? $now,
                    'url' => route('attendance.index'),
                    'action_label' => 'Presensi Rapat',
                ]);
            }

            if ($user->isPimpinanOrAdmin()) {
                $pendingMeetingStatuses = \App\Models\MeetingParticipant::where('approval_status', 'pending')->count();
                if ($pendingMeetingStatuses > 0) {
                    $items->push([
                        'category' => 'rapat',
                        'badge' => 'Approval Rapat',
                        'badge_color' => 'bg-amber-100 text-amber-800',
                        'icon' => '⏳',
                        'title' => "{$pendingMeetingStatuses} Usulan Status Peserta Rapat Menunggu Persetujuan",
                        'desc' => 'Panitia mengajukan status Izin/Alpa/Hadir manual bagi peserta yang tidak scan QR.',
                        'time' => $now,
                        'url' => route('attendance.index') . '#riwayat-kegiatan',
                        'action_label' => 'Tinjau Usulan',
                    ]);
                }
            }

            $myDecidedMeetings = \App\Models\MeetingParticipant::with('meeting')
                ->where('user_id', $user->id)
                ->whereIn('approval_status', ['approved', 'rejected'])
                ->latest('approved_at')
                ->take(3)
                ->get();
            foreach ($myDecidedMeetings as $mp) {
                if (!$mp->meeting) {
                    continue;
                }
                $isOk = $mp->approval_status === 'approved';
                $items->push([
                    'category' => 'rapat',
                    'badge' => $isOk ? 'Status Disetujui' : 'Usulan Ditolak',
                    'badge_color' => $isOk ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800',
                    'icon' => $isOk ? '✅' : '⚠️',
                    'title' => 'Status Rapat: ' . $mp->meeting->title,
                    'desc' => ($isOk ? "Status ditetapkan: {$mp->status}" : "Usulan {$mp->proposed_status} ditolak") . ($mp->approval_note ? ' • ' . $mp->approval_note : ''),
                    'time' => $mp->approved_at ?? $mp->updated_at,
                    'url' => route('attendance.index'),
                    'action_label' => 'Lihat Rapat',
                ]);
            }
        } catch (\Throwable $e) {}

        // 6. Notifikasi Tukin Disetujui
        try {
            $currentPeriod = $now->format('Y-m');
            if (TukinCalculation::isPeriodApproved($currentPeriod)) {
                $info = TukinCalculation::getPeriodApprovalInfo($currentPeriod);
                $items->push([
                    'category' => 'tukin',
                    'badge' => 'Tukin Resmi',
                    'badge_color' => 'bg-emerald-100 text-emerald-800',
                    'icon' => '💰',
                    'title' => 'Slip Tukin Periode ' . Carbon::parse($currentPeriod . '-01')->translatedFormat('F Y') . ' Telah Disetujui',
                    'desc' => 'Disetujui oleh ' . ($info['approved_by'] ?? 'Admin / Kepegawaian') . '. Anda dapat mengunduh slip resmi PDF.',
                    'time' => !empty($info['approved_at']) ? Carbon::parse($info['approved_at']) : $now,
                    'url' => route('tukin.laporan'),
                    'action_label' => 'Unduh Slip',
                ]);
            }
        } catch (\Throwable $e) {}

        // Urutkan terbaru & filter kategori
        $sorted = $items->sortByDesc(fn ($i) => $i['time'] ? Carbon::parse($i['time'])->timestamp : 0)->values();
        $counts = [
            'all' => $sorted->count(),
            'cuti' => $sorted->where('category', 'cuti')->count(),
            'mik' => $sorted->where('category', 'mik')->count(),
            'surat' => $sorted->where('category', 'surat')->count(),
            'kinerja' => $sorted->where('category', 'kinerja')->count(),
            'rapat' => $sorted->where('category', 'rapat')->count(),
            'tukin' => $sorted->where('category', 'tukin')->count(),
        ];

        $notifications = $category === 'all'
            ? $sorted
            : $sorted->where('category', $category)->values();

        return view('home.notifications', compact('notifications', 'category', 'counts'));
    }

    /**
     * Halaman Pengumuman Resmi Instansi
     */
    public function announcements(Request $request)
    {
        Announcement::ensureTableExists();

        $category = $request->get('category', 'all');
        $search = trim((string) $request->get('q', ''));
        $canManage = in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']);

        $query = Announcement::with('creator')
            ->where('is_active', true)
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at');

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $announcements = $query->paginate(10)->withQueryString();

        return view('home.announcements', compact('announcements', 'category', 'search', 'canManage'));
    }

    /**
     * Simpan Pengumuman Baru (Admin / Pimpinan / Kasubag / Operator)
     */
    public function storeAnnouncement(Request $request)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            abort(403, 'Hanya Admin, Pimpinan, Kasubag, atau Operator yang dapat menerbitkan pengumuman.');
        }

        Announcement::ensureTableExists();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|in:umum,kepegawaian,penting,agenda',
            'is_pinned' => 'nullable|boolean',
        ]);

        Announcement::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'is_pinned' => $request->boolean('is_pinned'),
            'is_active' => true,
            'published_at' => Carbon::now('Asia/Makassar'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('home.announcements')->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    /**
     * Hapus Pengumuman
     */
    public function destroyAnnouncement($id)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])) {
            abort(403);
        }

        Announcement::ensureTableExists();
        Announcement::findOrFail($id)->delete();

        return redirect()->route('home.announcements')->with('success', 'Pengumuman berhasil dihapus.');
    }
}
