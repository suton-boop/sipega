<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AttendanceLog;
use App\Models\DailyAgenda;
use App\Models\DailyAgendaItem;
use App\Models\LeaveRequest;
use App\Models\Letter;
use App\Models\Setting;
use App\Models\TravelReport;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class EvidenceController extends Controller
{
    /**
     * SIPEGA: Menu Bukti Fisik (Laporan Realisasi & SKP)
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $date = $request->get('date', Carbon::today('Asia/Makassar')->format('Y-m-d'));
        
        $agenda = DailyAgenda::with('items')
            ->where('user_id', $user->id)
            ->where('date', $date)
            ->first();

        // Statistik Cepat
        $stats = [
            'total' => $agenda ? $agenda->items->count() : 0,
            'completed' => $agenda ? $agenda->items->where('status', 'completed')->count() : 0,
            'progress' => $agenda ? $agenda->items->where('status', 'progress')->count() : 0,
        ];

        return view('evidence.index', compact('agenda', 'user', 'date', 'stats'));
    }

    /**
     * Simpan Bukti Fisik (Foto & Teks) per Item Kegiatan
     */
    public function update(Request $request, $itemId)
    {
        $user = auth()->user();
        $now = Carbon::now('Asia/Makassar');
        
        $request->validate([
            'proof_text' => 'nullable|string',
            'proof_file' => 'nullable|image|max:3072', // Max 3MB
            'status' => 'required|in:completed,progress,changed',
            'workflow_phase' => 'required|in:Tujuan,Rencana,Prioritas,Kerja,Pantau,Evaluasi,Perbaiki',
            'evaluation_notes' => 'nullable|string',
            'improvement_plan' => 'nullable|string'
        ]);

        $item = DailyAgendaItem::findOrFail($itemId);
        $agenda = $item->dailyAgenda;

        if ($agenda->user_id !== $user->id) {
            abort(403);
        }

        $dbPath = $item->proof_file_path;

        if ($request->hasFile('proof_file')) {
            $file = $request->file('proof_file');
            $filename = 'evidence_' . $user->id . '_' . $itemId . '_' . time() . '.jpg';
            $path = storage_path('app/public/evidences/' . $filename);

            if (!file_exists(storage_path('app/public/evidences'))) {
                mkdir(storage_path('app/public/evidences'), 0777, true);
            }

            $manager = new ImageManager(new Driver());
            $image = $manager->read($file->getRealPath());
            $image->scaleDown(width: 1200);

            // Watermark SIPEGA-Elite
            $watermarkText = "SIKLUS KERJA: " . strtoupper($request->workflow_phase) . "\nPegawai: " . $user->name . "\nWaktu: " . $now->format('d/m/Y H:i') . " WITA";
            
            $image->drawRectangle(0, 0, function ($rectangle) {
                $rectangle->size(1200, 100);
                $rectangle->background('rgba(0,0,0,0.6)');
            });

            $image->text($watermarkText, 30, 20, function($font) {
                $font->file(3); // Default font
                $font->color('#ffffff');
                $font->size(16);
                $font->valign('top');
                $font->lineHeight(1.4);
            });

            $image->toJpeg(75)->save($path);
            $dbPath = 'evidences/' . $filename;
        }

        $item->update([
            'status' => $request->status,
            'proof_text' => $request->proof_text,
            'proof_file_path' => $dbPath,
            'workflow_phase' => $request->workflow_phase,
            'evaluation_notes' => $request->evaluation_notes,
            'improvement_plan' => $request->improvement_plan,
            'realization_notes' => $request->proof_text // Sync for compatibility
        ]);

        // Auto-update parent status
        if ($agenda->items()->where('status', 'pending')->count() === 0) {
            $agenda->update(['realization_submitted_at' => $now]);
        }

        return back()->with('success', 'Bukti fisik berhasil diperbarui! 📄✅');
    }

    /**
     * Cetak Bukti Fisik / Laporan Realisasi SKP (PDF)
     */
    public function downloadPdf(Request $request)
    {
        $user = auth()->user();
        $date = $request->get('date', Carbon::today('Asia/Makassar')->format('Y-m-d'));
        $now = Carbon::now('Asia/Makassar');

        // Check 15:00 constraint (Optional, simplified)
        if ($date === $now->format('Y-m-d') && $now->hour < 15 && Setting::get('is_realization_open_anytime') !== '1') {
            // return back()->with('error', 'Laporan Realisasi baru dapat dicetak setelah jam 15:00 WITA.');
        }

        $agenda = DailyAgenda::with('items')
            ->where('user_id', $user->id)
            ->where('date', $date)
            ->first();

        if (!$agenda) {
            return back()->with('error', 'Data agenda tidak ditemukan untuk tanggal tersebut.');
        }

        $useSignature = $request->boolean('use_signature', true);
        $signatureBase64 = $useSignature ? $user->getSignatureDataUri() : null;

        $pdf = Pdf::loadView('pdf.daily_report', [
            'agenda' => $agenda,
            'user' => $user,
            'date' => Carbon::parse($date)->translatedFormat('l, d F Y'),
            'print_time' => $now->format('d/m/Y H:i:s'),
            'signatureBase64' => $signatureBase64,
        ]);

        return $pdf->setPaper('a4', 'portrait')->download('LAPORAN_HARIAN_' . $user->name . '_' . $date . '.pdf');
    }

    /**
     * Submenu Pimpinan & Kepegawaian: Monitoring Bukti Fisik Pegawai Bulanan
     */
    public function monthlyMonitoring(Request $request)
    {
        $this->authorizeMonthlyMonitoring();

        $data = $this->buildMonthlyEvidenceData($request);

        return view('evidence.monthly', $data);
    }

    /**
     * Rincian Lengkap Bukti Fisik 1 Pegawai pada Bulan Terpilih
     */
    public function monthlyMonitoringDetail(Request $request, int $userId)
    {
        $this->authorizeMonthlyMonitoring();
        Carbon::setLocale('id');

        $targetUser = User::findOrFail($userId);
        $month = $this->resolveMonthInput($request->get('month'));
        $startOfMonth = Carbon::parse($month . '-01', 'Asia/Makassar')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $startStr = $startOfMonth->toDateString();
        $endStr = $endOfMonth->toDateString();

        $agendas = DailyAgenda::with(['items.attachments'])
            ->where('user_id', $targetUser->id)
            ->whereBetween('date', [$startStr, $endStr])
            ->orderByDesc('date')
            ->get();

        $formalSTs = $this->getApprovedSTsForUserInMonth($targetUser, $startStr, $endStr);
        $travelReports = TravelReport::with('letter')
            ->where('user_id', $targetUser->id)
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('start_date', [$startStr, $endStr])
                    ->orWhereBetween('created_at', [$startStr . ' 00:00:00', $endStr . ' 23:59:59']);
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $attendanceProofs = AttendanceLog::where('user_id', $targetUser->id)
            ->whereBetween('date', [$startStr, $endStr])
            ->whereNotNull('proof_file_path')
            ->where('proof_file_path', '!=', '')
            ->orderByDesc('date')
            ->get();

        $leaveAttachments = LeaveRequest::where('user_id', $targetUser->id)
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->whereNotNull('attachment_path')
            ->where('attachment_path', '!=', '')
            ->orderByDesc('start_date')
            ->get();

        $summary = $this->summarizeUserMonthlyEvidence(
            $targetUser,
            $agendas,
            $formalSTs,
            $travelReports,
            $attendanceProofs,
            $leaveAttachments
        );

        return view('evidence.monthly_detail', [
            'targetUser' => $targetUser,
            'month' => $month,
            'monthLabel' => $startOfMonth->translatedFormat('F Y'),
            'agendas' => $agendas,
            'formalSTs' => $formalSTs,
            'travelReports' => $travelReports,
            'attendanceProofs' => $attendanceProofs,
            'leaveAttachments' => $leaveAttachments,
            'summary' => $summary,
        ]);
    }

    /**
     * Cetak PDF Rekap Monitoring Bukti Fisik Bulanan Seluruh Pegawai
     */
    public function monthlyMonitoringPdf(Request $request)
    {
        $this->authorizeMonthlyMonitoring();

        $data = $this->buildMonthlyEvidenceData($request, false);
        $pdf = Pdf::loadView('pdf.monthly_evidence_recap', $data);
        $pdf->setPaper('a4', 'landscape');
        $pdf->setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'dpi' => 150,
        ]);

        return $pdf->download('Monitoring_Bukti_Fisik_Bulanan_' . $data['month'] . '.pdf');
    }

    /**
     * Pastikan hanya level Pimpinan & Kepegawaian (serta pemegang izin laporan/evaluasi) yang dapat mengakses.
     */
    private function authorizeMonthlyMonitoring(): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(401);
        }

        $allowed = $user->isPimpinanOrAdmin()
            || $user->isOperatorKepegawaian()
            || $user->hasRole('Ketua GM');

        if (!$allowed) {
            try {
                if ($user->hasPermissionTo('view_reports') || $user->hasPermissionTo('evaluate_agenda')) {
                    $allowed = true;
                }
            } catch (\Throwable $e) {
            }
        }

        if (!$allowed) {
            abort(403, 'Akses ditolak. Menu monitoring bukti fisik bulanan hanya untuk level Pimpinan dan Kepegawaian.');
        }
    }

    /**
     * Normalisasi parameter bulan YYYY-MM.
     */
    private function resolveMonthInput(?string $monthInput): string
    {
        if ($monthInput && preg_match('/^\d{4}-\d{2}$/', trim($monthInput))) {
            return trim($monthInput);
        }

        return Carbon::now('Asia/Makassar')->format('Y-m');
    }

    /**
     * Kompilasi rekap bukti fisik bulanan seluruh pegawai sesuai filter.
     */
    private function buildMonthlyEvidenceData(Request $request, bool $paginate = true): array
    {
        Carbon::setLocale('id');
        $month = $this->resolveMonthInput($request->get('month'));
        $startOfMonth = Carbon::parse($month . '-01', 'Asia/Makassar')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $startStr = $startOfMonth->toDateString();
        $endStr = $endOfMonth->toDateString();

        $gugusMutu = $request->get('gugus_mutu', '');
        $completeness = $request->get('completeness', '');
        $search = trim((string) $request->get('search', ''));

        $empQuery = User::realPegawai()->where('is_active', true)->orderBy('name');
        if ($gugusMutu !== '') {
            $empQuery->where('gugus_mutu', $gugusMutu);
        }
        if ($search !== '') {
            $empQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }
        $employees = $empQuery->get();

        $agendasByUser = DailyAgenda::with(['items.attachments'])
            ->whereBetween('date', [$startStr, $endStr])
            ->whereIn('user_id', $employees->pluck('id'))
            ->get()
            ->groupBy('user_id');

        $travelReportsByUser = TravelReport::whereIn('user_id', $employees->pluck('id'))
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('start_date', [$startStr, $endStr])
                    ->orWhereBetween('created_at', [$startStr . ' 00:00:00', $endStr . ' 23:59:59']);
            })
            ->get()
            ->groupBy('user_id');

        $attendanceProofsByUser = AttendanceLog::whereIn('user_id', $employees->pluck('id'))
            ->whereBetween('date', [$startStr, $endStr])
            ->whereNotNull('proof_file_path')
            ->where('proof_file_path', '!=', '')
            ->get()
            ->groupBy('user_id');

        $leaveAttachmentsByUser = LeaveRequest::whereIn('user_id', $employees->pluck('id'))
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->whereNotNull('attachment_path')
            ->where('attachment_path', '!=', '')
            ->get()
            ->groupBy('user_id');

        $monthApprovedSTs = Letter::regular()
            ->where('type', 'ST')
            ->where('status', 'Approved')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(function ($sub) use ($startStr, $endStr) {
                    $sub->whereDate('date_start', '<=', $endStr)
                        ->whereRaw('COALESCE(date_end, date_start) >= ?', [$startStr]);
                })->orWhereHas('users', function ($u) {
                    $u->whereNotNull('letter_user.execution_dates_list');
                });
            })
            ->with('users')
            ->get();

        $allRows = $employees->map(function (User $emp) use (
            $agendasByUser,
            $monthApprovedSTs,
            $travelReportsByUser,
            $attendanceProofsByUser,
            $leaveAttachmentsByUser,
            $startStr,
            $endStr
        ) {
            $empAgendas = $agendasByUser->get($emp->id, collect());
            $empTravels = $travelReportsByUser->get($emp->id, collect());
            $empAttProofs = $attendanceProofsByUser->get($emp->id, collect());
            $empLeaveAtts = $leaveAttachmentsByUser->get($emp->id, collect());

            $empSTs = $monthApprovedSTs->filter(function ($st) use ($emp, $startStr, $endStr) {
                if (!$st->users->contains('id', $emp->id)) {
                    return false;
                }
                foreach ($st->getExecutionDatesForUser($emp->id) as $dStr) {
                    if ($dStr >= $startStr && $dStr <= $endStr) {
                        return true;
                    }
                }

                return false;
            })->values();

            return $this->summarizeUserMonthlyEvidence(
                $emp,
                $empAgendas,
                $empSTs,
                $empTravels,
                $empAttProofs,
                $empLeaveAtts
            );
        });

        $stats = [
            'total_employees' => $allRows->count(),
            'complete_count' => $allRows->where('completeness_status', 'lengkap')->count(),
            'partial_count' => $allRows->where('completeness_status', 'sebagian')->count(),
            'empty_count' => $allRows->where('completeness_status', 'kosong')->count(),
            'total_skp_files' => $allRows->sum('total_skp_evidence'),
            'total_travel_reports' => $allRows->sum('travel_reports_count'),
            'avg_completeness' => $allRows->count() > 0 ? round($allRows->avg('completeness_pct'), 1) : 0,
        ];

        $filtered = $allRows;
        if (in_array($completeness, ['lengkap', 'sebagian', 'kosong'], true)) {
            $filtered = $filtered->where('completeness_status', $completeness)->values();
        }

        $sorted = $filtered->sortBy([
            ['completeness_pct', 'desc'],
            ['total_all_evidence', 'desc'],
            fn ($a, $b) => strcmp($a['user']->name, $b['user']->name),
        ])->values();

        if ($paginate) {
            $perPage = 20;
            $page = max(1, (int) $request->get('page', 1));
            $pagedItems = $sorted->slice(($page - 1) * $perPage, $perPage)->values();
            $rows = new \Illuminate\Pagination\LengthAwarePaginator(
                $pagedItems,
                $sorted->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $rows = $sorted;
        }

        $gugusMutuList = User::realPegawai()
            ->where('is_active', true)
            ->whereNotNull('gugus_mutu')
            ->where('gugus_mutu', '!=', '')
            ->distinct()
            ->pluck('gugus_mutu')
            ->sort();

        return [
            'rows' => $rows,
            'stats' => $stats,
            'month' => $month,
            'monthLabel' => $startOfMonth->translatedFormat('F Y'),
            'gugusMutuList' => $gugusMutuList,
            'gugusMutu' => $gugusMutu,
            'completeness' => $completeness,
            'search' => $search,
        ];
    }

    /**
     * Ambil daftar Surat Tugas Approved milik 1 pegawai pada bulan tertentu.
     */
    private function getApprovedSTsForUserInMonth(User $emp, string $startStr, string $endStr)
    {
        return $emp->letters()
            ->regular()
            ->where('type', 'ST')
            ->where('status', 'Approved')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(function ($sub) use ($startStr, $endStr) {
                    $sub->whereDate('date_start', '<=', $endStr)
                        ->whereRaw('COALESCE(date_end, date_start) >= ?', [$startStr]);
                })->orWhereNotNull('letter_user.execution_dates_list');
            })
            ->with('users')
            ->get()
            ->filter(function ($st) use ($emp, $startStr, $endStr) {
                foreach ($st->getExecutionDatesForUser($emp->id) as $dStr) {
                    if ($dStr >= $startStr && $dStr <= $endStr) {
                        return true;
                    }
                }

                return false;
            })
            ->values();
    }

    /**
     * Hitung ringkasan bukti fisik bulanan untuk satu pegawai.
     */
    private function summarizeUserMonthlyEvidence(
        User $emp,
        $agendas,
        $formalSTs,
        $travelReports,
        $attendanceProofs,
        $leaveAttachments
    ): array {
        $agendaDays = $agendas->count();
        $realizedDays = $agendas->filter(fn ($a) => !empty($a->realization_submitted_at))->count();
        $evaluatedDays = $agendas->filter(fn ($a) => $a->leader_rating !== null)->count();

        $allItems = $agendas->flatMap(fn ($a) => $a->items ?? collect());
        $itemsTotal = $allItems->count();
        $itemsCompleted = $allItems->where('status', 'completed')->count();

        $imageProofCount = 0;
        $pdfProofCount = 0;
        $driveLinkCount = 0;
        $attachmentCount = 0;
        $itemsWithEvidence = 0;

        foreach ($allItems as $item) {
            $path = strtolower((string) ($item->proof_file_path ?? ''));
            $isImage = $path !== '' && preg_match('/\.(jpg|jpeg|png|webp)$/', $path);
            $isPdf = $path !== '' && str_ends_with($path, '.pdf');
            $hasDrive = !empty($item->drive_link) || !empty($item->drive_file_id);
            $attCnt = $item->attachments ? $item->attachments->count() : 0;

            if ($isImage) {
                $imageProofCount++;
            }
            if ($isPdf) {
                $pdfProofCount++;
            }
            if ($hasDrive) {
                $driveLinkCount++;
            }
            $attachmentCount += $attCnt;

            if ($path !== '' || $hasDrive || $attCnt > 0) {
                $itemsWithEvidence++;
            }
        }

        $stCount = $formalSTs->count();
        $stReportedCount = 0;
        $pivotPhotoCount = 0;

        foreach ($formalSTs as $st) {
            $participant = $st->users->firstWhere('id', $emp->id);
            $pivot = $participant?->pivot;
            if (!empty($pivot?->report_photo_1)) {
                $pivotPhotoCount++;
            }
            if (!empty($pivot?->report_photo_2)) {
                $pivotPhotoCount++;
            }

            $hasPivot = (!empty($pivot?->report_text) && !empty($pivot?->report_photo_1))
                || in_array(strtolower((string) ($pivot?->report_status ?? '')), ['submitted', 'approved'], true);

            $hasTr = $travelReports->contains(function ($tr) use ($st) {
                return (int) $tr->letter_id === (int) $st->id
                    || (!empty($st->number) && trim((string) $tr->st_number) === trim((string) $st->number));
            });

            if ($hasPivot || $hasTr) {
                $stReportedCount++;
            }
        }

        $travelReportsCount = $travelReports->count();
        $travelPhotosCount = $pivotPhotoCount + $travelReports->sum(function ($tr) {
            return is_array($tr->photos) ? count($tr->photos) : 0;
        });

        $attendanceProofCount = $attendanceProofs->count();
        $leaveAttachmentCount = $leaveAttachments->count();

        $totalSkpEvidence = $imageProofCount + $pdfProofCount + $attachmentCount;
        $totalAllEvidence = $totalSkpEvidence + $travelReportsCount + $attendanceProofCount + $leaveAttachmentCount;

        // Hitung persentase kelengkapan bukti fisik bulanan
        $skpPct = 0.0;
        if ($itemsTotal > 0) {
            $itemRatio = $itemsWithEvidence / $itemsTotal;
            $realizationPart = $realizedDays > 0 ? 30.0 : 0.0;
            $skpPct = $realizationPart + ($itemRatio * 70.0);
        } elseif ($realizedDays > 0) {
            $skpPct = 50.0;
        }

        if ($stCount > 0) {
            $stRatio = $stReportedCount / $stCount;
            if ($itemsTotal > 0 || $realizedDays > 0) {
                $completenessPct = round(($skpPct * 0.7) + ($stRatio * 100.0 * 0.3), 1);
            } else {
                $completenessPct = round($stRatio * 100.0, 1);
            }
        } else {
            $completenessPct = round($skpPct, 1);
        }

        if ($completenessPct === 0.0 && ($attendanceProofCount > 0 || $leaveAttachmentCount > 0 || $travelReportsCount > 0)) {
            $completenessPct = 50.0;
        }

        $stAllReported = ($stCount === 0) || ($stReportedCount >= $stCount);
        if ($completenessPct >= 80.0 && $stAllReported) {
            $completenessStatus = 'lengkap';
        } elseif ($completenessPct > 0.0 || $agendaDays > 0 || $stCount > 0) {
            $completenessStatus = 'sebagian';
        } else {
            $completenessStatus = 'kosong';
        }

        return [
            'user' => $emp,
            'agenda_days' => $agendaDays,
            'realized_days' => $realizedDays,
            'evaluated_days' => $evaluatedDays,
            'items_total' => $itemsTotal,
            'items_completed' => $itemsCompleted,
            'items_with_evidence' => $itemsWithEvidence,
            'image_proof_count' => $imageProofCount,
            'pdf_proof_count' => $pdfProofCount,
            'drive_link_count' => $driveLinkCount,
            'attachment_count' => $attachmentCount,
            'total_skp_evidence' => $totalSkpEvidence,
            'st_count' => $stCount,
            'st_reported_count' => $stReportedCount,
            'travel_reports_count' => $travelReportsCount,
            'travel_photos_count' => $travelPhotosCount,
            'attendance_proof_count' => $attendanceProofCount,
            'leave_attachment_count' => $leaveAttachmentCount,
            'total_all_evidence' => $totalAllEvidence,
            'completeness_pct' => $completenessPct,
            'completeness_status' => $completenessStatus,
        ];
    }
}
