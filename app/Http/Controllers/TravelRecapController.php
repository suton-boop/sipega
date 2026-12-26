<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\AssignmentLetter;
use App\Models\User;
use Illuminate\Http\Request;

class TravelRecapController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->year ?? date('Y');

        // Jika role Pegawai, hanya tampilkan rekap perjalanan dinas milik pegawai tersebut
        if (auth()->user()->role === 'Pegawai') {
            $pegawai = User::where('id', auth()->id())->get();
        } else {
            // Mengambil seluruh pegawai riil (di luar Administrator / Pimpinan / Sekpri)
            $pegawai = User::realPegawai()->orderBy('name')->get();
        }

        $fullRecap = $pegawai->map(function ($user) use ($year) {
            // Hitung Surat Tugas Approved per Kategori
            $dlkCount = $user->letters()
                ->regular()
                ->where('status', 'Approved')
                ->where(function($q) {
                    $q->where('category', 'DLK')
                      ->orWhereNull('category'); // Fallback data lama
                })
                ->whereYear('date_start', $year)
                ->count();

            $dlpCount = $user->letters()
                ->regular()
                ->where('status', 'Approved')
                ->where('category', 'DLP')
                ->whereYear('date_start', $year)
                ->count();

            $dlnCount = $user->letters()
                ->regular()
                ->where('status', 'Approved')
                ->where('category', 'DLN')
                ->whereYear('date_start', $year)
                ->count();

            // Total Surat Tugas Formal Approved
            $externalCount = $dlkCount + $dlpCount + $dlnCount;

            // Hitung Penugasan Internal (AssignmentLetter) jika ada
            $internalCount = $user->assignmentLetters()
                ->whereYear('date', $year)
                ->count();

            $total = $externalCount + $internalCount;

            return [
                'user' => $user,
                'dlk_count' => $dlkCount,
                'dlp_count' => $dlpCount,
                'dln_count' => $dlnCount,
                'external_count' => $externalCount,
                'internal_count' => $internalCount,
                'total_trips' => $total,
                'is_grounded' => $total === 0
            ];
        });

        // Pisahkan data untuk tampilan yang lebih rapi
        $activeRecap = $fullRecap->where('total_trips', '>', 0);
        $zeroRecap = $fullRecap->where('total_trips', '==', 0);

        return view('admin.travel.recap', compact('activeRecap', 'zeroRecap', 'year'));
    }
}
