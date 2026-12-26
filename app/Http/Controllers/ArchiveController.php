<?php

namespace App\Http\Controllers;

use App\Models\AssignmentLetter;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\PiketPublication;
use App\Models\Setting;
use App\Models\TravelReport;
use App\Models\TukinCalculation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    protected function isPrivileged(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator'])
            || $user->canManageTukin()
            || $user->hasRole('Ketua GM');
    }

    /**
     * 1. Arsip Pribadi (Dokumen Pribadi Pegawai: Slip Tukin, Laporan Harian SKP, ST Pribadi, Perjadin Pribadi, Cuti)
     */
    public function pribadi()
    {
        $user = auth()->user();

        $agendas = DailyAgenda::where('user_id', $user->id)
            ->whereNotNull('realization_submitted_at')
            ->orderBy('date', 'desc')
            ->take(30)
            ->get();

        $assignments = AssignmentLetter::whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->orderBy('date', 'desc')
            ->take(30)
            ->get();

        $formalLetters = $user->letters()
            ->regular()
            ->orderBy('date_start', 'desc')
            ->take(30)
            ->get();

        $travelReports = TravelReport::where('user_id', $user->id)
            ->orderBy('start_date', 'desc')
            ->take(20)
            ->get();

        $leaves = LeaveRequest::where('user_id', $user->id)
            ->orderBy('start_date', 'desc')
            ->take(20)
            ->get();

        $currentMonth = Carbon::now('Asia/Makassar')->translatedFormat('F Y');
        $currentPeriod = Carbon::now('Asia/Makassar')->format('Y-m');

        return view('arsip.pribadi', compact(
            'user',
            'agendas',
            'assignments',
            'formalLetters',
            'travelReports',
            'leaves',
            'currentMonth',
            'currentPeriod'
        ));
    }

    /**
     * 2. Arsip Surat (Arsip SK, Surat Tugas Formal & Surat Tugas Cepat)
     */
    public function surat(Request $request)
    {
        $user = auth()->user();
        $isPrivileged = $this->isPrivileged($user);

        $type = $request->get('type', 'all'); // all, SK, ST
        $category = $request->get('category', 'all'); // all, DLK, DLP, DLN
        $month = $request->get('month', '');
        $q = trim((string) $request->get('q', ''));

        $lettersQuery = Letter::regular()->with('users')->orderByDesc('date_start')->orderByDesc('id');

        if (!$isPrivileged) {
            $lettersQuery->where(function ($sub) use ($user) {
                $sub->whereHas('users', fn ($u) => $u->where('users.id', $user->id))
                    ->orWhere('status', 'Approved');
            });
        }

        if ($type !== 'all') {
            $lettersQuery->where('type', $type);
        }
        if ($category !== 'all') {
            $lettersQuery->where('category', $category);
        }
        if ($month !== '') {
            $lettersQuery->where('date_start', 'like', "{$month}%");
        }
        if ($q !== '') {
            $lettersQuery->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('number', 'like', "%{$q}%")
                    ->orWhere('sk_number', 'like', "%{$q}%")
                    ->orWhere('purpose', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%");
            });
        }

        $letters = $lettersQuery->paginate(15)->withQueryString();

        $assignmentsQuery = AssignmentLetter::with('users')->orderByDesc('date');
        if (!$isPrivileged) {
            $assignmentsQuery->where(function ($sub) use ($user) {
                $sub->where('is_private', false)
                    ->orWhereHas('users', fn ($u) => $u->where('users.id', $user->id));
            });
        }
        if ($month !== '') {
            $assignmentsQuery->where('date', 'like', "{$month}%");
        }
        if ($q !== '') {
            $assignmentsQuery->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }
        $assignments = $assignmentsQuery->take(20)->get();

        return view('arsip.surat', compact('letters', 'assignments', 'type', 'category', 'month', 'q', 'isPrivileged'));
    }

    /**
     * 3. Arsip Kepegawaian (SK Kepegawaian, Arsip Cuti ASN, Arsip Slip/Periode Tukin Final, Data Kepegawaian)
     */
    public function kepegawaian(Request $request)
    {
        $user = auth()->user();
        $isPrivileged = $this->isPrivileged($user);
        $q = trim((string) $request->get('q', ''));

        // SK Kepegawaian
        $skQuery = Letter::regular()->with('users')->where('type', 'SK')->orderByDesc('date_start');
        if (!$isPrivileged) {
            $skQuery->where(function ($sub) use ($user) {
                $sub->whereHas('users', fn ($u) => $u->where('users.id', $user->id))
                    ->orWhere('status', 'Approved');
            });
        }
        if ($q !== '') {
            $skQuery->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('sk_number', 'like', "%{$q}%"));
        }
        $skLetters = $skQuery->take(25)->get();

        // Arsip Cuti ASN
        $leavesQuery = LeaveRequest::orderByDesc('start_date');
        if (!$isPrivileged) {
            $leavesQuery->where('user_id', $user->id);
        }
        if ($q !== '') {
            $leavesQuery->where(fn ($sub) => $sub->where('employee_name', 'like', "%{$q}%")->orWhere('request_number', 'like', "%{$q}%"));
        }
        $leaveArchives = $leavesQuery->take(25)->get();

        // Arsip Periode Tukin (yang sudah tersimpan)
        $tukinPeriods = TukinCalculation::select('period')
            ->distinct()
            ->orderBy('period', 'desc')
            ->take(12)
            ->pluck('period')
            ->map(function ($period) {
                return [
                    'period' => $period,
                    'label' => Carbon::parse($period . '-01')->translatedFormat('F Y'),
                    'approved' => TukinCalculation::isPeriodApproved($period),
                    'info' => TukinCalculation::getPeriodApprovalInfo($period),
                ];
            });

        // Ringkasan Pegawai (Admin/Pimpinan/Kasubag)
        $employees = $isPrivileged
            ? User::realPegawai()->with('jobClass')
                ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('nip', 'like', "%{$q}%")))
                ->orderBy('name')
                ->take(30)
                ->get()
            : collect([$user->load('jobClass')]);

        return view('arsip.kepegawaian', compact('skLetters', 'leaveArchives', 'tukinPeriods', 'employees', 'q', 'isPrivileged', 'user'));
    }

    /**
     * 4. Arsip Kedinasan (Laporan Perjalanan Dinas, Arsip Rapat & Notula, Publikasi Jadwal Piket)
     */
    public function kedinasan(Request $request)
    {
        $user = auth()->user();
        $isPrivileged = $this->isPrivileged($user);
        $q = trim((string) $request->get('q', ''));

        $travelQuery = TravelReport::with('user')->orderByDesc('start_date');
        if (!$isPrivileged) {
            $travelQuery->where('user_id', $user->id);
        }
        if ($q !== '') {
            $travelQuery->where(fn ($sub) => $sub->where('activity_name', 'like', "%{$q}%")->orWhere('st_number', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%"));
        }
        $travelReports = $travelQuery->take(25)->get();

        $meetingsQuery = Meeting::orderByDesc('date');
        if (!$isPrivileged) {
            $meetingsQuery->where(function ($sub) use ($user) {
                $sub->where('target_type', 'all')
                    ->orWhere('target_type', 'All')
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id));
            });
        }
        if ($q !== '') {
            $meetingsQuery->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('location_name', 'like', "%{$q}%"));
        }
        $meetings = $meetingsQuery->take(25)->get();

        $piketPublications = collect();
        try {
            $piketPublications = PiketPublication::with('unit')->orderByDesc('year')->orderByDesc('effective_date')->take(15)->get();
        } catch (\Throwable $e) {}

        return view('arsip.kedinasan', compact('travelReports', 'meetings', 'piketPublications', 'q', 'isPrivileged'));
    }

    /**
     * 5. Pencarian Arsip Terpadu
     */
    public function pencarian(Request $request)
    {
        $user = auth()->user();
        $isPrivileged = $this->isPrivileged($user);
        $q = trim((string) $request->get('q', ''));
        $kategori = $request->get('kategori', 'all');
        $month = $request->get('month', '');

        $results = collect();
        $hasSearched = $q !== '' || $month !== '' || $kategori !== 'all';

        if ($hasSearched) {
            // 1. Arsip Surat (SK & ST)
            if (in_array($kategori, ['all', 'surat', 'kepegawaian'])) {
                $letters = Letter::regular()
                    ->when(!$isPrivileged, fn ($qr) => $qr->where(fn ($s) => $s->whereHas('users', fn ($u) => $u->where('users.id', $user->id))->orWhere('status', 'Approved')))
                    ->when($kategori === 'kepegawaian', fn ($qr) => $qr->where('type', 'SK'))
                    ->when($month !== '', fn ($qr) => $qr->where('date_start', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('number', 'like', "%{$q}%")->orWhere('sk_number', 'like', "%{$q}%")->orWhere('purpose', 'like', "%{$q}%")))
                    ->orderByDesc('date_start')
                    ->take(20)
                    ->get();

                foreach ($letters as $l) {
                    $results->push([
                        'kategori' => $l->type === 'SK' ? 'Arsip Kepegawaian' : 'Arsip Surat',
                        'badge' => $l->type ?: 'Surat',
                        'title' => $l->title ?: ($l->number ?: 'Surat Dinas'),
                        'meta' => 'No: ' . ($l->number ?: ($l->sk_number ?: '-')) . ' • ' . ($l->date_start ? $l->date_start->translatedFormat('d M Y') : '-'),
                        'date' => $l->date_start ? $l->date_start->toDateString() : '',
                        'url' => route('letters.show', $l->id),
                        'download_url' => $l->type === 'SK' ? route('letters.pdf_sk', $l->id) : route('letters.pdf_st', $l->id),
                    ]);
                }
            }

            // 2. Arsip Pribadi (Laporan Harian SKP & Surat Tugas Cepat)
            if (in_array($kategori, ['all', 'pribadi'])) {
                $agendas = DailyAgenda::where('user_id', $user->id)
                    ->whereNotNull('realization_submitted_at')
                    ->when($month !== '', fn ($qr) => $qr->where('date', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('date', 'like', "%{$q}%")->orWhere('leader_feedback', 'like', "%{$q}%")->orWhere('activity_plan', 'like', "%{$q}%")->orWhere('activity_realization', 'like', "%{$q}%")))
                    ->orderByDesc('date')
                    ->take(15)
                    ->get();

                foreach ($agendas as $ag) {
                    $results->push([
                        'kategori' => 'Arsip Pribadi',
                        'badge' => 'Laporan SKP',
                        'title' => 'Laporan Harian SKP - ' . Carbon::parse($ag->date)->translatedFormat('d F Y'),
                        'meta' => 'Status: Terealisasi' . ($ag->leader_rating ? ' • Nilai: ' . $ag->leader_rating : ''),
                        'date' => $ag->date,
                        'url' => route('agenda.index', ['date' => $ag->date]),
                        'download_url' => route('evidence.download', ['date' => $ag->date]),
                    ]);
                }

                $assignments = AssignmentLetter::query()
                    ->when(!$isPrivileged, fn ($qr) => $qr->whereHas('users', fn ($u) => $u->where('users.id', $user->id)))
                    ->when($month !== '', fn ($qr) => $qr->where('date', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%")))
                    ->orderByDesc('date')
                    ->take(15)
                    ->get();

                foreach ($assignments as $st) {
                    $results->push([
                        'kategori' => 'Arsip Surat',
                        'badge' => 'ST Cepat',
                        'title' => $st->title,
                        'meta' => 'Tanggal: ' . Carbon::parse($st->date)->translatedFormat('d M Y'),
                        'date' => $st->date,
                        'url' => route('arsip.surat'),
                        'download_url' => route('assign.pdf', $st->id),
                    ]);
                }
            }

            // 3. Arsip Kedinasan (Perjadin & Rapat)
            if (in_array($kategori, ['all', 'kedinasan'])) {
                $travels = TravelReport::query()
                    ->when(!$isPrivileged, fn ($qr) => $qr->where('user_id', $user->id))
                    ->when($month !== '', fn ($qr) => $qr->where('start_date', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('activity_name', 'like', "%{$q}%")->orWhere('st_number', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%")))
                    ->orderByDesc('start_date')
                    ->take(15)
                    ->get();

                foreach ($travels as $tr) {
                    $results->push([
                        'kategori' => 'Arsip Kedinasan',
                        'badge' => 'Perjadin',
                        'title' => $tr->activity_name,
                        'meta' => ($tr->employee_name ?: '-') . ' • ' . ($tr->location ?: '-') . ' • ' . ($tr->st_number ?: '-'),
                        'date' => optional($tr->start_date)->toDateString() ?? '',
                        'url' => route('travel-reports.show', $tr->id),
                        'download_url' => route('travel-reports.pdf', $tr->id),
                    ]);
                }

                $meetings = Meeting::query()
                    ->when($month !== '', fn ($qr) => $qr->where('date', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('location_name', 'like', "%{$q}%")))
                    ->orderByDesc('date')
                    ->take(15)
                    ->get();

                foreach ($meetings as $mt) {
                    $results->push([
                        'kategori' => 'Arsip Kedinasan',
                        'badge' => 'Rapat',
                        'title' => $mt->title,
                        'meta' => Carbon::parse($mt->date)->translatedFormat('d M Y') . ' • ' . ($mt->location_name ?? '-'),
                        'date' => $mt->date,
                        'url' => route('arsip.kedinasan'),
                        'download_url' => route('admin.meetings.download-attendance', $mt->id),
                    ]);
                }
            }

            // 4. Arsip Kepegawaian (Cuti)
            if (in_array($kategori, ['all', 'kepegawaian'])) {
                $leaves = LeaveRequest::query()
                    ->when(!$isPrivileged, fn ($qr) => $qr->where('user_id', $user->id))
                    ->when($month !== '', fn ($qr) => $qr->where('start_date', 'like', "{$month}%"))
                    ->when($q !== '', fn ($qr) => $qr->where(fn ($s) => $s->where('employee_name', 'like', "%{$q}%")->orWhere('request_number', 'like', "%{$q}%")->orWhere('reason', 'like', "%{$q}%")))
                    ->orderByDesc('start_date')
                    ->take(15)
                    ->get();

                foreach ($leaves as $lv) {
                    $results->push([
                        'kategori' => 'Arsip Kepegawaian',
                        'badge' => 'Cuti ASN',
                        'title' => ($lv->employee_name ?? '-') . ' - ' . ($lv->leave_type_label ?? $lv->leave_type),
                        'meta' => 'No: ' . ($lv->request_number ?? '-') . ' • Status: ' . strtoupper((string) $lv->status),
                        'date' => optional($lv->start_date)->toDateString() ?? '',
                        'url' => route('leaves.show', $lv->id),
                        'download_url' => route('leaves.pdf', $lv->id),
                    ]);
                }
            }
        }

        $results = $results->sortByDesc('date')->values();

        return view('arsip.pencarian', compact('results', 'q', 'kategori', 'month', 'hasSearched'));
    }
}
