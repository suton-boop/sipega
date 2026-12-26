<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CalendarEvent;
use App\Models\User;
use Carbon\Carbon;

class CalendarController extends Controller
{
    /**
     * Daftar Kalender Kerja SIPEGA (Interactive UI dengan penandaan Dinas Luar)
     */
    public function index(Request $request)
    {
        $currentYear = (int) now()->year;
        $year = (int) $request->get('year', $currentYear);
        if ($year < 2020 || $year > 2100) {
            $year = $currentYear;
        }

        $currentMonthIdx = (int) $request->get('month', now()->month);
        if ($currentMonthIdx < 1 || $currentMonthIdx > 12) {
            $currentMonthIdx = (int) now()->month;
        }

        // Daftar tahun tersedia (gabungan data DB + rentang tahun berjalan s.d. +2 tahun)
        $dbYears = CalendarEvent::query()
            ->pluck('date')
            ->map(fn ($d) => (int) Carbon::parse($d)->year)
            ->unique()
            ->values()
            ->all();
        $defaultYears = range($currentYear - 1, $currentYear + 2);
        $availableYears = array_values(array_unique(array_merge($dbYears, $defaultYears, [$year])));
        sort($availableYears);

        // Ambil semua event di tahun terpilih (Hari libur, cuti bersama, dll)
        $events = CalendarEvent::whereYear('date', $year)->orderBy('date')->get();

        // Pegawai yang dilihat jadwal tugas individunya
        // Khusus Admin/Pimpinan/Kasubag dapat memilih pegawai lain, pegawai biasa melihat jadwal diri sendiri
        if (in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            $selectedUserId = $request->get('user_id', auth()->id());
            $targetUser = User::find($selectedUserId) ?? auth()->user();
        } else {
            $targetUser = auth()->user();
        }

        // Ambil seluruh Surat Tugas Approved untuk pegawai ini di tahun terpilih
        $dutyLetters = $targetUser->letters()
            ->where('status', 'Approved')
            ->where(function($q) use ($year) {
                $q->whereYear('date_start', $year)
                  ->orWhereYear('date_end', $year);
            })
            ->get();

        // Petakan setiap tanggal Dinas Luar ke array map: 'YYYY-MM-DD' => [list data tugas]
        $dutyDates = [];
        $monthDutyCount = 0;
        foreach ($dutyLetters as $letter) {
            if (!$letter->date_start) continue;
            $cur = Carbon::parse($letter->date_start)->copy();
            $end = Carbon::parse($letter->date_end ?? $letter->date_start)->copy();
            while ($cur->lte($end)) {
                $dateStr = $cur->toDateString();
                if ($cur->year == $year && $cur->month == $currentMonthIdx) {
                    $monthDutyCount++;
                }
                if (!isset($dutyDates[$dateStr])) {
                    $dutyDates[$dateStr] = [];
                }
                $maskSpecial = (bool) $letter->is_special && auth()->user()->role !== 'Kasubag';
                $dutyDates[$dateStr][] = [
                    'id' => $maskSpecial ? null : $letter->id,
                    'number' => $maskSpecial ? '-' : ($letter->number ?? 'Tanpa Nomor'),
                    'title' => $maskSpecial ? 'Dinas Luar (DL)' : $letter->title,
                    'location' => $maskSpecial ? '-' : ($letter->location ?? 'Lokasi Penugasan'),
                    'category' => $letter->category,
                    'category_label' => $maskSpecial ? 'Dinas Luar (DL)' : $letter->category_label,
                    'dates' => Carbon::parse($letter->date_start)->translatedFormat('d M Y') . ($letter->date_end ? ' s.d ' . Carbon::parse($letter->date_end)->translatedFormat('d M Y') : ''),
                    'url' => $maskSpecial ? null : route($letter->is_special ? 'special-letters.show' : 'letters.show', $letter->id),
                ];
                $cur->addDay();
            }
        }

        // Daftar seluruh pegawai untuk dropdown filter jika user adalah Admin/Pimpinan/Kasubag
        $allUsers = in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag']) 
            ? User::orderBy('name')->get() 
            : collect([auth()->user()]);

        return view('admin.calendar.index', compact('events', 'year', 'availableYears', 'currentMonthIdx', 'targetUser', 'dutyDates', 'allUsers', 'monthDutyCount'));
    }

    /**
     * Tambah/Update Status Hari Kalender
     */
    public function store(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag']), 403, 'Akses Ditolak.');

        $request->validate([
            'date' => 'required|date',
            'type' => 'required|in:Working Day,Shared Leave,Holiday,Overtime',
            'description' => 'required|string'
        ]);

        CalendarEvent::updateOrCreate(
            ['date' => $request->date],
            ['type' => $request->type, 'description' => $request->description]
        );

        return back()->with('success', 'Kalender SIPEGA berhasil diperbarui.');
    }

    /**
     * Unduh Template CSV Import Kalender Kerja (Hari Libur Nasional & Cuti Bersama)
     */
    public function downloadTemplate(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag']), 403, 'Akses Ditolak.');

        $year = (int) $request->get('year', now()->year + 1);
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $filename = "template_kalender_sipega_{$year}.csv";

        return response()->streamDownload(function () use ($year) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar terbuka rapi di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['date', 'type', 'description']);
            fputcsv($out, ["{$year}-01-01", 'Holiday', "Tahun Baru {$year} Masehi"]);
            fputcsv($out, ["{$year}-08-17", 'Holiday', 'Hari Kemerdekaan Republik Indonesia']);
            fputcsv($out, ["{$year}-12-25", 'Holiday', 'Hari Raya Natal']);
            fputcsv($out, ["{$year}-12-26", 'Shared Leave', 'Contoh Cuti Bersama (ubah sesuai SKB)']);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * SIPEGA: Import Kalender dari Excel/CSV (Bulk, anti-duplikat via updateOrCreate)
     */
    public function import(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag']), 403, 'Akses Ditolak.');

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            $import = new \App\Imports\CalendarImport();
            \Maatwebsite\Excel\Facades\Excel::import($import, $request->file('excel_file'));

            if ($import->importedCount === 0) {
                return back()->with('error', 'Tidak ada baris tanggal valid yang berhasil di-import. Pastikan header kolom: date, type, description.');
            }

            $msg = "Kalender SIPEGA berhasil di-import/diperbarui: {$import->importedCount} tanggal tersimpan.";
            if ($import->skippedCount > 0) {
                $msg .= " ({$import->skippedCount} baris kosong/tidak valid dilewati.)";
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }
}
