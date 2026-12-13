<?php

namespace App\Services;

use App\Models\AssignmentLetter;
use App\Models\AttendanceLog;
use App\Models\CalendarEvent;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\TravelReport;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PerformanceService
{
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

        $hasQuickST = AssignmentLetter::whereDate('date', $date)
            ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
            ->exists();

        $hasApprovedLeave = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();

        $hasAnyST = $activeFormalSTs->isNotEmpty() || $hasQuickST;

        // 1. KOMPONEN ABSENSI (Maks 40)
        $attendanceScore = 40.0;
        $log = AttendanceLog::where('user_id', $user->id)
            ->whereDate('date', $date)
            ->first();

        if (!$isHoliday) {
            $statusUpper = strtoupper(trim((string) ($log->status ?? '')));
            $isExemptStatus = $hasAnyST
                || $hasApprovedLeave
                || in_array($statusUpper, ['DL', 'TUGAS LUAR (ST)', 'DINAS LUAR', 'CUTI', 'SAKIT', 'IZIN', 'LDS', 'LPS', 'LIBUR'], true);

            if ($isExemptStatus) {
                $attendanceScore = 40.0;
            } elseif ($log) {
                if (str_contains($statusUpper, 'ALPA') || $statusUpper === 'TK') {
                    $attendanceScore = 0.0;
                } else {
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

                    // Potongan ringan untuk lupa rekam datang/pulang jika belum ada verifikasi
                    $missingScanPenalty = 0;
                    if (in_array($statusUpper, ['LD', 'LP', 'LUPA ABSEN DATANG (LD)', 'LUPA ABSEN PULANG (LP)'], true)) {
                        $missingScanPenalty = 10;
                    }

                    $attendanceScore = max(0.0, 40.0 - $penaltyMinutes - $missingScanPenalty);
                }
            } elseif ($checkDate->isPast() && !$checkDate->isToday()) {
                // Tandai 0 hanya jika pada tanggal/bulan tersebut memang ada data presensi satker yang tercatat
                $hasUnitLogsOnDate = $context['has_unit_logs'] ?? AttendanceLog::whereDate('date', $date)->exists();
                $attendanceScore = $hasUnitLogsOnDate ? 0.0 : 40.0;
            }
        }

        // 2. KOMPONEN AGENDA HARIAN & PENILAIAN PIMPINAN (Maks 30)
        $agendaScore = 0.0;
        $agenda = DailyAgenda::where('user_id', $user->id)
            ->whereDate('date', $date)
            ->first();

        if ($agenda) {
            if ($agenda->leader_rating !== null) {
                $agendaScore = round(min(30.0, max(0.0, ((float) $agenda->leader_rating / 100) * 30.0)), 2);
            } elseif ($agenda->submitted_at && $agenda->realization_submitted_at) {
                $agendaScore = 30.0;
            } elseif ($agenda->submitted_at) {
                $agendaScore = 15.0;
            }
        } elseif ($isHoliday || $hasApprovedLeave) {
            $agendaScore = 30.0;
        }

        // 3. KOMPONEN PENUGASAN / RAPAT / LAPORAN PERJADIN (Maks 30)
        $taskScore = 30.0;

        if ($activeFormalSTs->isNotEmpty()) {
            $fulfilled = 0;
            $totalSt = $activeFormalSTs->count();

            foreach ($activeFormalSTs as $st) {
                $stDates = $st->getExecutionDatesForUser($user->id);
                $stEndDate = !empty($stDates) ? max($stDates) : ($st->date_end ? $st->date_end->toDateString() : ($st->date_start ? $st->date_start->toDateString() : $date));
                $hasPivotReport = (!empty($st->pivot->report_text) && !empty($st->pivot->report_photo_1))
                    || in_array($st->pivot->report_status ?? '', ['Submitted', 'Approved'], true);
                $hasTravelReport = TravelReport::where('user_id', $user->id)
                    ->where('letter_id', $st->id)
                    ->whereIn('status', ['Submitted', 'Approved'])
                    ->exists();

                // Jangan beri penalti 0 jika Surat Tugas masih berlangsung/belum selesai
                if ($hasPivotReport || $hasTravelReport || $stEndDate >= $todayStr) {
                    $fulfilled++;
                }
            }

            $taskScore = round(($fulfilled / $totalSt) * 30.0, 2);
        } elseif (!$isHoliday && !$hasApprovedLeave && !$hasAnyST) {
            // Cek kehadiran rapat pada tanggal tersebut jika ada rapat yang mengundang pegawai ini
            $invitedMeetings = Meeting::whereDate('date', $date)
                ->where(function ($q) use ($user) {
                    $q->whereIn('target_type', ['all', 'All'])
                      ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id));
                })
                ->pluck('id');

            if ($invitedMeetings->isNotEmpty() && $checkDate->isPast() && !$checkDate->isToday()) {
                $attended = MeetingLog::where('user_id', $user->id)
                    ->whereIn('meeting_id', $invitedMeetings)
                    ->count();
                $taskScore = round(min(1.0, $attended / $invitedMeetings->count()) * 30.0, 2);
            }
        }

        $totalScore = round(min(100.0, max(0.0, $attendanceScore + $agendaScore + $taskScore)), 2);
        $color = self::determineColor($totalScore);

        return [
            'score' => $totalScore,
            'color' => $color,
            'predicate' => self::determinePredicate($totalScore),
            'is_holiday' => $isHoliday,
            'breakdown' => [
                'attendance' => round($attendanceScore, 2),
                'agenda' => round($agendaScore, 2),
                'task' => round($taskScore, 2),
            ],
        ];
    }

    /**
     * Hitung skor performa agregat periode bulan aktif (lebih adil & stabil dibanding hanya 1 hari berjalan).
     */
    public function calculatePeriodForUser(User $user, ?string $monthYear = null): array
    {
        $now = Carbon::now('Asia/Makassar');
        if (!$monthYear) {
            $latestActivity = collect([
                AttendanceLog::where('user_id', $user->id)->max('date'),
                DailyAgenda::where('user_id', $user->id)->max('date'),
            ])->filter()->max();

            $monthYear = $latestActivity ? Carbon::parse($latestActivity)->format('Y-m') : $now->format('Y-m');
        }

        $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $limitDate = $endOfMonth->gt($now) ? $now->copy()->startOfDay() : $endOfMonth->copy()->startOfDay();

        $holidays = CalendarEvent::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->whereIn('type', ['Holiday', 'Shared Leave'])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $unitLogDates = AttendanceLog::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $unitAgendaDates = DailyAgenda::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->distinct()
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $userLogDates = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $userAgendaDates = DailyAgenda::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip();

        $evaluatedDays = [];
        $todayStr = $now->toDateString();

        foreach (CarbonPeriod::create($startOfMonth, $limitDate) as $day) {
            $dStr = $day->toDateString();
            if ($day->isWeekend() || in_array($dStr, $holidays, true)) {
                continue;
            }

            // Jangan penalti hari ini sebelum hari berakhir jika pegawai belum mengirim data hari ini
            if ($dStr === $todayStr && !$userLogDates->has($dStr) && !$userAgendaDates->has($dStr)) {
                continue;
            }

            $hasUnitData = $unitLogDates->has($dStr) || $unitAgendaDates->has($dStr);
            $hasUserData = $userLogDates->has($dStr) || $userAgendaDates->has($dStr);

            if ($hasUnitData || $hasUserData) {
                $evaluatedDays[] = $this->calculateForUser($user, $dStr, [
                    'is_holiday' => false,
                    'has_unit_logs' => $unitLogDates->has($dStr),
                ]);
            }
        }

        // Jika belum ada hari kerja aktif yang tercatat sama sekali pada periode tersebut, evaluasi hari kerja terakhir / hari ini
        if (empty($evaluatedDays)) {
            return $this->calculateForUser($user, $limitDate->toDateString());
        }

        $count = count($evaluatedDays);
        $avgAttendance = round(array_sum(array_map(fn ($d) => $d['breakdown']['attendance'], $evaluatedDays)) / $count, 2);
        $avgAgenda = round(array_sum(array_map(fn ($d) => $d['breakdown']['agenda'], $evaluatedDays)) / $count, 2);
        $avgTask = round(array_sum(array_map(fn ($d) => $d['breakdown']['task'], $evaluatedDays)) / $count, 2);

        $totalScore = round(min(100.0, max(0.0, $avgAttendance + $avgAgenda + $avgTask)), 2);

        return [
            'score' => $totalScore,
            'color' => self::determineColor($totalScore),
            'predicate' => self::determinePredicate($totalScore),
            'evaluated_days' => $count,
            'period' => $monthYear,
            'breakdown' => [
                'attendance' => $avgAttendance,
                'agenda' => $avgAgenda,
                'task' => $avgTask,
            ],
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
        $now = Carbon::now('Asia/Makassar');
        if (!$monthYear) {
            $latestActivity = collect([
                AttendanceLog::where('user_id', $user->id)->max('date'),
                DailyAgenda::where('user_id', $user->id)->max('date'),
            ])->filter()->max();

            $monthYear = $latestActivity ? Carbon::parse($latestActivity)->format('Y-m') : $now->format('Y-m');
        }

        $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $limitDate = $endOfMonth->gt($now) ? $now->copy()->startOfDay() : $endOfMonth->copy()->startOfDay();
        $todayStr = $now->toDateString();

        $holidays = CalendarEvent::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->whereIn('type', ['Holiday', 'Shared Leave'])
            ->pluck('date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->toArray();

        $unitLogDates = AttendanceLog::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->distinct()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        $unitAgendaDates = DailyAgenda::whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->distinct()->pluck('date')->map(fn ($d) => Carbon::parse($d)->toDateString())->flip();

        $userLogs = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->get()->keyBy(fn ($item) => Carbon::parse($item->date)->toDateString());

        $userAgendas = DailyAgenda::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $limitDate->toDateString()])
            ->get()->keyBy(fn ($item) => Carbon::parse($item->date)->toDateString());

        $rows = [];
        $cumAttendance = 0.0;
        $cumAgenda = 0.0;
        $cumTask = 0.0;
        $evaluatedCount = 0;

        foreach (CarbonPeriod::create($startOfMonth, $limitDate) as $day) {
            $dStr = $day->toDateString();
            $isWeekendOrHoliday = $day->isWeekend() || in_array($dStr, $holidays, true);
            if ($isWeekendOrHoliday) {
                continue;
            }

            $log = $userLogs->get($dStr);
            $agenda = $userAgendas->get($dStr);
            $hasUserData = (bool) ($log || $agenda);
            $hasUnitData = $unitLogDates->has($dStr) || $unitAgendaDates->has($dStr);

            if ($dStr === $todayStr && !$hasUserData) {
                continue;
            }

            $calc = $this->calculateForUser($user, $dStr, [
                'is_holiday' => false,
                'has_unit_logs' => $unitLogDates->has($dStr),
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
            } else {
                $notes[] = $unitLogDates->has($dStr) ? 'Tanpa Log Presensi' : 'Presensi Normal';
            }

            if ($agenda) {
                if ($agenda->leader_rating !== null) {
                    $notes[] = "Agenda Dinilai ({$agenda->leader_rating})";
                } elseif ($agenda->realization_submitted_at) {
                    $notes[] = 'Agenda Terealisasi';
                } elseif ($agenda->submitted_at) {
                    $notes[] = 'Baru Rencana';
                }
            } else {
                $notes[] = 'Belum Isi Agenda';
            }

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
}
