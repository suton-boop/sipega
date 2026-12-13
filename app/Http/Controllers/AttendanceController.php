<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\AttendanceImport;
use App\Models\User;
use App\Models\AttendanceLog;
use App\Models\CalendarEvent;
use App\Services\AttendanceLogParserService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceController extends Controller
{
    /**
     * SIPEGA: Helper Kompilasi Data Rekapitulasi Presensi Harian
     */
    public function buildRecapData(User $user, string $monthYear): array
    {
        $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        // Get logs for the selected month
        $logs = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('date', 'asc')
            ->get();

        // Key by date string Y-m-d to ensure 100% accurate matching with $dateStr
        $logsByDate = $logs->keyBy(function ($item) {
            return Carbon::parse($item->date)->toDateString();
        });

        // Check assigned letters/ST to mark "Tugas Luar" (Sinkronisasi Penugasan Resmi)
        $activeAssignmentDays = \DB::table('assignment_letter_user')
            ->join('assignment_letters', 'assignment_letter_user.assignment_letter_id', '=', 'assignment_letters.id')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->pluck('date')
            ->toArray();

        // Tambahkan tanggal dari Surat Tugas Formal (Letter) yang berstatus Approved
        $approvedLetters = $user->letters()
            ->where('status', 'Approved')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->where(function ($sub) use ($startOfMonth, $endOfMonth) {
                    $sub->where('date_start', '<=', $endOfMonth->toDateString())
                        ->whereRaw('COALESCE(date_end, date_start) >= ?', [$startOfMonth->toDateString()]);
                })->orWhereNotNull('letter_user.execution_dates_list');
            })
            ->get();

        foreach ($approvedLetters as $al) {
            foreach ($al->getExecutionDatesForUser($user->id) as $dStr) {
                if ($dStr >= $startOfMonth->toDateString() && $dStr <= $endOfMonth->toDateString()) {
                    $activeAssignmentDays[] = $dStr;
                }
            }
        }
        $activeAssignmentDays = array_values(array_unique($activeAssignmentDays));

        // Get Holiday/Shared Leave days
        $holidays = CalendarEvent::whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->whereIn('type', ['Holiday', 'Shared Leave'])
            ->pluck('date')
            ->toArray();

        // Build a complete period view (like Excel)
        $period = CarbonPeriod::create($startOfMonth, $endOfMonth);
        $recapData = [];
        $summary = [
            'total_present' => 0,
            'total_tl_minutes' => 0,
            'total_psw_minutes' => 0,
            'total_alpa' => 0,
            'total_st' => 0,
            'total_days' => $period->count(),
            'total_working_days' => 0,
        ];

        foreach ($period as $date) {
            $dateStr = $date->toDateString();
            $log = $logsByDate->get($dateStr);
            
            $status = 'Hadir';
            $isWorkingDay = !$date->isWeekend() && !in_array($dateStr, $holidays);
            if ($isWorkingDay) {
                $summary['total_working_days']++;
            }

            $checkIn = $log ? $log->check_in : null;
            $checkOut = $log ? $log->check_out : null;

            if (in_array($dateStr, $activeAssignmentDays) || ($log && in_array($log->status, ['DL', 'Tugas Luar (ST)']))) {
                $status = 'Tugas Luar (ST)';
                $summary['total_st']++;
            } elseif ($log && !empty($log->status)) {
                $status = $log->status;
                if ($status === 'Hadir') {
                    $summary['total_present']++;
                }
            } elseif (!$isWorkingDay) {
                $status = 'Libur/Off';
            } elseif (!$log || (empty($checkIn) && empty($checkOut))) {
                $status = 'ALPA';
                $summary['total_alpa']++;
            } else {
                $status = 'Hadir';
                $summary['total_present']++;
            }

            $isExempt = in_array($status, ['DL', 'Tugas Luar (ST)', 'Cuti', 'Sakit', 'Izin', 'LDS', 'LPS', 'Libur']);
            $needsCheckInVerif = false;
            $needsCheckOutVerif = false;
            if ($isWorkingDay && !$isExempt) {
                if (in_array($status, ['LD', 'Lupa Absen Datang (LD)']) || (empty($checkIn) && !empty($checkOut))) {
                    $needsCheckInVerif = true;
                }
                if (in_array($status, ['LP', 'Lupa Absen Pulang (LP)']) || (!empty($checkIn) && empty($checkOut))) {
                    $needsCheckOutVerif = true;
                }
                if (empty($checkIn) && empty($checkOut) && $log && $status === 'Hadir') {
                    $needsCheckInVerif = true;
                    $needsCheckOutVerif = true;
                }
            }

            $tlVal = 0;
            $pswVal = 0;
            if ($log) {
                $tlVal = max(0, (int)($log->tl_minutes ?? 0));
                $pswVal = max(0, (int)($log->psw_minutes ?? 0));

                if (!$isExempt && $isWorkingDay) {
                    if (!empty($checkIn) && !$needsCheckInVerif) {
                        $checkInFormatted = strlen($checkIn) === 5 ? ($checkIn . ':00') : $checkIn;
                        $dtCheckIn = Carbon::parse($dateStr . ' ' . $checkInFormatted);
                        $dtStart = Carbon::parse($dateStr . ' 07:30:00');
                        $realTL = $dtCheckIn->gt($dtStart) ? (int)abs($dtCheckIn->diffInMinutes($dtStart)) : 0;
                        if ($tlVal !== $realTL) {
                            $tlVal = $realTL;
                            $log->update(['tl_minutes' => $tlVal]);
                        }
                    }

                    if (!empty($checkOut) && !$needsCheckOutVerif) {
                        $checkOutFormatted = strlen($checkOut) === 5 ? ($checkOut . ':00') : $checkOut;
                        $dtCheckOut = Carbon::parse($dateStr . ' ' . $checkOutFormatted);
                        $exitTarget = ($date->dayOfWeek == Carbon::FRIDAY) ? '16:30:00' : '16:00:00';
                        $dtEnd = Carbon::parse($dateStr . ' ' . $exitTarget);
                        $realPSW = $dtCheckOut->lt($dtEnd) ? (int)abs($dtEnd->diffInMinutes($dtCheckOut)) : 0;
                        if ($pswVal !== $realPSW) {
                            $pswVal = $realPSW;
                            $log->update(['psw_minutes' => $pswVal]);
                        }
                    }
                }

                $summary['total_tl_minutes'] += $tlVal;
                $summary['total_psw_minutes'] += $pswVal;
            }

            $recapData[] = [
                'date' => $dateStr,
                'day_name' => $date->locale('id')->isoFormat('dddd'),
                'is_working_day' => $isWorkingDay,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'tl_minutes' => $tlVal,
                'psw_minutes' => $pswVal,
                'status' => $status,
                'needs_check_in_verif' => $needsCheckInVerif,
                'needs_check_out_verif' => $needsCheckOutVerif,
            ];
        }

        return [
            'recapData' => $recapData,
            'summary' => $summary,
            'monthYear' => $monthYear,
        ];
    }

    /**
     * SIPEGA: Rekap Kehadiran Perorangan (Bulan Berjalan)
     */
    public function recap(Request $request, $userId = null)
    {
        $user = $userId ? User::findOrFail($userId) : auth()->user();
        
        // Security: Pegawai hanya boleh lihat data sendiri, Admin boleh lihat semua
        if (auth()->id() !== $user->id && !in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan'])) {
            abort(403);
        }

        $monthYear = $request->get('month', $request->get('period'));
        if (!$monthYear) {
            $latestDate = AttendanceLog::where('user_id', $user->id)->max('date');
            $monthYear = $latestDate ? Carbon::parse($latestDate)->format('Y-m') : Carbon::now('Asia/Makassar')->format('Y-m');
        }

        $data = $this->buildRecapData($user, $monthYear);
        $recapData = $data['recapData'];
        $summary = $data['summary'];

        $allPegawai = in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])
            ? User::where('is_active', true)->orderBy('name')->get()
            : collect([$user]);

        return view('attendance.recap', compact('user', 'recapData', 'summary', 'monthYear', 'allPegawai'));
    }

    /**
     * SIPEGA: Unduh PDF Laporan Harian Kehadiran Pegawai
     */
    public function downloadPdf(Request $request, $userId = null)
    {
        $user = $userId ? User::findOrFail($userId) : auth()->user();
        
        // Security: Pegawai hanya boleh download data sendiri, Admin boleh download semua
        if (auth()->id() !== $user->id && !in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan'])) {
            abort(403);
        }

        $monthYear = $request->get('month', $request->get('period'));
        if (!$monthYear) {
            $latestDate = AttendanceLog::where('user_id', $user->id)->max('date');
            $monthYear = $latestDate ? Carbon::parse($latestDate)->format('Y-m') : Carbon::now('Asia/Makassar')->format('Y-m');
        }

        $data = $this->buildRecapData($user, $monthYear);
        $recapData = $data['recapData'];
        $summary = $data['summary'];

        $cleanName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user->name);
        return Pdf::loadView('pdf.attendance_recap', compact('user', 'recapData', 'summary', 'monthYear'))
            ->setPaper('a4', 'landscape')
            ->download("Laporan_Harian_Presensi_{$cleanName}_{$monthYear}.pdf");
    }

    /**
     * SIPEGA: Halaman Form Menu Import Log Daftar Hadir
     */
    public function importView(Request $request)
    {
        // Hanya Admin, Kasubag, Pimpinan, dan Operator yang dapat mengakses
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403, 'Akses tidak diizinkan. Hanya Admin dan Pimpinan yang dapat mengimpor log daftar hadir.');
        }

        // Ambil summary log terbaru untuk statistik tampilan
        $recentLogsCount = AttendanceLog::where('source', 'Mesin')->count();
        $latestLogDate = AttendanceLog::where('source', 'Mesin')->max('date');
        $totalRegisteredEmployees = User::whereNotNull('nip')->where('is_active', true)->count();

        return view('attendance.import_log', compact('recentLogsCount', 'latestLogDate', 'totalRegisteredEmployees'));
    }

    /**
     * SIPEGA: Proses Eksekusi Import Log Daftar Hadir (File atau Tempel HTML/Teks)
     */
    public function processImport(Request $request, AttendanceLogParserService $parser)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403);
        }

        $request->validate([
            'log_file' => 'nullable|file|mimes:html,htm,xls,xlsx,csv,txt|max:20480',
            'raw_content' => 'nullable|string',
            'office_start_time' => 'nullable|string',
            'office_end_weekday' => 'nullable|string',
            'office_end_friday' => 'nullable|string',
            'is_ramadhan' => 'nullable|boolean',
        ], [
            'log_file.mimes' => 'Format file harus berupa .html, .htm, .xls, .xlsx, .csv, atau .txt',
            'log_file.max' => 'Ukuran file maksimal adalah 20MB',
        ]);

        $file = $request->file('log_file') ?? $request->file('excel_file');
        $rawContent = $request->input('raw_content');

        if (!$file && empty(trim((string)$rawContent))) {
            return back()->withErrors(['log_file' => 'Silakan pilih file untuk diunggah ATAU tempelkan teks/HTML data log transaksi.']);
        }

        $isRamadhan = $request->boolean('is_ramadhan');
        $startTime = $request->input('office_start_time') ?: ($isRamadhan ? '08:00' : '07:30');
        if (strlen($startTime) === 5) $startTime .= ':00';

        $endWeekday = $request->input('office_end_weekday') ?: ($isRamadhan ? '15:00' : '16:00');
        if (strlen($endWeekday) === 5) $endWeekday .= ':00';

        $endFriday = $request->input('office_end_friday') ?: ($isRamadhan ? '15:30' : '16:30');
        if (strlen($endFriday) === 5) $endFriday .= ':00';

        $options = [
            'office_start_time' => $startTime,
            'office_end_weekday' => $endWeekday,
            'office_end_friday' => $endFriday,
            'auto_create_user' => $request->has('auto_create_user') ? $request->boolean('auto_create_user') : true,
            'is_ramadhan' => $isRamadhan,
        ];

        try {
            $source = $file ?: $rawContent;
            $result = $parser->parseAndImport($source, $options);

            if (!$result['success']) {
                return back()->withErrors(['log_file' => $result['message']])->withInput();
            }

            return back()->with('import_result', $result)->with('success_import', $result['message']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Import Log Transaksi Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return back()->withErrors(['log_file' => 'Terjadi kesalahan saat memproses data: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * SIPEGA: Import Excel Absensi Mingguan/Bulanan dari Mesin (Log Transaksi)
     */
    public function importExcel(Request $request, AttendanceLogParserService $parser)
    {
        ini_set('max_execution_time', 600);
        $request->validate(['excel_file' => 'required|file|max:20480']);
        
        try {
            $result = $parser->parseAndImport($request->file('excel_file'), ['auto_create_user' => true]);

            if (!$result['success']) {
                return back()->withErrors(['excel_file' => $result['message']]);
            }

            return back()->with('import_result', $result)->with('success_import', $result['message']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Import Error: ' . $e->getMessage());
            return back()->withErrors(['excel_file' => 'Gagal Import: ' . $e->getMessage()]);
        }
    }

    /**
     * SIPEGA: Menu Admin Kelola Kehadiran & Pemberian/Edit Keterangan Pegawai
     */
    public function manageIndex(Request $request)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403, 'Akses ditolak. Menu ini khusus Admin dan Manajemen.');
        }

        // Ambil list semua pegawai aktif untuk dropdown filter
        $allPegawai = User::where('is_active', true)
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'nip', 'position', 'gugus_mutu']);

        // Filter bulan & pegawai
        $monthYear = $request->get('month');
        if (!$monthYear) {
            $latestLogDate = AttendanceLog::max('date');
            $monthYear = $latestLogDate ? Carbon::parse($latestLogDate)->format('Y-m') : Carbon::now('Asia/Makassar')->format('Y-m');
        }

        $userId = $request->get('user_id');
        $selectedUser = $userId ? User::find($userId) : null;

        $dailyData = [];
        $stats = [
            'hadir' => 0,
            'dl' => 0,
            'cuti' => 0,
            'sakit' => 0,
            'izin' => 0,
            'ld' => 0,
            'lp' => 0,
            'lds' => 0,
            'lps' => 0,
            'alpa' => 0,
            'libur' => 0,
            'needs_verif' => 0,
            'total_tl' => 0,
            'total_psw' => 0,
        ];

        if ($selectedUser) {
            // Bersihkan data lama jika ada nilai tl_minutes atau psw_minutes yang negatif
            AttendanceLog::where('user_id', $selectedUser->id)->where('tl_minutes', '<', 0)->update(['tl_minutes' => 0]);
            AttendanceLog::where('user_id', $selectedUser->id)->where('psw_minutes', '<', 0)->update(['psw_minutes' => 0]);

            $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
            $endOfMonth = $startOfMonth->copy()->endOfMonth();

            // Logs pegawai terpilih pada bulan yang ditentukan
            $logs = AttendanceLog::where('user_id', $selectedUser->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->orderBy('date', 'asc')
                ->get();

            $logsByDate = $logs->keyBy(function ($item) {
                return Carbon::parse($item->date)->toDateString();
            });

            // Sinkronisasi hari penugasan dinas luar dari ST
            $activeAssignmentDays = \DB::table('assignment_letter_user')
                ->join('assignment_letters', 'assignment_letter_user.assignment_letter_id', '=', 'assignment_letters.id')
                ->where('user_id', $selectedUser->id)
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->pluck('date')
                ->toArray();

            $approvedLetters = $selectedUser->letters()
                ->where('status', 'Approved')
                ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->where(function ($sub) use ($startOfMonth, $endOfMonth) {
                        $sub->where('date_start', '<=', $endOfMonth->toDateString())
                            ->whereRaw('COALESCE(date_end, date_start) >= ?', [$startOfMonth->toDateString()]);
                    })->orWhereNotNull('letter_user.execution_dates_list');
                })
                ->get();

            foreach ($approvedLetters as $al) {
                foreach ($al->getExecutionDatesForUser($selectedUser->id) as $dStr) {
                    if ($dStr >= $startOfMonth->toDateString() && $dStr <= $endOfMonth->toDateString()) {
                        $activeAssignmentDays[] = $dStr;
                    }
                }
            }
            $activeAssignmentDays = array_values(array_unique($activeAssignmentDays));

            // Hari libur nasional / cuti bersama
            $holidays = CalendarEvent::whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->whereIn('type', ['Holiday', 'Shared Leave'])
                ->pluck('date')
                ->toArray();

            $period = CarbonPeriod::create($startOfMonth, $endOfMonth);

            foreach ($period as $date) {
                $dateStr = $date->toDateString();
                $log = $logsByDate->get($dateStr);
                $isWeekend = $date->isWeekend();
                $isHoliday = in_array($dateStr, $holidays);
                $isWorkingDay = !$isWeekend && !$isHoliday;
                $hasST = in_array($dateStr, $activeAssignmentDays);

                $status = 'Hadir';
                if ($log && !empty($log->status)) {
                    $status = $log->status;
                } elseif ($hasST) {
                    $status = 'DL';
                } elseif (!$isWorkingDay) {
                    $status = 'Libur';
                } elseif (!$log || (empty($log->check_in) && empty($log->check_out))) {
                    $status = ($isWorkingDay && $date->lte(Carbon::today('Asia/Makassar'))) ? 'ALPA' : ($isWorkingDay ? 'Belum Ada Log' : 'Libur');
                }

                // Hitung statistik
                if ($status === 'Hadir') {
                    $stats['hadir']++;
                } elseif (in_array($status, ['DL', 'Tugas Luar (ST)'])) {
                    $stats['dl']++;
                } elseif ($status === 'Cuti') {
                    $stats['cuti']++;
                } elseif ($status === 'Sakit') {
                    $stats['sakit']++;
                } elseif ($status === 'Izin') {
                    $stats['izin']++;
                } elseif (in_array($status, ['LD', 'Lupa Absen Datang (LD)'])) {
                    $stats['ld']++;
                } elseif (in_array($status, ['LP', 'Lupa Absen Pulang (LP)'])) {
                    $stats['lp']++;
                } elseif (in_array($status, ['LDS', 'Lupa Absen Datang Bersurat (LDS)'])) {
                    $stats['lds']++;
                } elseif (in_array($status, ['LPS', 'Lupa Absen Pulang Bersurat (LPS)'])) {
                    $stats['lps']++;
                } elseif ($status === 'ALPA') {
                    $stats['alpa']++;
                } elseif ($status === 'Libur') {
                    $stats['libur']++;
                }

                $checkIn = $log ? $log->check_in : null;
                $checkOut = $log ? $log->check_out : null;

                $isExempt = in_array($status, ['DL', 'Tugas Luar (ST)', 'Cuti', 'Sakit', 'Izin', 'LDS', 'LPS', 'Libur']);
                $needsCheckInVerif = false;
                $needsCheckOutVerif = false;

                if ($isWorkingDay && !$isExempt) {
                    if (in_array($status, ['LD', 'Lupa Absen Datang (LD)']) || (empty($checkIn) && !empty($checkOut))) {
                        $needsCheckInVerif = true;
                    }
                    if (in_array($status, ['LP', 'Lupa Absen Pulang (LP)']) || (!empty($checkIn) && empty($checkOut))) {
                        $needsCheckOutVerif = true;
                    }
                    if (empty($checkIn) && empty($checkOut) && $log && $status === 'Hadir') {
                        $needsCheckInVerif = true;
                        $needsCheckOutVerif = true;
                    }
                }

                if ($needsCheckInVerif || $needsCheckOutVerif) {
                    $stats['needs_verif']++;
                }

                $tlVal = 0;
                $pswVal = 0;

                if ($log) {
                    $tlVal = max(0, (int)($log->tl_minutes ?? 0));
                    $pswVal = max(0, (int)($log->psw_minutes ?? 0));

                    // Auto-heal akurat menit TL & PSW dari jam riil jika status bukan bebas penalti
                    if (!$isExempt && $isWorkingDay) {
                        if (!empty($checkIn) && !$needsCheckInVerif) {
                            $checkInFormatted = strlen($checkIn) === 5 ? ($checkIn . ':00') : $checkIn;
                            $dtCheckIn = Carbon::parse($dateStr . ' ' . $checkInFormatted);
                            $dtStart = Carbon::parse($dateStr . ' 07:30:00');
                            $realTL = $dtCheckIn->gt($dtStart) ? (int)abs($dtCheckIn->diffInMinutes($dtStart)) : 0;
                            if ($tlVal !== $realTL) {
                                $tlVal = $realTL;
                                $log->update(['tl_minutes' => $tlVal]);
                            }
                        }

                        if (!empty($checkOut) && !$needsCheckOutVerif) {
                            $checkOutFormatted = strlen($checkOut) === 5 ? ($checkOut . ':00') : $checkOut;
                            $dtCheckOut = Carbon::parse($dateStr . ' ' . $checkOutFormatted);
                            $exitTarget = ($date->dayOfWeek == Carbon::FRIDAY) ? '16:30:00' : '16:00:00';
                            $dtEnd = Carbon::parse($dateStr . ' ' . $exitTarget);
                            $realPSW = $dtCheckOut->lt($dtEnd) ? (int)abs($dtEnd->diffInMinutes($dtCheckOut)) : 0;
                            if ($pswVal !== $realPSW) {
                                $pswVal = $realPSW;
                                $log->update(['psw_minutes' => $pswVal]);
                            }
                        }
                    }

                    $stats['total_tl'] += $tlVal;
                    $stats['total_psw'] += $pswVal;
                }

                $dailyData[] = [
                    'date' => $dateStr,
                    'day_name' => $date->translatedFormat('l'),
                    'formatted_date' => $date->translatedFormat('d M Y'),
                    'is_working_day' => $isWorkingDay,
                    'is_weekend' => $isWeekend,
                    'is_holiday' => $isHoliday,
                    'day_of_week' => $date->dayOfWeek,
                    'has_st' => $hasST,
                    'log_id' => $log ? $log->id : null,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'tl_minutes' => $tlVal,
                    'psw_minutes' => $pswVal,
                    'needs_check_in_verif' => $needsCheckInVerif,
                    'needs_check_out_verif' => $needsCheckOutVerif,
                    'status' => $status,
                    'notes' => $log ? $log->notes : null,
                    'source' => $log ? ($log->source ?: 'Mesin') : ($hasST ? 'ST' : '-'),
                ];
            }
        }

        return view('admin.attendance.manage', compact(
            'allPegawai',
            'monthYear',
            'selectedUser',
            'dailyData',
            'stats'
        ));
    }

    /**
     * SIPEGA: Update / Beri Keterangan & Status Kehadiran Pegawai
     */
    public function updateLog(Request $request)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'status' => 'required|string',
            'notes' => 'nullable|string|max:500',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'tl_minutes' => 'nullable|integer|min:0',
            'psw_minutes' => 'nullable|integer|min:0',
        ]);

        $userId = $request->user_id;
        $date = Carbon::parse($request->date)->toDateString();
        $status = $request->status;
        $notes = $request->notes;
        $checkIn = $request->check_in;
        $checkOut = $request->check_out;
        $isRamadhan = $request->boolean('is_ramadhan');

        $officeStartTime = $isRamadhan ? '08:00:00' : '07:30:00';
        $officeEndWeekday = $isRamadhan ? '15:00:00' : '16:00:00';
        $officeEndFriday = $isRamadhan ? '15:30:00' : '16:30:00';

        // Hitung menit keterlambatan (TL) dan pulang sebelum waktunya (PSW)
        if (in_array($status, ['DL', 'Tugas Luar (ST)', 'Cuti', 'Sakit', 'Izin', 'LDS', 'LPS', 'Libur'])) {
            $tlMinutes = 0;
            $pswMinutes = 0;
        } else {
            // Menit Terlambat (TL)
            if ($request->boolean('auto_calculate') || !$request->filled('tl_minutes')) {
                if (!empty($checkIn)) {
                    $checkInFormatted = strlen($checkIn) === 5 ? ($checkIn . ':00') : $checkIn;
                    $dtCheckIn = Carbon::parse($date . ' ' . $checkInFormatted);
                    $dtStart = Carbon::parse($date . ' ' . $officeStartTime);
                    $tlMinutes = $dtCheckIn->gt($dtStart) ? (int)abs($dtCheckIn->diffInMinutes($dtStart)) : 0;
                } else {
                    $tlMinutes = 0;
                }
            } else {
                $tlMinutes = (int)$request->tl_minutes;
            }

            // Menit Pulang Sebelum Waktu (PSW)
            if ($request->boolean('auto_calculate') || !$request->filled('psw_minutes')) {
                if (!empty($checkOut)) {
                    $checkOutFormatted = strlen($checkOut) === 5 ? ($checkOut . ':00') : $checkOut;
                    $dtCheckOut = Carbon::parse($date . ' ' . $checkOutFormatted);
                    $dayOfWeek = Carbon::parse($date)->dayOfWeek;
                    $exitTarget = ($dayOfWeek == Carbon::FRIDAY) ? $officeEndFriday : $officeEndWeekday;
                    $dtEnd = Carbon::parse($date . ' ' . $exitTarget);
                    $pswMinutes = $dtCheckOut->lt($dtEnd) ? (int)abs($dtEnd->diffInMinutes($dtCheckOut)) : 0;
                } else {
                    $pswMinutes = 0;
                }
            } else {
                $pswMinutes = (int)$request->psw_minutes;
            }
        }

        $log = AttendanceLog::firstOrNew([
            'user_id' => $userId,
            'date' => $date,
        ]);

        $log->status = $status;
        $log->notes = $notes;
        if ($request->filled('check_in')) {
            $log->check_in = $checkIn;
        }
        if ($request->filled('check_out')) {
            $log->check_out = $checkOut;
        }
        $log->tl_minutes = $tlMinutes;
        $log->psw_minutes = $pswMinutes;
        $log->source = 'Manual';
        $log->save();

        // Hitung ulang performa harian agar data Tukin & Raport Pegawai langsung mutakhir
        try {
            \Artisan::call('sipega:calculate-performance');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Calculate performance sync error: ' . $e->getMessage());
        }

        $pegawaiName = User::find($userId)?->name ?? 'Pegawai';
        $formattedDate = Carbon::parse($date)->translatedFormat('d M Y');

        return back()->with('success', "Keterangan dan kalkulasi kehadiran untuk {$pegawaiName} pada {$formattedDate} berhasil diperbarui (TL: {$tlMinutes} mnt, PSW: {$pswMinutes} mnt).");
    }

    /**
     * SIPEGA: Hitung Ulang Menit TL dan PSW Satu Bulan untuk Pegawai Terpilih
     */
    public function recalculateMonth(Request $request)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'month' => 'required|string',
            'is_ramadhan' => 'nullable|boolean',
        ]);

        $userId = $request->user_id;
        $user = User::findOrFail($userId);
        $month = $request->month;
        $isRamadhan = $request->boolean('is_ramadhan');

        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $officeStartTime = $isRamadhan ? '08:00:00' : '07:30:00';
        $officeEndWeekday = $isRamadhan ? '15:00:00' : '16:00:00';
        $officeEndFriday = $isRamadhan ? '15:30:00' : '16:30:00';

        $logs = AttendanceLog::where('user_id', $userId)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get();

        $countUpdated = 0;
        foreach ($logs as $log) {
            $date = Carbon::parse($log->date)->toDateString();
            $status = $log->status;

            if (in_array($status, ['DL', 'Tugas Luar (ST)', 'Cuti', 'Sakit', 'Izin', 'LDS', 'LPS', 'Libur'])) {
                $log->tl_minutes = 0;
                $log->psw_minutes = 0;
            } else {
                // Tandai verifikasi jika jam masuk / pulang kosong
                if (empty($log->check_in) && !empty($log->check_out) && in_array($status, ['Hadir', 'LD'])) {
                    $log->status = 'LD';
                    if (empty($log->notes)) {
                        $log->notes = 'Perlu Verifikasi: Jam masuk kosong (LD)';
                    }
                } elseif (!empty($log->check_in) && empty($log->check_out) && in_array($status, ['Hadir', 'LP'])) {
                    $log->status = 'LP';
                    if (empty($log->notes)) {
                        $log->notes = 'Perlu Verifikasi: Jam pulang kosong (LP)';
                    }
                }

                // Hitung TL: selisih jam masuk aktual dengan standar jika masuk setelah standar, 0 jika lebih awal atau tepat
                if ($log->check_in) {
                    $checkInFormatted = strlen($log->check_in) === 5 ? ($log->check_in . ':00') : $log->check_in;
                    $dtCheckIn = Carbon::parse($date . ' ' . $checkInFormatted);
                    $dtStart = Carbon::parse($date . ' ' . $officeStartTime);
                    $log->tl_minutes = $dtCheckIn->gt($dtStart) ? (int)abs($dtCheckIn->diffInMinutes($dtStart)) : 0;
                } else {
                    $log->tl_minutes = 0;
                }

                // Hitung PSW: selisih jam pulang aktual dengan target jika pulang sebelum target, 0 jika setelah atau tepat
                if ($log->check_out) {
                    $checkOutFormatted = strlen($log->check_out) === 5 ? ($log->check_out . ':00') : $log->check_out;
                    $dtCheckOut = Carbon::parse($date . ' ' . $checkOutFormatted);
                    $dayOfWeek = Carbon::parse($date)->dayOfWeek;
                    $exitTarget = ($dayOfWeek == Carbon::FRIDAY) ? $officeEndFriday : $officeEndWeekday;
                    $dtEnd = Carbon::parse($date . ' ' . $exitTarget);
                    $log->psw_minutes = $dtCheckOut->lt($dtEnd) ? (int)abs($dtEnd->diffInMinutes($dtCheckOut)) : 0;
                } else {
                    $log->psw_minutes = 0;
                }
            }

            $log->save();
            $countUpdated++;
        }

        // Hitung ulang performa harian
        try {
            \Artisan::call('sipega:calculate-performance');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Calculate performance recalculate error: ' . $e->getMessage());
        }

        $polaName = $isRamadhan ? 'Pola Ramadhan (08:00 / 15:00 / 15:30)' : 'Pola Normal (07:30 / 16:00 / 16:30)';
        return back()->with('success', "Menit Keterlambatan (TL) & Pulang Sebelum Waktu (PSW) untuk {$user->name} bulan {$month} berhasil dihitung ulang ({$countUpdated} hari data, {$polaName}).");
    }

    /**
     * SIPEGA: Hitung Ulang Menit TL dan PSW Satu Bulan untuk SEMUA Pegawai (All Pegawai)
     */
    public function recalculateAllEmployees(Request $request)
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan', 'Operator'])) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'month' => 'required|string',
            'is_ramadhan' => 'nullable|boolean',
        ]);

        ini_set('max_execution_time', 600);

        $month = $request->month;
        $isRamadhan = $request->boolean('is_ramadhan');

        $startOfMonth = Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $officeStartTime = $isRamadhan ? '08:00:00' : '07:30:00';
        $officeEndWeekday = $isRamadhan ? '15:00:00' : '16:00:00';
        $officeEndFriday = $isRamadhan ? '15:30:00' : '16:30:00';

        $logs = AttendanceLog::whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get();

        $countUpdated = 0;
        $affectedUsers = [];

        foreach ($logs as $log) {
            $date = Carbon::parse($log->date)->toDateString();
            $status = $log->status;

            if (in_array($status, ['DL', 'Tugas Luar (ST)', 'Cuti', 'Sakit', 'Izin', 'LDS', 'LPS', 'Libur'])) {
                $log->tl_minutes = 0;
                $log->psw_minutes = 0;
            } else {
                // Tandai verifikasi jika jam masuk / pulang kosong
                if (empty($log->check_in) && !empty($log->check_out) && in_array($status, ['Hadir', 'LD'])) {
                    $log->status = 'LD';
                    if (empty($log->notes)) {
                        $log->notes = 'Perlu Verifikasi: Jam masuk kosong (LD)';
                    }
                } elseif (!empty($log->check_in) && empty($log->check_out) && in_array($status, ['Hadir', 'LP'])) {
                    $log->status = 'LP';
                    if (empty($log->notes)) {
                        $log->notes = 'Perlu Verifikasi: Jam pulang kosong (LP)';
                    }
                }

                // Hitung TL: selisih jam masuk aktual dengan standar jika masuk setelah standar, 0 jika lebih awal atau tepat
                if ($log->check_in) {
                    $checkInFormatted = strlen($log->check_in) === 5 ? ($log->check_in . ':00') : $log->check_in;
                    $dtCheckIn = Carbon::parse($date . ' ' . $checkInFormatted);
                    $dtStart = Carbon::parse($date . ' ' . $officeStartTime);
                    $log->tl_minutes = $dtCheckIn->gt($dtStart) ? (int)abs($dtCheckIn->diffInMinutes($dtStart)) : 0;
                } else {
                    $log->tl_minutes = 0;
                }

                // Hitung PSW: selisih jam pulang aktual dengan target jika pulang sebelum target, 0 jika setelah atau tepat
                if ($log->check_out) {
                    $checkOutFormatted = strlen($log->check_out) === 5 ? ($log->check_out . ':00') : $log->check_out;
                    $dtCheckOut = Carbon::parse($date . ' ' . $checkOutFormatted);
                    $dayOfWeek = Carbon::parse($date)->dayOfWeek;
                    $exitTarget = ($dayOfWeek == Carbon::FRIDAY) ? $officeEndFriday : $officeEndWeekday;
                    $dtEnd = Carbon::parse($date . ' ' . $exitTarget);
                    $log->psw_minutes = $dtCheckOut->lt($dtEnd) ? (int)abs($dtEnd->diffInMinutes($dtCheckOut)) : 0;
                } else {
                    $log->psw_minutes = 0;
                }
            }

            $log->save();
            $countUpdated++;
            $affectedUsers[$log->user_id] = true;
        }

        // Hitung ulang performa harian agar data Tukin & Raport Pegawai langsung mutakhir
        try {
            \Artisan::call('sipega:calculate-performance');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Calculate performance recalculate all error: ' . $e->getMessage());
        }

        $totalUsers = count($affectedUsers);
        $polaName = $isRamadhan ? 'Pola Ramadhan (08:00 / 15:00 / 15:30)' : 'Pola Normal (07:30 / 16:00 / 16:30)';
        $monthName = Carbon::parse($month . '-01')->translatedFormat('F Y');

        return back()->with('success', "Menit TL & PSW untuk SEMUA Pegawai ({$totalUsers} pegawai, {$countUpdated} hari transaksi) periode {$monthName} berhasil dihitung ulang ({$polaName}).");
    }

    /**
     * 1. Presensi Harian (Status Kehadiran Hari Ini / Tanggal Terpilih)
     */
    public function daily(Request $request)
    {
        $authUser = auth()->user();
        $isPrivileged = in_array($authUser->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']) || $authUser->hasRole('Ketua GM');
        $date = $request->get('date', Carbon::now('Asia/Makassar')->toDateString());
        $parsedDate = Carbon::parse($date);

        $myLog = AttendanceLog::where('user_id', $authUser->id)
            ->whereDate('date', $date)
            ->first();

        $holiday = CalendarEvent::whereDate('date', $date)
            ->whereIn('type', ['Holiday', 'Shared Leave'])
            ->first();

        $dailyRows = collect();
        $stats = ['hadir' => 0, 'tl' => 0, 'dl' => 0, 'belum_rekam' => 0];

        if ($isPrivileged) {
            $employees = User::realPegawai()->orderBy('name')->get();
            $logsByUser = AttendanceLog::whereDate('date', $date)->get()->keyBy('user_id');

            foreach ($employees as $emp) {
                $log = $logsByUser->get($emp->id);
                $status = $log?->status ?: (($log?->check_in || $log?->check_out) ? 'Hadir' : 'Belum Ada Log');
                if (in_array($status, ['DL', 'Tugas Luar (ST)'])) {
                    $stats['dl']++;
                } elseif ($log && ($log->check_in || $log->check_out || $status === 'Hadir')) {
                    $stats['hadir']++;
                    if (($log->tl_minutes ?? 0) > 0) {
                        $stats['tl']++;
                    }
                } else {
                    $stats['belum_rekam']++;
                }

                $dailyRows->push([
                    'user' => $emp,
                    'log' => $log,
                    'status' => $status,
                ]);
            }
        }

        return view('attendance.daily', compact('authUser', 'isPrivileged', 'date', 'parsedDate', 'myLog', 'holiday', 'dailyRows', 'stats'));
    }

    /**
     * 2. Log Presensi (Catatan Rekam Kehadiran Kronologis)
     */
    public function log(Request $request)
    {
        $authUser = auth()->user();
        $isPrivileged = in_array($authUser->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']) || $authUser->hasRole('Ketua GM');

        $selectedUserId = $isPrivileged ? (int) $request->get('user_id', $authUser->id) : $authUser->id;
        $user = User::find($selectedUserId) ?: $authUser;
        $monthYear = $request->get('month', Carbon::now('Asia/Makassar')->format('Y-m'));
        $statusFilter = $request->get('status', 'all');

        $startOfMonth = Carbon::parse($monthYear . '-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $query = AttendanceLog::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderByDesc('date');

        if ($statusFilter === 'tl') {
            $query->where('tl_minutes', '>', 0);
        } elseif ($statusFilter === 'psw') {
            $query->where('psw_minutes', '>', 0);
        } elseif ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $logs = $query->get();
        $allPegawai = $isPrivileged ? User::realPegawai()->orderBy('name')->get() : collect([$authUser]);

        return view('attendance.log', compact('user', 'logs', 'monthYear', 'statusFilter', 'allPegawai', 'isPrivileged'));
    }

    /**
     * 3. Rekapitulasi Presensi (Ringkasan Bulanan Pegawai & Satker)
     */
    public function summary(Request $request)
    {
        $authUser = auth()->user();
        $isPrivileged = in_array($authUser->role, ['Admin', 'Pimpinan', 'Kasubag', 'Operator']) || $authUser->hasRole('Ketua GM');
        $monthYear = $request->get('month', Carbon::now('Asia/Makassar')->format('Y-m'));

        $selectedUserId = $isPrivileged ? (int) $request->get('user_id', $authUser->id) : $authUser->id;
        $user = User::find($selectedUserId) ?: $authUser;

        $recap = $this->buildRecapData($user, $monthYear);
        $recapData = $recap['recapData'];
        $summary = $recap['summary'];
        $allPegawai = $isPrivileged ? User::realPegawai()->orderBy('name')->get() : collect([$authUser]);

        $satkerRecap = collect();
        if ($isPrivileged) {
            foreach ($allPegawai->take(100) as $pegawai) {
                $pRecap = $this->buildRecapData($pegawai, $monthYear);
                $satkerRecap->push([
                    'user' => $pegawai,
                    'summary' => $pRecap['summary'],
                ]);
            }
        }

        return view('attendance.summary', compact('user', 'monthYear', 'recapData', 'summary', 'allPegawai', 'isPrivileged', 'satkerRecap'));
    }
}
