<?php

namespace App\Services;

use App\Models\AssignmentLetter;
use App\Models\AttendanceLog;
use App\Models\CalendarEvent;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MikPermit;
use App\Models\PiketScheduleAssignment;
use App\Models\TravelReport;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class PerformanceService
{
    private const REPORT_GRACE_WORKDAYS = 3;
    private const MAX_WORKLOAD_BONUS = 5.0;

    /**
     * Tentukan warna capaian resmi SIPEGA berdasarkan skor (0 - 100).
     * > 90: Biru | 76 - 90: Hijau | 61 - 75: Kuning | <= 60: Merah
     */
    public static function determineColor(float $score): string
    {
        if ($score > 90) {
            return 'Biru';
        }
        if ($score >= 76) {
            return 'Hijau';
        }
        if ($score >= 61) {
            return 'Kuning';
        }

        return 'Merah';
    }

    /**
     * Tentukan predikat capaian untuk display / raport.
     */
    public static function determinePredicate(float $score): string
    {
        if ($score > 90) {
            return 'Sangat Baik';
        }
        if ($score >= 76) {
            return 'Baik';
        }
        if ($score >= 61) {
            return 'Cukup';
        }

        return 'Perlu Pembinaan';
    }

    /**
     * Hitung skor performa untuk satu tanggal spesifik.
     * Bobot: Absensi (40%), Agenda & Penilaian (30%), Penugasan / Rapat / Perjadin (30%).
     */
    public function calculateForUser(User $user, $date = null, ?array $context = null): array
    {
        $date = $date ? Carbon::parse($date)->format('Y-m-d') : Carbon::today('Asia/Makassar')->format('Y-m-d');
        $checkDate = Carbon::parse($date)->startOfDay();
        $todayStr = Carbon::today('Asia/Makassar')->format('Y-m-d');

        $holidays = $context['holidays'] ?? null;
        $isHoliday = $context['is_holiday'] ?? (
            $checkDate->isWeekend() ||
            CalendarEvent::whereDate('date', $date)->whereIn('type', ['Holiday', 'Shared Leave'])->exists()
        );

        // Cek Surat Tugas (Formal & Cepat) dan Cuti Disetujui pada tanggal tersebut
        $activeFormalSTs = $user->letters()
            ->where('type', 'ST')
            ->where('status', 'Approved')
            ->where(function ($q) use ($date) {
                $q->where(function ($sub) use ($date) {
                    $sub->whereDate('date_start', '<=', $date)
                        ->whereRaw('COALESCE(date_end, date_start) >= ?', [$date]);
                })->orWhereNotNull('letter_user.execution_dates_list');
            })
            ->get()
            ->filter(fn ($st) => in_array($date, $st->getExecutionDatesForUser($user->id), true))
            ->values();

        $hasQuickST = AssignmentLetter::whereDate('date', '<=', $date)
            ->whereRaw('COALESCE(end_date, date) >= ?', [$date])
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->exists();

        $hasApprovedLeave = LeaveRequest::where('user_id', $user->id)
            ->whereRaw('LOWER(status) IN (?, ?)', ['approved', 'disetujui'])
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();

        $log = AttendanceLog::where('user_id', $user->id)
            ->whereDate('date', $date)
            ->first();

        $statusUpper = strtoupper(trim((string) ($log->status ?? '')));
        $isDlStatus = in_array($statusUpper, ['DL', 'TUGAS LUAR (ST)', 'DINAS LUAR'], true);
        $isExcusedLogStatus = in_array($statusUpper, ['CUTI', 'SAKIT', 'IZIN', 'LDS', 'LPS', 'LIBUR'], true);

        $hasAnyST = $activeFormalSTs->isNotEmpty() || $hasQuickST;
        $isDlEffective = $hasAnyST || $isDlStatus;
        $isExcusedDay = $isHoliday || $hasApprovedLeave || $isExcusedLogStatus;

        // 1. KOMPONEN ABSENSI (Maks 40)
        $attendanceResult = $this->scoreAttendance(
            $date,
            $checkDate,
            $log,
            $statusUpper,
            $isHoliday,
            $isDlEffective,
            $hasApprovedLeave,
            $isExcusedLogStatus,
            $context
        );
        $attendanceScore = $attendanceResult['score'];
        $isAlpa = $attendanceResult['is_alpa'];

        // 2. KOMPONEN AGENDA HARIAN & PENILAIAN PIMPINAN (Maks 30)
        $agenda = DailyAgenda::withCount([
            'items as completed_items_count' => fn ($q) => $q->where('status', 'completed'),
        ])->where('user_id', $user->id)->whereDate('date', $date)->first();

        $agendaScore = $this->scoreAgenda($agenda, $isExcusedDay, $isDlEffective);
        $completedItemsCount = $agenda
            ? ((int) ($agenda->completed_items_count ?? 0) > 0
                ? (int) $agenda->completed_items_count
                : ($agenda->realization_submitted_at ? 1 : 0))
            : 0;

        // 3. KOMPONEN PENUGASAN / DL / RAPAT / LAPORAN PERJADIN (Maks 30)
        $taskResult = $this->scoreTaskAndMeetings(
            $user,
            $date,
            $checkDate,
            $todayStr,
            $activeFormalSTs,
            $isDlEffective,
            $isExcusedDay,
            $attendanceScore,
            $agenda,
            $holidays
        );
        $taskScore = $taskResult['score'];

        $isPiketDay = PiketScheduleAssignment::where('active_officer_id', $user->id)
            ->whereDate('date', $date)
            ->where('status', '!=', 'absent')
            ->exists();

        $totalScore = round(min(100.0, max(0.0, $attendanceScore + $agendaScore + $taskScore)), 2);
        $color = self::determineColor($totalScore);

        return [
            'score' => $totalScore,
            'color' => $color,
            'predicate' => self::determinePredicate($totalScore),
            'is_holiday' => $isHoliday,
            'is_dl' => $isDlEffective,
            'dl_fulfilled' => $taskResult['dl_fulfilled'],
            'is_excused' => $isExcusedDay,
            'is_alpa' => $isAlpa,
            'is_piket' => $isPiketDay,
            'meetings_attended' => $taskResult['meetings_attended'],
            'meetings_missed' => $taskResult['meetings_missed'],
            'meetings_excused' => $taskResult['meetings_excused'],
            'completed_agenda_items' => $completedItemsCount,
            'task_note' => $taskResult['task_note'],
            'task_issue_type' => $taskResult['task_issue_type'],
            'breakdown' => [
                'attendance' => round($attendanceScore, 2),
                'agenda' => round($agendaScore, 2),
                'task' => round($taskScore, 2),
            ],
        ];
    }

    /**
     * Hitung skor performa agregat periode bulan aktif beserta kredit beban kerja (DL, Rapat, Piket, Agenda padat).
     */
    public function calculatePeriodForUser(User $user, ?string $monthYear = null): array
    {
        $monthYear = $this->resolvePeriodMonth($user, $monthYear);
        $ctx = $this->buildPeriodContext($user, $monthYear);

        $evaluatedDays = [];
        foreach (CarbonPeriod::create($ctx['start_of_month'], $ctx['limit_date']) as $day) {
            $dStr = $day->toDateString();
            if ($day->isWeekend() || in_array($dStr, $ctx['holidays'], true)) {
                continue;
            }

            $hasUserCoreData = $ctx['user_logs']->has($dStr)
                || $ctx['user_agendas']->has($dStr)
                || $ctx['user_meeting_dates']->has($dStr);

            // Jangan penalti hari ini sebelum hari berakhir jika pegawai belum mengirim data hari ini
            if ($dStr === $ctx['today_str'] && !$hasUserCoreData) {
                continue;
            }

            $hasUnitData = $ctx['unit_log_dates']->has($dStr) || $ctx['unit_agenda_dates']->has($dStr);
            $hasUserData = $hasUserCoreData || $ctx['user_dl_dates']->has($dStr);

            if ($hasUnitData || $hasUserData) {
                $evaluatedDays[] = $this->calculateForUser($user, $dStr, [
                    'is_holiday' => false,
                    'has_unit_logs' => $ctx['unit_log_dates']->has($dStr),
                    'holidays' => $ctx['holidays'],
                ]);
            }
        }

        // Jika belum ada hari kerja aktif yang tercatat sama sekali pada periode tersebut, evaluasi hari kerja terakhir / hari ini
        if (empty($evaluatedDays)) {
            $fallback = $this->calculateForUser($user, $ctx['limit_date']->toDateString(), [
                'holidays' => $ctx['holidays'],
            ]);
            $fallback['base_score'] = $fallback['score'];
            $fallback['workload_bonus'] = 0.0;
            $fallback['evaluated_days'] = 0;
            $fallback['period'] = $monthYear;
            $fallback['workload'] = $this->summarizeWorkload([]);

            return $fallback;
        }

        $count = count($evaluatedDays);
        $avgAttendance = round(array_sum(array_map(fn ($d) => $d['breakdown']['attendance'], $evaluatedDays)) / $count, 2);
        $avgAgenda = round(array_sum(array_map(fn ($d) => $d['breakdown']['agenda'], $evaluatedDays)) / $count, 2);
        $avgTask = round(array_sum(array_map(fn ($d) => $d['breakdown']['task'], $evaluatedDays)) / $count, 2);

        $baseScore = round(min(100.0, max(0.0, $avgAttendance + $avgAgenda + $avgTask)), 2);
        $workload = $this->summarizeWorkload($evaluatedDays, $avgAttendance);
        $workloadBonus = $workload['applied_bonus'];

        $totalScore = round(min(100.0, max(0.0, $baseScore + $workloadBonus)), 2);
        $workload['applied_to_score'] = round(max(0.0, $totalScore - $baseScore), 2);

        return [
            'score' => $totalScore,
            'base_score' => $baseScore,
            'workload_bonus' => $workloadBonus,
            'color' => self::determineColor($totalScore),
            'predicate' => self::determinePredicate($totalScore),
            'evaluated_days' => $count,
            'period' => $monthYear,
            'breakdown' => [
                'attendance' => $avgAttendance,
                'agenda' => $avgAgenda,
                'task' => $avgTask,
            ],
            'workload' => $workload,
        ];
    }

    /**
     * Perbarui skor performa pegawai di database.
     */
    public function updateScore(User $user, ?string $date = null): ?array
    {
        if (!$user->isRealPegawai()) {
            return null;
        }

        $result = $date
            ? $this->calculateForUser($user, $date)
            : $this->calculatePeriodForUser($user);

        $updatePayload = [
            'performance_score' => $result['score'],
            'performance_color' => $result['color'],
        ];

        if (empty($user->performance_predicate)) {
            $updatePayload['performance_predicate'] = 'Baik';
        }

        $user->update($updatePayload);

        return $result;
    }

    /**
     * Dapatkan rincian nilai performa dari hari ke hari dalam satu bulan beserta skor kumulatif berjalan.
     */
    public function getDailyTimelineForUser(User $user, ?string $monthYear = null): array
    {
        $monthYear = $this->resolvePeriodMonth($user, $monthYear);
        $ctx = $this->buildPeriodContext($user, $monthYear);

        $rows = [];
        $cumAttendance = 0.0;
        $cumAgenda = 0.0;
        $cumTask = 0.0;
        $evaluatedCount = 0;

        foreach (CarbonPeriod::create($ctx['start_of_month'], $ctx['limit_date']) as $day) {
            $dStr = $day->toDateString();
            if ($day->isWeekend() || in_array($dStr, $ctx['holidays'], true)) {
                continue;
            }

            $log = $ctx['user_logs']->get($dStr);
            $agenda = $ctx['user_agendas']->get($dStr);
            $hasUserCoreData = (bool) ($log || $agenda || $ctx['user_meeting_dates']->has($dStr));
            $hasUserData = $hasUserCoreData || $ctx['user_dl_dates']->has($dStr);
            $hasUnitData = $ctx['unit_log_dates']->has($dStr) || $ctx['unit_agenda_dates']->has($dStr);

            if ($dStr === $ctx['today_str'] && !$hasUserCoreData) {
                continue;
            }

            $calc = $this->calculateForUser($user, $dStr, [
                'is_holiday' => false,
                'has_unit_logs' => $ctx['unit_log_dates']->has($dStr),
                'holidays' => $ctx['holidays'],
            ]);

            $isCounted = $hasUnitData || $hasUserData;
            if ($isCounted) {
                $cumAttendance += $calc['breakdown']['attendance'];
                $cumAgenda += $calc['breakdown']['agenda'];
                $cumTask += $calc['breakdown']['task'];
                $evaluatedCount++;
            }

            $runningScore = $evaluatedCount > 0
                ? round(($cumAttendance + $cumAgenda + $cumTask) / $evaluatedCount, 2)
                : $calc['score'];

            $notes = $this->formatDailyNotes($log, $agenda, $calc, $ctx['unit_log_dates']->has($dStr));

            $rows[] = [
                'date' => $dStr,
                'date_label' => $day->translatedFormat('D, d M Y'),
                'attendance' => $calc['breakdown']['attendance'],
                'agenda' => $calc['breakdown']['agenda'],
                'task' => $calc['breakdown']['task'],
                'daily_score' => $calc['score'],
                'daily_color' => $calc['color'],
                'running_score' => $runningScore,
                'running_color' => self::determineColor($runningScore),
                'is_counted' => $isCounted,
                'is_dl' => $calc['is_dl'],
                'meetings_attended' => $calc['meetings_attended'],
                'meetings_missed' => $calc['meetings_missed'],
                'meetings_excused' => $calc['meetings_excused'],
                'note' => implode(' • ', $notes),
            ];
        }

        $periodSummary = $this->calculatePeriodForUser($user, $monthYear);

        return [
            'period' => $monthYear,
            'period_label' => Carbon::parse($monthYear . '-01')->translatedFormat('F Y'),
            'summary' => $periodSummary,
            'days' => array_reverse($rows), // terbaru di atas untuk tabel
            'chart_days' => $rows, // kronologis untuk grafik
        ];
    }

    /**
     * Hitung skor komponen Absensi (Maks 40).
     */
    private function scoreAttendance(
        string $date,
        Carbon $checkDate,
        ?AttendanceLog $log,
        string $statusUpper,
        bool $isHoliday,
        bool $isDlEffective,
        bool $hasApprovedLeave,
        bool $isExcusedLogStatus,
        ?array $context
    ): array {
        if ($isHoliday || $isDlEffective || $hasApprovedLeave || $isExcusedLogStatus) {
            return ['score' => 40.0, 'is_alpa' => false];
        }

        if ($log) {
            if (str_contains($statusUpper, 'ALPA') || $statusUpper === 'TK') {
                return ['score' => 0.0, 'is_alpa' => true];
            }

            $penaltyMinutes = 0;
            if (($log->tl_minutes ?? 0) > 0) {
                $penaltyMinutes += (int) $log->tl_minutes;
            } elseif (!empty($log->check_in)) {
                $checkInTime = Carbon::parse($log->check_in)->format('H:i:s');
                $checkInDt = Carbon::parse($date . ' ' . $checkInTime);
                $officeStart = Carbon::parse($date . ' 07:30:00');
                if ($checkInDt->gt($officeStart)) {
                    $penaltyMinutes += (int) abs($checkInDt->diffInMinutes($officeStart));
                }
            }

            if (($log->psw_minutes ?? 0) > 0) {
                $penaltyMinutes += (int) $log->psw_minutes;
            }

            $missingScanPenalty = 0;
            if (in_array($statusUpper, ['LD', 'LP', 'LUPA ABSEN DATANG (LD)', 'LUPA ABSEN PULANG (LP)'], true)) {
                $missingScanPenalty = 10;
            }

            return [
                'score' => max(0.0, 40.0 - $penaltyMinutes - $missingScanPenalty),
                'is_alpa' => false,
            ];
        }

        if ($checkDate->isPast() && !$checkDate->isToday()) {
            $hasUnitLogsOnDate = $context['has_unit_logs'] ?? AttendanceLog::whereDate('date', $date)->exists();
            if ($hasUnitLogsOnDate) {
                return ['score' => 0.0, 'is_alpa' => true];
            }
        }

        return ['score' => 40.0, 'is_alpa' => false];
    }

    /**
     * Hitung skor komponen Agenda Harian & Penilaian Pimpinan (Maks 30).
     * Pegawai yang sedang DL/Cuti/Sakit/Izin tidak dirugikan jika tidak mengisi agenda harian kantor,
     * namun nilai eksplisit pimpinan (leader_rating) tetap dihormati bila sudah diberikan.
     */
    private function scoreAgenda(?DailyAgenda $agenda, bool $isExcusedDay, bool $isDlEffective): float
    {
        if ($agenda) {
            if ($agenda->leader_rating !== null) {
                return round(min(30.0, max(0.0, ((float) $agenda->leader_rating / 100) * 30.0)), 2);
            }
            if ($agenda->submitted_at && $agenda->realization_submitted_at) {
                return 30.0;
            }
            if ($isDlEffective || $isExcusedDay) {
                return 30.0;
            }
            if ($agenda->submitted_at) {
                return 15.0;
            }

            return 0.0;
        }

        return ($isExcusedDay || $isDlEffective) ? 30.0 : 0.0;
    }

    /**
     * Hitung skor komponen Penugasan / DL / Undangan Rapat (Maks 30).
     */
    private function scoreTaskAndMeetings(
        User $user,
        string $date,
        Carbon $checkDate,
        string $todayStr,
        Collection $activeFormalSTs,
        bool $isDlEffective,
        bool $isExcusedDay,
        float $attendanceScore,
        ?DailyAgenda $agenda,
        ?array $holidays
    ): array {
        if ($activeFormalSTs->isNotEmpty()) {
            $fulfilled = 0;
            $totalSt = $activeFormalSTs->count();
            $inGraceOnly = false;

            foreach ($activeFormalSTs as $st) {
                $stDates = $st->getExecutionDatesForUser($user->id);
                $stEndDate = !empty($stDates)
                    ? max($stDates)
                    : ($st->date_end ? $st->date_end->toDateString() : ($st->date_start ? $st->date_start->toDateString() : $date));

                $hasPivotReport = (!empty($st->pivot->report_text) && !empty($st->pivot->report_photo_1))
                    || in_array(strtolower((string) ($st->pivot->report_status ?? '')), ['submitted', 'approved'], true);

                $hasTravelReport = TravelReport::where('user_id', $user->id)
                    ->where(function ($q) use ($st) {
                        $q->where('letter_id', $st->id);
                        if (!empty($st->number)) {
                            $q->orWhere('st_number', $st->number);
                        }
                    })
                    ->whereRaw('LOWER(status) IN (?, ?)', ['submitted', 'approved'])
                    ->exists();

                // ST Daring (Model 3) tidak melakukan perjalanan fisik: realisasi agenda pada hari pelaksanaan sah sebagai bukti
                $hasOnlineRealization = $st->st_model === 'model_3'
                    && $agenda !== null
                    && ($agenda->realization_submitted_at !== null || $agenda->leader_rating !== null);

                // Beri masa tenggang 3 hari kerja setelah ST selesai untuk penyusunan Laporan Perjadin
                $reportDeadline = $this->addWorkdays($stEndDate, self::REPORT_GRACE_WORKDAYS, $holidays ?? []);
                $withinGracePeriod = $reportDeadline >= $todayStr;

                if ($hasPivotReport || $hasTravelReport || $hasOnlineRealization || $withinGracePeriod) {
                    $fulfilled++;
                    if (!$hasPivotReport && !$hasTravelReport && !$hasOnlineRealization && $withinGracePeriod) {
                        $inGraceOnly = true;
                    }
                }
            }

            $taskScore = round(($fulfilled / $totalSt) * 30.0, 2);
            $allFulfilled = $fulfilled === $totalSt;

            return [
                'score' => $taskScore,
                'dl_fulfilled' => $allFulfilled,
                'meetings_attended' => 0,
                'meetings_missed' => 0,
                'meetings_excused' => 0,
                'task_issue_type' => $allFulfilled ? null : 'travel_report',
                'task_note' => !$allFulfilled
                    ? 'Ada laporan tugas / perjalanan dinas melewati batas waktu yang belum dikirim'
                    : ($inGraceOnly
                        ? 'Dinas Luar aktif (dalam tenggang pelaporan ' . self::REPORT_GRACE_WORKDAYS . ' hari kerja)'
                        : 'Dinas Luar & laporan tugas terpenuhi'),
            ];
        }

        if ($isDlEffective) {
            return [
                'score' => 30.0,
                'dl_fulfilled' => true,
                'meetings_attended' => 0,
                'meetings_missed' => 0,
                'meetings_excused' => 0,
                'task_issue_type' => null,
                'task_note' => 'Penugasan / Dinas Luar aktif',
            ];
        }

        if ($isExcusedDay) {
            return [
                'score' => 30.0,
                'dl_fulfilled' => false,
                'meetings_attended' => 0,
                'meetings_missed' => 0,
                'meetings_excused' => 0,
                'task_issue_type' => null,
                'task_note' => 'Hari libur / izin resmi',
            ];
        }

        // Evaluasi Undangan Rapat hanya untuk rapat aktif di tanggal tersebut
        $invitedMeetings = Meeting::whereDate('date', $date)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->where(function ($q) use ($user) {
                $q->whereIn('target_type', ['all', 'All'])
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id))
                    ->orWhereHas('logs', fn ($l) => $l->where('user_id', $user->id));
            })
            ->with([
                'participants' => fn ($p) => $p->where('user_id', $user->id),
                'logs' => fn ($l) => $l->where('user_id', $user->id),
            ])
            ->get();

        if ($invitedMeetings->isEmpty()) {
            return [
                'score' => 30.0,
                'dl_fulfilled' => false,
                'meetings_attended' => 0,
                'meetings_missed' => 0,
                'meetings_excused' => 0,
                'task_issue_type' => null,
                'task_note' => 'Penugasan / laporan aman',
            ];
        }

        $mikPermitsOnDate = MikPermit::where('user_id', $user->id)
            ->where('type', 'kantor')
            ->whereRaw('LOWER(status) = ?', ['disetujui'])
            ->whereDate('date', $date)
            ->get();

        $attendedMeetings = collect();
        $unattendedMeetings = collect();
        $excusedCount = 0;
        $disciplinePenalty = 0.0;

        foreach ($invitedMeetings as $meeting) {
            $participant = $meeting->participants->first();
            $hasValidLog = $meeting->logs->contains(fn ($l) => $l->is_valid !== false);
            $participantStatus = strtolower(trim((string) ($participant->status ?? '')));

            if ($hasValidLog || $participantStatus === 'hadir') {
                $attendedMeetings->push($meeting);
                $isApelUpacara = method_exists($meeting, 'isApelOrUpacara') && $meeting->isApelOrUpacara();
                if (!$isApelUpacara && $participant && $participant->discipline_score !== null && (float) $participant->discipline_score < 100.0) {
                    $disc = max(0.0, min(100.0, (float) $participant->discipline_score));
                    $disciplinePenalty += round(((100.0 - $disc) / 100.0) * 3.0, 2);
                }
                continue;
            }

            if ($this->isUserExcusedFromMeeting($meeting, $participant, $date, $mikPermitsOnDate)) {
                $excusedCount++;
                continue;
            }

            $unattendedMeetings->push($meeting);
        }

        // Rapat yang bentrok jamnya dengan rapat lain yang sudah dihadiri tidak boleh menghukum pegawai
        $missedMeetings = collect();
        foreach ($unattendedMeetings as $candidate) {
            $overlapsAttended = $attendedMeetings->contains(
                fn ($att) => $this->meetingsOverlapInTime($candidate, $att, $date)
            );
            if ($overlapsAttended) {
                $excusedCount++;
            } else {
                $missedMeetings->push($candidate);
            }
        }

        $attendedCount = $attendedMeetings->count();

        // Untuk hari berjalan, jangan penalti rapat sebelum hari selesai
        if (!$checkDate->isPast() || $checkDate->isToday()) {
            $note = $attendedCount > 0
                ? "Hadir {$attendedCount} rapat hari ini"
                : ($excusedCount > 0 ? "Izin / dikecualikan {$excusedCount} rapat" : 'Undangan rapat hari ini terjadwal');

            return [
                'score' => round(max(0.0, 30.0 - $disciplinePenalty), 2),
                'dl_fulfilled' => false,
                'meetings_attended' => $attendedCount,
                'meetings_missed' => 0,
                'meetings_excused' => $excusedCount,
                'task_issue_type' => null,
                'task_note' => $note,
            ];
        }

        // Penalti proporsional untuk rapat lampau yang terlewat tanpa izin
        $hasRegularWork = $attendanceScore >= 30.0 && $agenda !== null && $agenda->realization_submitted_at !== null;
        $absencePenalty = 0.0;
        foreach ($missedMeetings as $missed) {
            $isAllTarget = strtolower((string) $missed->target_type) === 'all';
            if ($isAllTarget && $hasRegularWork) {
                $absencePenalty += 7.5;
            } else {
                $absencePenalty += 15.0;
            }
        }

        $missedCount = $missedMeetings->count();
        $taskScore = round(max(0.0, 30.0 - $disciplinePenalty - $absencePenalty), 2);

        $noteParts = [];
        if ($attendedCount > 0) {
            $noteParts[] = "Hadir {$attendedCount} rapat";
        }
        if ($excusedCount > 0) {
            $noteParts[] = "Izin/Bentrok {$excusedCount} rapat";
        }
        if ($missedCount > 0) {
            $noteParts[] = "Tidak hadir {$missedCount} rapat";
        }

        return [
            'score' => $taskScore,
            'dl_fulfilled' => false,
            'meetings_attended' => $attendedCount,
            'meetings_missed' => $missedCount,
            'meetings_excused' => $excusedCount,
            'task_issue_type' => $missedCount > 0 ? 'meeting' : null,
            'task_note' => !empty($noteParts) ? implode(', ', $noteParts) : 'Penugasan / laporan aman',
        ];
    }

    /**
     * Periksa apakah pegawai memiliki alasan sah tidak menghadiri rapat.
     */
    private function isUserExcusedFromMeeting(Meeting $meeting, $participant, string $date, Collection $mikPermitsOnDate): bool
    {
        if ($participant) {
            $pStatus = strtolower(trim((string) ($participant->status ?? '')));
            if ($pStatus === 'izin') {
                return true;
            }
            if ($participant->is_mandatory === false || $participant->is_mandatory === 0) {
                return true;
            }
        }

        if ($mikPermitsOnDate->isNotEmpty()) {
            if (empty($meeting->start_time)) {
                return true;
            }
            $meetingStart = Carbon::parse($date . ' ' . $meeting->start_time);
            foreach ($mikPermitsOnDate as $permit) {
                if (empty($permit->out_time)) {
                    continue;
                }
                $outDt = Carbon::parse($date . ' ' . $permit->out_time);
                $endRaw = $permit->return_time ?: ($permit->estimated_return_time ?: '23:59:59');
                $endDt = Carbon::parse($date . ' ' . $endRaw);
                if ($meetingStart->between($outDt, $endDt)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Deteksi benturan jam mulai antar dua rapat pada tanggal yang sama (selisih <= 60 menit).
     */
    private function meetingsOverlapInTime(Meeting $a, Meeting $b, string $date): bool
    {
        if (empty($a->start_time) || empty($b->start_time)) {
            return false;
        }

        $dtA = Carbon::parse($date . ' ' . $a->start_time);
        $dtB = Carbon::parse($date . ' ' . $b->start_time);

        return abs($dtA->diffInMinutes($dtB)) <= 60;
    }

    /**
     * Tambahkan sejumlah hari kerja melewati akhir pekan dan hari libur kalender.
     */
    private function addWorkdays(string $dateStr, int $workdays, array $knownHolidays = []): string
    {
        $cursor = Carbon::parse($dateStr)->startOfDay();
        if ($workdays <= 0) {
            return $cursor->toDateString();
        }

        $holidays = $knownHolidays;
        if (empty($holidays)) {
            $maxLookahead = $cursor->copy()->addDays($workdays * 3 + 14)->toDateString();
            $holidays = CalendarEvent::whereBetween('date', [$cursor->toDateString(), $maxLookahead])
                ->whereIn('type', ['Holiday', 'Shared Leave'])
                ->pluck('date')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->toArray();
        }

        $added = 0;
        while ($added < $workdays) {
            $cursor->addDay();
            if ($cursor->isWeekend() || in_array($cursor->toDateString(), $holidays, true)) {
                continue;
            }
            $added++;
        }

        return $cursor->toDateString();
    }

    /**
     * Hitung ringkasan beban kerja aktual & kredit penyeimbang untuk periode berjalan.
     */
    private function summarizeWorkload(array $evaluatedDays, float $avgAttendance = 40.0): array
    {
        if (empty($evaluatedDays)) {
            return [
                'dl_days' => 0,
                'meetings_attended' => 0,
                'piket_days' => 0,
                'dense_agenda_days' => 0,
                'alpa_days' => 0,
                'raw_bonus' => 0.0,
                'applied_bonus' => 0.0,
                'applied_to_score' => 0.0,
            ];
        }

        $dlDays = count(array_filter($evaluatedDays, fn ($d) => !empty($d['is_dl']) && !empty($d['dl_fulfilled'])));
        $meetingsAttended = array_sum(array_map(fn ($d) => (int) ($d['meetings_attended'] ?? 0), $evaluatedDays));
        $piketDays = count(array_filter($evaluatedDays, fn ($d) => !empty($d['is_piket'])));
        $denseAgendaDays = count(array_filter($evaluatedDays, fn ($d) => (int) ($d['completed_agenda_items'] ?? 0) >= 3));
        $alpaDays = count(array_filter($evaluatedDays, fn ($d) => !empty($d['is_alpa'])));

        $dlCredit = min(2.5, $dlDays * 0.4);
        $meetingCredit = min(2.0, $meetingsAttended * 0.4);
        $extraCredit = min(1.0, ($piketDays + $denseAgendaDays) * 0.25);

        $rawBonus = round(min(self::MAX_WORKLOAD_BONUS, $dlCredit + $meetingCredit + $extraCredit), 2);

        // Guard disiplin: pegawai yang sering Alpa tidak berhak mendapat kompensasi beban kerja
        if ($alpaDays >= 2 || $avgAttendance < 25.0) {
            $eligibilityFactor = 0.0;
        } elseif ($alpaDays === 1) {
            $eligibilityFactor = 0.5;
        } else {
            $eligibilityFactor = 1.0;
        }

        $appliedBonus = round($rawBonus * $eligibilityFactor, 2);

        return [
            'dl_days' => $dlDays,
            'meetings_attended' => $meetingsAttended,
            'piket_days' => $piketDays,
            'dense_agenda_days' => $denseAgendaDays,
            'alpa_days' => $alpaDays,
            'raw_bonus' => $rawBonus,
            'applied_bonus' => $appliedBonus,
            'applied_to_score' => 0.0,
        ];
    }

    /**
     * Tentukan bulan periode YYYY-MM yang dievaluasi untuk user.
     */
    private function resolvePeriodMonth(User $user, ?string $monthYear = null): string
    {
        if ($monthYear) {
            return $monthYear;
        }

        $now = Carbon::now('Asia/Makassar');
        $todayStr = $now->toDateString();

        $latestMeetingDate = MeetingLog::where('user_id', $user->id)
            ->join('meetings', 'meeting_logs.meeting_id', '=', 'meetings.id')
            ->whereDate('meetings.date', '<=', $todayStr)
            ->max('meetings.date');

        $latestActivity = collect([
            AttendanceLog::where('user_id', $user->id)->whereDate('date', '<=', $todayStr)->max('date'),
            DailyAgenda::where('user_id', $user->id)->whereDate('date', '<=', $todayStr)->max('date'),
            $latestMeetingDate,
        ])->filter()->max();

        return $latestActivity ? Carbon::parse($latestActivity)->format('Y-m') : $now->format('Y-m');
    }

    /**
     * Pre-fetch konteks data 1 bulan untuk menghindari query berulang antar calculatePeriodForUser & getDailyTimelineForUser.
     */
    private function buildPeriodContext(User $user, string $monthYear): array
    {
        $now = Carbon::now('Asia/Makassar');
        $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $limitDate = $endOfMonth->gt($now) ? $now->copy()->startOfDay() : $endOfMonth->copy()->startOfDay();

        $startStr = $startOfMonth->toDateString();
        $limitStr = $limitDate->toDateString();

        $holidays = CalendarEvent::whereBetween('date', [$startStr, $limitStr])
            ->whereIn('type', ['Holiday', 'Shared Leave'])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $unitLogDates = AttendanceLog::whereBetween('date', [$startStr, $limitStr])
            ->distinct()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        $unitAgendaDates = DailyAgenda::whereBetween('date', [$startStr, $limitStr])
            ->distinct()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        $userLogs = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('date', [$startStr, $limitStr])
            ->get()->keyBy(fn ($item) => Carbon::parse($item->date)->toDateString());

        $userAgendas = DailyAgenda::where('user_id', $user->id)
            ->whereBetween('date', [$startStr, $limitStr])
            ->get()->keyBy(fn ($item) => Carbon::parse($item->date)->toDateString());

        $userMeetingDates = MeetingLog::where('user_id', $user->id)
            ->join('meetings', 'meeting_logs.meeting_id', '=', 'meetings.id')
            ->whereBetween('meetings.date', [$startStr, $limitStr])
            ->pluck('meetings.date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $userDlDates = collect($this->getActiveDlDatesInPeriod($user, $startStr, $limitStr))->flip();

        return [
            'start_of_month' => $startOfMonth,
            'limit_date' => $limitDate,
            'today_str' => $now->toDateString(),
            'holidays' => $holidays,
            'unit_log_dates' => $unitLogDates,
            'unit_agenda_dates' => $unitAgendaDates,
            'user_logs' => $userLogs,
            'user_agendas' => $userAgendas,
            'user_meeting_dates' => $userMeetingDates,
            'user_dl_dates' => $userDlDates,
        ];
    }

    /**
     * Kumpulkan seluruh tanggal pelaksanaan Surat Tugas (Formal & Cepat) milik pegawai dalam rentang bulan.
     */
    private function getActiveDlDatesInPeriod(User $user, string $startStr, string $endStr): array
    {
        $dates = [];

        $formalSTs = $user->letters()
            ->where('type', 'ST')
            ->where('status', 'Approved')
            ->where(function ($q) use ($startStr, $endStr) {
                $q->where(function ($sub) use ($startStr, $endStr) {
                    $sub->whereDate('date_start', '<=', $endStr)
                        ->whereRaw('COALESCE(date_end, date_start) >= ?', [$startStr]);
                })->orWhereNotNull('letter_user.execution_dates_list');
            })
            ->get();

        foreach ($formalSTs as $st) {
            foreach ($st->getExecutionDatesForUser($user->id) as $dStr) {
                if ($dStr >= $startStr && $dStr <= $endStr) {
                    $dates[] = $dStr;
                }
            }
        }

        $quickSTs = AssignmentLetter::whereDate('date', '<=', $endStr)
            ->whereRaw('COALESCE(end_date, date) >= ?', [$startStr])
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->get();

        foreach ($quickSTs as $qst) {
            $s = Carbon::parse($qst->date)->startOfDay();
            $e = Carbon::parse($qst->end_date ?: $qst->date)->startOfDay();
            foreach (CarbonPeriod::create($s, $e) as $day) {
                $dStr = $day->toDateString();
                if ($dStr >= $startStr && $dStr <= $endStr) {
                    $dates[] = $dStr;
                }
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Susun ringkasan catatan harian untuk tabel riwayat performa.
     */
    private function formatDailyNotes(?AttendanceLog $log, ?DailyAgenda $agenda, array $calc, bool $hasUnitLogs): array
    {
        $notes = [];
        if ($log) {
            $stLabel = $log->status ?: 'Hadir';
            if (($log->tl_minutes ?? 0) > 0) {
                $stLabel .= " (TL {$log->tl_minutes}m)";
            }
            if (($log->psw_minutes ?? 0) > 0) {
                $stLabel .= " (PSW {$log->psw_minutes}m)";
            }
            $notes[] = $stLabel;
        } elseif (!empty($calc['is_dl'])) {
            $notes[] = 'Dinas Luar (ST)';
        } elseif (!empty($calc['is_excused'])) {
            $notes[] = 'Cuti / Izin Resmi';
        } else {
            $notes[] = $hasUnitLogs ? 'Tanpa Log Presensi' : 'Presensi Normal';
        }

        if ($agenda) {
            if ($agenda->leader_rating !== null) {
                $notes[] = "Agenda Dinilai ({$agenda->leader_rating})";
            } elseif ($agenda->realization_submitted_at) {
                $notes[] = 'Agenda Terealisasi';
            } elseif ($agenda->submitted_at) {
                $notes[] = !empty($calc['is_dl']) ? 'Rencana (DL)' : 'Baru Rencana';
            }
        } else {
            if (!empty($calc['is_dl'])) {
                $notes[] = 'Agenda Exempt (DL)';
            } elseif (!empty($calc['is_excused'])) {
                $notes[] = 'Agenda Exempt (Cuti/Izin)';
            } else {
                $notes[] = 'Belum Isi Agenda';
            }
        }

        if (!empty($calc['task_note']) && $calc['task_note'] !== 'Penugasan / laporan aman') {
            $notes[] = $calc['task_note'];
        }

        if (!empty($calc['is_piket'])) {
            $notes[] = 'Petugas Piket';
        }

        return $notes;
    }
}
