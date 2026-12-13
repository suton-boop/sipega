<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Tampilkan halaman User Management untuk Admin dengan Filter
     */
    public function index(Request $request)
    {
        // Pastikan hanya admin/kasubag/pimpinan yang bisa lihat (Role Based)
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan'])) {
            return abort(403, 'Akses Ditolak.');
        }

        $query = User::where('id', '!=', auth()->id());

        // 1. Filter Pencarian: Nama, NIP, Email, Jabatan, atau Grade
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('nip', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('grade', 'LIKE', "%{$search}%")
                  ->orWhere('position', 'LIKE', "%{$search}%");
            });
        }

        // 2. Filter Peran (Role)
        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        // 3. Filter Grade Tukin
        if ($request->filled('grade') && $request->grade !== 'all') {
            $query->where('grade', $request->grade);
        }

        // 3. Filter Status Aktif
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // 4. Filter Device Binding (Kunci HP)
        if ($request->filled('device') && $request->device !== 'all') {
            if ($request->device === 'locked') {
                $query->whereNotNull('device_id');
            } elseif ($request->device === 'unbound') {
                $query->whereNull('device_id');
            }
        }

        $totalUsers = User::where('id', '!=', auth()->id())->count();
        $perPage = (int) $request->input('per_page', 10);
        if ($perPage <= 0) {
            $perPage = 10;
        }
        $users = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('admin.users.index', compact('users', 'totalUsers'));
    }

    /**
     * Update data fleksibel: Role, Drive, Status, Reset Device
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $request->validate([
            'name'              => 'required|string|max:255',
            'nip'               => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'role'              => ['required', Rule::in(['Admin', 'Pimpinan', 'Kasubag', 'Ketua GM', 'Pegawai', 'Operator', 'Sekpri'])],
            'position'          => 'nullable|string|max:255',
            'gugus_mutu'        => 'nullable|string|max:100',
            'golongan'          => 'nullable|string|max:100',
            'grade'             => 'nullable|string|max:20',
            'drive_folder_link' => 'nullable|string|max:1000', // pakai string, bukan url, agar URL Google Drive tidak ditolak
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        // Update foto jika ada file baru diupload
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('photos', 'public');
            $user->photo = $path;
        }

        // Data utama
        $user->name     = trim($request->name);
        $user->role     = $request->role;
        $user->position  = $request->input('position');   // simpan apa adanya (boleh null/kosong)
        $user->gugus_mutu = $request->input('gugus_mutu'); // simpan apa adanya (boleh null/kosong)

        // NIP: simpan hanya angka jika ada, jangan null-kan kalau memang diisi
        $nipInput = trim($request->input('nip', ''));
        if ($nipInput !== '') {
            $cleanNip = preg_replace('/[^0-9]/', '', $nipInput);
            $user->nip = $cleanNip !== '' ? $cleanNip : $nipInput;
        } else {
            $user->nip = null;
        }

        // Golongan
        $golonganInput = $request->input('golongan');
        if (!empty($golonganInput)) {
            $user->golongan = User::formatPangkatGolongan($golonganInput) ?: $golonganInput;
        } else {
            $user->golongan = null;
        }

        // Grade / Kelas Jabatan (KJ) & Sinkronisasi Tarif Tukin
        $gradeInput = trim((string)$request->input('grade', ''));
        if ($gradeInput !== '') {
            $cleanGrade = preg_replace('/[^0-9]/', '', $gradeInput);
            $user->grade = $cleanGrade !== '' ? $cleanGrade : $gradeInput;
            $rate = \App\Services\TukinCalculatorService::OFFICIAL_RATES[$user->grade] ?? null;
            if ($rate) {
                $user->base_tukin = $rate;
            }
            $user->syncJobClassFromGrade();
        } else {
            $user->grade = null;
            $user->job_class_id = null;
        }

        // Link folder Drive — simpan langsung tanpa strict URL validation
        $driveLink = trim($request->input('drive_folder_link', ''));
        $user->drive_folder_link = $driveLink !== '' ? $driveLink : null;

        // Status Aktif (checkbox)
        $user->is_active = $request->has('is_active');

        // Reset Device Binding (buka kunci HP)
        if ($request->input('reset_device') == '1') {
            $user->device_id = null;
        }
        
        // Reset Password ke NIP
        $passwordResetNote = '';
        if ($request->input('reset_password') == '1') {
            $cleanNip = !empty($user->nip) ? preg_replace('/[^0-9]/', '', (string)$user->nip) : null;
            $defaultPassword = $cleanNip ?: '12345678';
            $user->password = Hash::make($defaultPassword);
            $passwordResetNote = $cleanNip 
                ? " dan password berhasil direset ke NIP ({$cleanNip})" 
                : " dan password direset ke default (12345678)";
        }

        try {
            $user->save();
        } catch (\Illuminate\Database\QueryException $e) {
            // Jika kolom 'role' masih tipe ENUM lama di database, ubah otomatis menjadi VARCHAR
            if (str_contains($e->getMessage(), 'role') || $e->getCode() == '01000' || ($e->errorInfo[1] ?? null) == 1265) {
                try {
                    \Illuminate\Support\Facades\DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'Pegawai'");
                    $user->save();
                } catch (\Throwable $ex) {
                    throw $e;
                }
            } else {
                throw $e;
            }
        }

        // Sync role Spatie jika digunakan
        if (method_exists($user, 'syncRoles')) {
            try {
                $user->syncRoles([$user->role]);
            } catch (\Throwable $e) {}
        }

        return back()->with('success', "✅ Data {$user->name} berhasil diperbarui{$passwordResetNote}.");
    }

    /**
     * Kalkulasi ulang skor performa seluruh pegawai
     */
    public function recalculatePerformance()
    {
        if (!in_array(auth()->user()->role, ['Admin', 'Kasubag', 'Pimpinan'])) {
            return abort(403);
        }

        $service = new \App\Services\PerformanceService();
        $users = User::realPegawai()->get();
        
        foreach ($users as $user) {
            $service->updateScore($user);
        }

        return back()->with('success', 'Skor performa seluruh pegawai berhasil di-kalkulasi ulang berdasarkan bobot adil SIPEGA.');
    }

    /**
     * Import Data Pegawai dari Excel
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\UserImport, $request->file('file'));
            return back()->with('success', 'Data pegawai berhasil di-import dari Excel.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal meng-import data. Pastikan format kolom sudah benar. Error: ' . $e->getMessage());
        }
    }

    /**
     * Download Template Excel Pegawai
     */
    public function downloadTemplate(Request $request)
    {
        $withData = $request->boolean('with_data') || $request->get('with_data') === '1';

        if ($request->get('format') === 'csv') {
            $headers = ['Nama', 'NIP', 'Jabatan', 'Golongan', 'KJ', 'Role', 'Email'];
            $filename = $withData 
                ? "Data_Pegawai_Update_Grade_SIPEGA_" . date('Ymd') . ".csv" 
                : "Template_Import_Pegawai_SIPEGA.csv";
            
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
            fputcsv($handle, $headers, ';');
            
            if ($withData) {
                $users = User::where('is_active', true)->orderBy('name')->get();
                foreach ($users as $u) {
                    $cleanNip = !empty($u->nip) ? preg_replace('/[^0-9]/', '', (string)$u->nip) : '';
                    fputcsv($handle, [
                        $u->name,
                        $cleanNip !== '' ? ('="' . $cleanNip . '"') : '',
                        $u->position ?? '',
                        $u->pangkat_golongan ?? $u->golongan ?? '',
                        $u->grade ?? '',
                        $u->role ?? 'Pegawai',
                        $u->email ?? '',
                    ], ';');
                }
            } else {
                fputcsv($handle, ['Ahmad Fauzi, S.Pd', '="198705122011011002"', 'Widyaprada Ahli Muda', 'Penata, III/c', '9', 'Pegawai', 'ahmad.fauzi@bpmpkaltim.id'], ';');
                fputcsv($handle, ['Siti Rahmah, M.Pd', '="199003152014022003"', 'Pengembang Penilaian Pendidikan', 'Penata Muda Tingkat I, III/b', '8', 'Pegawai', 'siti.rahmah@bpmpkaltim.id'], ';');
            }

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="'.$filename.'"');
            fclose($handle);
            exit;
        }

        $filename = $withData 
            ? "Data_Pegawai_Update_Grade_SIPEGA_" . date('Ymd') . ".xlsx" 
            : "Template_Import_Pegawai_SIPEGA.xlsx";

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\EmployeeTemplateExport($withData), $filename);
    }

    /**
     * Simpan Pegawai Baru Secara Manual
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'nip' => 'required|string|unique:users',
            'role' => ['required', Rule::in(['Admin', 'Pimpinan', 'Kasubag', 'Ketua GM', 'Pegawai', 'Operator', 'Sekpri'])],
            'position' => 'nullable|string|max:255',
            'gugus_mutu' => 'nullable|string|max:100',
            'golongan' => 'nullable|string|max:100',
            'grade' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('photos', 'public');
            $photoPath = $path;
        }

        $gradeInput = trim((string)$request->input('grade', ''));
        $cleanGrade = $gradeInput !== '' ? (preg_replace('/[^0-9]/', '', $gradeInput) ?: $gradeInput) : null;
        $baseTukin = ($cleanGrade && isset(\App\Services\TukinCalculatorService::OFFICIAL_RATES[$cleanGrade])) 
            ? \App\Services\TukinCalculatorService::OFFICIAL_RATES[$cleanGrade] 
            : null;

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'nip' => $request->nip,
            'role' => $request->role,
            'position' => $request->position,
            'gugus_mutu' => $request->gugus_mutu,
            'golongan' => User::formatPangkatGolongan($request->golongan) ?: $request->golongan,
            'grade' => $cleanGrade,
            'base_tukin' => $baseTukin,
            'password' => Hash::make($request->password),
            'is_active' => true,
            'photo' => $photoPath,
        ];

        try {
            $user = User::create($userData);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'role') || $e->getCode() == '01000' || ($e->errorInfo[1] ?? null) == 1265) {
                try {
                    \Illuminate\Support\Facades\DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'Pegawai'");
                    $user = User::create($userData);
                } catch (\Throwable $ex) {
                    throw $e;
                }
            } else {
                throw $e;
            }
        }

        $user->assignRole($request->role);

        return back()->with('success', "Pegawai {$user->name} berhasil ditambahkan ke sistem.");
    }

    /**
     * Hapus Data Pegawai (Khusus Level Admin)
     */
    public function destroy($id)
    {
        // 1. Otorisasi Ketat: Hanya role 'Admin' yang memiliki hak menghapus
        if (auth()->user()->role !== 'Admin') {
            return abort(403, 'Akses ditolak: Hanya Administrator yang berhak menghapus data pegawai.');
        }

        // 2. Cegah Admin menghapus akunnya sendiri
        if (auth()->id() == $id) {
            return back()->with('error', 'Tindakan Ditolak: Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user = User::findOrFail($id);
        $name = $user->name;
        $nip = $user->nip;

        // 3. Hapus foto profil dari disk jika ada
        if ($user->photo && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->photo)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->photo);
        }

        // 4. Hapus data pegawai (relasi di tabel lain akan cascade delete)
        $user->delete();

        return back()->with('success', "Pegawai {$name} (NIP: " . ($nip ?: '-') . ") berhasil dihapus secara permanen dari sistem.");
    }
}
