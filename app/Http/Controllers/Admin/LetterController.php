<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ExternalPartner;
use App\Models\Letter;
use App\Models\User;
use App\Support\LetterPdfAssets;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class LetterController extends Controller
{
    protected bool $isSpecial = false;
    protected string $routePrefix = 'letters';
    protected string $letterLabel = 'Surat Tugas';

    protected function authorizeContextAccess(): void
    {
        if ($this->isSpecial && auth()->user()?->role !== 'Kasubag') {
            abort(403, 'Akses Ditolak: Menu Surat Khusus hanya tersedia untuk level Kasubag.');
        }
    }

    protected function baseQuery()
    {
        return $this->isSpecial ? Letter::special() : Letter::regular();
    }

    protected function contextViewData(array $data = []): array
    {
        return array_merge([
            'isSpecial' => $this->isSpecial,
            'routePrefix' => $this->routePrefix,
            'letterLabel' => $this->letterLabel,
        ], $data);
    }

    public function index(Request $request)
    {
        $this->authorizeContextAccess();
        $query = $this->baseQuery()->with(['users', 'externalParticipants', 'creator']);

        // Level Pegawai hanya melihat yang sudah Approved yang menugaskan dirinya
        if (!$this->isSpecial && auth()->user()->role === 'Pegawai') {
            $query->where('status', 'Approved')
                  ->whereHas('users', function($q) {
                      $q->where('users.id', auth()->id());
                  });
        }

        // Filter Kategori (DLK, DLP, DLN)
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter Model (model_1 s.d model_5)
        if ($request->filled('st_model')) {
            $query->where('st_model', $request->st_model);
        }

        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('invitation_from', 'like', "%{$search}%");
            });
        }

        $letters = $query->latest()->paginate(15)->withQueryString();

        // Statistik ringkas: Khusus level Pegawai, hanya hitung rekap penugasan DL miliknya sendiri
        if (!$this->isSpecial && auth()->user()->role === 'Pegawai') {
            $user = auth()->user();
            $approvedLetters = $user->letters()->regular()->where('letters.status', 'Approved');

            $stats = [
                'total' => (clone $approvedLetters)->count(),
                'dlk' => (clone $approvedLetters)->where(function($q) {
                    $q->where('letters.category', 'DLK')->orWhereNull('letters.category');
                })->count(),
                'dlp' => (clone $approvedLetters)->where('letters.category', 'DLP')->count(),
                'dln' => (clone $approvedLetters)->where('letters.category', 'DLN')->count(),
                'draft' => 0,
                'approved' => (clone $approvedLetters)->count(),
            ];
        } else {
            // Statistik ringkas untuk Kasubag/Admin/Pimpinan/Operator
            $statsBase = $this->baseQuery();
            $stats = [
                'total' => (clone $statsBase)->count(),
                'dlk' => (clone $statsBase)->where(function($q) {
                    $q->where('category', 'DLK')->orWhereNull('category');
                })->count(),
                'dlp' => (clone $statsBase)->where('category', 'DLP')->count(),
                'dln' => (clone $statsBase)->where('category', 'DLN')->count(),
                'draft' => (clone $statsBase)->where('status', 'Draft')->count(),
                'approved' => (clone $statsBase)->where('status', 'Approved')->count(),
            ];
        }

        $suggestedNextNumber = Letter::generateNextNumber();
        return view('admin.letters.index', $this->contextViewData(compact('letters', 'stats', 'suggestedNextNumber')));
    }

    public function show($id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with(['users', 'externalParticipants', 'creator', 'approver'])->findOrFail($id);

        // Jika role Pegawai, pastikan dia ditugaskan di surat ini atau suratnya berstatus Approved
        if (!$this->isSpecial && auth()->user()->role === 'Pegawai') {
            $isAssigned = $letter->users->contains('id', auth()->id());
            if (!$isAssigned && $letter->status !== 'Approved') {
                return abort(403, 'Akses Ditolak: Anda tidak terdaftar pada penugasan surat ini.');
            }
        }

        $suggestedNextNumber = Letter::generateNextNumber();
        return view('admin.letters.show', $this->contextViewData(compact('letter', 'suggestedNextNumber')));
    }

    public function create()
    {
        $this->authorizeContextAccess();
        $users = User::orderBy('name')->get();
        $externalPartners = ExternalPartner::orderBy('institution')->orderBy('name')->get();
        
        // Template nomor otomatis
        $nextNumber = Letter::generateNextNumber();

        $defaultSignatory = [
            'name' => 'Dr. Jarwoko, M. Pd',
            'nip' => '197003191997031001',
            'position' => 'Kepala Balai Penjaminan Mutu Pendidikan Provinsi Kalimantan Timur'
        ];

        return view('admin.letters.create', $this->contextViewData(compact('users', 'externalPartners', 'nextNumber', 'defaultSignatory')));
    }

    public function store(Request $request)
    {
        $this->authorizeContextAccess();
        $request->validate([
            'st_model' => 'required|in:model_1,model_2,model_3,model_4,model_5',
            'category' => 'required|in:DLK,DLP,DLN',
            'number' => 'nullable|string|max:100',
            'sk_number' => 'nullable|string|max:150',
            'sk_date' => 'nullable|date',
            'title' => 'required|string|max:255',
            'execution_date_mode' => 'nullable|in:range,custom',
            'date_start' => 'required_unless:execution_date_mode,custom|nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'execution_dates_list' => 'nullable|array',
            'execution_dates_list.*' => 'nullable|date',
            'activity_date_text' => 'nullable|string|max:255',
            'custom_date_text' => 'nullable|string|max:255',
            'location' => 'required|string|max:255',
            'address' => 'nullable|string',
            'invitation_from' => 'nullable|string',
            'invitation_number' => 'nullable|string|max:150',
            'invitation_date' => 'nullable|date',
            'invitation_subject' => 'nullable|string',
            'dipa_source' => 'nullable|string',
            'signatory_name' => 'nullable|string|max:150',
            'signatory_nip' => 'nullable|string|max:50',
            'signature_date_type' => 'nullable|in:auto,manual',
            'signed_at' => 'nullable|date',
            'participants' => 'required|array|min:1',
            'participants.*.type' => 'nullable|in:internal,external',
            'participants.*.user_id' => 'required_unless:participants.*.type,external|nullable|exists:users,id',
            'participants.*.external_name' => 'required_if:participants.*.type,external|nullable|string|max:180',
            'participants.*.external_institution' => 'nullable|string|max:180',
        ]);

        // Model 1 mewajibkan tepat 1 orang
        if ($request->st_model === 'model_1' && count($request->participants) > 1) {
            return back()->withErrors(['participants' => 'Model 1 khusus untuk surat tugas 1 orang. Untuk lebih dari 1 orang, gunakan Model 2, 4, atau 5.'])->withInput();
        }

        [$mode, $headerDates, $dateStart, $dateEnd] = $this->resolveHeaderDates($request);
        if (empty($headerDates)) {
            return back()->withErrors(['date_start' => 'Harap isi minimal 1 tanggal pelaksanaan surat tugas.'])->withInput();
        }

        // Bangun daftar tanggal per peserta untuk validasi bentrok akurat (khusus pegawai internal BPMP)
        $userTargetDates = $this->buildParticipantTargetDates($request->participants, $headerDates);
        $participantUserIds = array_keys($userTargetDates);
        $conflicts = !empty($participantUserIds)
            ? $this->getDutyConflicts($participantUserIds, $dateStart, $dateEnd, null, false, $headerDates, $userTargetDates)
            : [];
        if (!empty($conflicts)) {
            $conflictErrors = [];
            foreach ($conflicts as $c) {
                $conflictErrors[] = "Pegawai {$c['user_name']} (NIP: {$c['user_nip']}) tidak dapat ditugaskan karena sedang berdinas pada kegiatan '{$c['title']}' (No. ST: {$c['letter_number']}) tanggal {$c['date_range']} di {$c['location']}.";
            }
            return back()->withErrors(['participants' => implode(' | ', $conflictErrors)])->withInput();
        }

        // Tentukan status awal berdasarkan tombol yang diklik
        $status = ($request->action_type === 'approve') ? 'Approved' : 'Draft';
        $inputNumber = $request->filled('number') ? trim((string) $request->number) : null;
        $finalNumber = $inputNumber ?: ($status === 'Approved' ? Letter::generateNextNumber() : null);

        $letter = Letter::create([
            'type' => 'ST',
            'is_special' => $this->isSpecial,
            'st_model' => $request->st_model,
            'category' => $request->category,
            'number' => $finalNumber,
            'sk_number' => $request->sk_number,
            'sk_date' => $request->sk_date,
            'title' => $request->title,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'execution_date_mode' => $mode,
            'execution_dates_list' => $mode === 'custom' ? $headerDates : null,
            'activity_date_text' => $request->filled('activity_date_text') ? trim((string) $request->activity_date_text) : null,
            'custom_date_text' => $request->filled('custom_date_text') ? trim((string) $request->custom_date_text) : null,
            'location' => $request->location,
            'address' => $request->address,
            'basis' => $request->basis,
            'purpose' => $request->purpose,
            'invitation_from' => $request->invitation_from,
            'invitation_number' => $request->invitation_number,
            'invitation_date' => $request->invitation_date,
            'invitation_subject' => $request->invitation_subject,
            'dipa_source' => $request->dipa_source,
            'show_keterangan' => $request->boolean('show_keterangan'),
            'break_closing_paragraph' => $request->boolean('break_closing_paragraph'),
            'signatory_name' => $request->signatory_name ?? 'Dr. Jarwoko, M. Pd',
            'signatory_nip' => $request->signatory_nip ?? '197003191997031001',
            'signature_date_type' => $request->signature_date_type ?? 'auto',
            'signed_at' => $request->signature_date_type === 'manual' ? $request->signed_at : null,
            'justification' => $request->justification,
            'created_by' => auth()->id() ?? 1,
            'status' => $status,
            'verification_token' => $status === 'Approved' ? bin2hex(random_bytes(16)) : null,
            'approved_by' => $status === 'Approved' ? auth()->id() : null,
            'approved_at' => $status === 'Approved' ? now() : null,
        ]);

        $this->syncParticipants($letter, $request->participants, $request->st_model);

        if ($this->isSpecial && $status === 'Approved') {
            $letter->fresh('users')->syncSpecialDlAttendance();
        }

        if ($this->isSpecial) {
            $msg = ($status === 'Approved')
                ? 'Surat Khusus berhasil dibuat dan langsung Disetujui (Approved). Status pegawai otomatis menjadi DL!'
                : 'Surat Khusus berhasil disimpan sebagai Draft.';
        } else {
            $msg = ($status === 'Approved') 
                ? 'Surat Tugas berhasil dibuat dan langsung Disetujui (Approved). Penugasan otomatis dihitung pada Rekap Tugas!'
                : 'Surat Tugas berhasil disimpan sebagai Draft.';
        }

        return redirect()->route($this->routePrefix . '.index')->with('success', $msg);
    }

    public function edit($id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with(['users', 'externalParticipants'])->findOrFail($id);
        $users = User::orderBy('name')->get();
        $externalPartners = ExternalPartner::orderBy('institution')->orderBy('name')->get();
        return view('admin.letters.edit', $this->contextViewData(compact('letter', 'users', 'externalPartners')));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with('users')->findOrFail($id);
        $previousDatesByUser = $this->isSpecial ? $letter->getExecutionDatesMap() : [];

        $request->validate([
            'st_model' => 'required|in:model_1,model_2,model_3,model_4,model_5',
            'category' => 'required|in:DLK,DLP,DLN',
            'number' => 'nullable|string|max:100',
            'sk_number' => 'nullable|string|max:150',
            'sk_date' => 'nullable|date',
            'title' => 'required|string|max:255',
            'execution_date_mode' => 'nullable|in:range,custom',
            'date_start' => 'required_unless:execution_date_mode,custom|nullable|date',
            'date_end' => 'nullable|date|after_or_equal:date_start',
            'execution_dates_list' => 'nullable|array',
            'execution_dates_list.*' => 'nullable|date',
            'activity_date_text' => 'nullable|string|max:255',
            'custom_date_text' => 'nullable|string|max:255',
            'location' => 'required|string|max:255',
            'address' => 'nullable|string',
            'signatory_name' => 'nullable|string|max:150',
            'signatory_nip' => 'nullable|string|max:50',
            'signature_date_type' => 'nullable|in:auto,manual',
            'signed_at' => 'nullable|date',
            'participants' => 'required|array|min:1',
            'participants.*.type' => 'nullable|in:internal,external',
            'participants.*.user_id' => 'required_unless:participants.*.type,external|nullable|exists:users,id',
            'participants.*.external_name' => 'required_if:participants.*.type,external|nullable|string|max:180',
            'participants.*.external_institution' => 'nullable|string|max:180',
        ]);

        // Model 1 mewajibkan tepat 1 orang
        if ($request->st_model === 'model_1' && count($request->participants) > 1) {
            return back()->withErrors(['participants' => 'Model 1 khusus untuk surat tugas 1 orang. Untuk lebih dari 1 orang, gunakan Model 2, 4, atau 5.'])->withInput();
        }

        [$mode, $headerDates, $dateStart, $dateEnd] = $this->resolveHeaderDates($request);
        if (empty($headerDates)) {
            return back()->withErrors(['date_start' => 'Harap isi minimal 1 tanggal pelaksanaan surat tugas.'])->withInput();
        }

        // Validasi bentrok jadwal pegawai (kecualikan surat ini sendiri, khusus internal BPMP)
        $userTargetDates = $this->buildParticipantTargetDates($request->participants, $headerDates);
        $participantUserIds = array_keys($userTargetDates);
        $conflicts = !empty($participantUserIds)
            ? $this->getDutyConflicts($participantUserIds, $dateStart, $dateEnd, $letter->id, false, $headerDates, $userTargetDates)
            : [];
        if (!empty($conflicts)) {
            $conflictErrors = [];
            foreach ($conflicts as $c) {
                $conflictErrors[] = "Pegawai {$c['user_name']} (NIP: {$c['user_nip']}) tidak dapat ditugaskan karena sedang berdinas pada kegiatan '{$c['title']}' (No. ST: {$c['letter_number']}) tanggal {$c['date_range']} di {$c['location']}.";
            }
            return back()->withErrors(['participants' => implode(' | ', $conflictErrors)])->withInput();
        }

        $letter->update([
            'st_model' => $request->st_model,
            'category' => $request->category,
            'number' => $request->number,
            'sk_number' => $request->sk_number,
            'sk_date' => $request->sk_date,
            'title' => $request->title,
            'date_start' => $dateStart,
            'date_end' => $dateEnd,
            'execution_date_mode' => $mode,
            'execution_dates_list' => $mode === 'custom' ? $headerDates : null,
            'activity_date_text' => $request->filled('activity_date_text') ? trim((string) $request->activity_date_text) : null,
            'custom_date_text' => $request->filled('custom_date_text') ? trim((string) $request->custom_date_text) : null,
            'location' => $request->location,
            'address' => $request->address,
            'basis' => $request->basis,
            'purpose' => $request->purpose,
            'invitation_from' => $request->invitation_from,
            'invitation_number' => $request->invitation_number,
            'invitation_date' => $request->invitation_date,
            'invitation_subject' => $request->invitation_subject,
            'dipa_source' => $request->dipa_source,
            'show_keterangan' => $request->boolean('show_keterangan'),
            'break_closing_paragraph' => $request->boolean('break_closing_paragraph'),
            'signatory_name' => $request->signatory_name,
            'signatory_nip' => $request->signatory_nip,
            'signature_date_type' => $request->signature_date_type ?? 'auto',
            'signed_at' => $request->signature_date_type === 'manual' ? $request->signed_at : null,
            'justification' => $request->justification,
        ]);

        if ($request->action_type === 'approve') {
            $letter->update([
                'status' => 'Approved',
                'number' => $letter->number ?: Letter::generateNextNumber(),
                'verification_token' => $letter->verification_token ?: bin2hex(random_bytes(16)),
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        } elseif ($request->action_type === 'unapprove') {
            $letter->update([
                'status' => 'Draft',
                'approved_by' => null,
                'approved_at' => null,
            ]);
        }

        $this->syncParticipants($letter, $request->participants, $request->st_model);

        if ($this->isSpecial) {
            $letter->fresh('users')->syncSpecialDlAttendance($previousDatesByUser);
        }

        return redirect()->route($this->routePrefix . '.index')->with('success', "{$this->letterLabel} berhasil diperbarui.");
    }

    protected function syncParticipants(Letter $letter, array $participants, string $stModel): void
    {
        $pivotData = [];
        $externalRows = [];

        foreach (array_values($participants) as $sortOrder => $p) {
            $type = ($p['type'] ?? 'internal') === 'external' ? 'external' : 'internal';
            $nip = isset($p['nip']) && trim((string) $p['nip']) !== '' ? trim((string) $p['nip']) : null;
            $rawGolongan = isset($p['golongan']) && trim((string) $p['golongan']) !== '' ? trim((string) $p['golongan']) : null;
            $golongan = $rawGolongan ? (User::formatPangkatGolongan($rawGolongan) ?: $rawGolongan) : null;
            $position = isset($p['position']) && trim((string) $p['position']) !== '' ? trim((string) $p['position']) : null;
            $customRole = $p['custom_role'] ?? null;
            if ($stModel === 'model_1') {
                $customRole = in_array($customRole, ['Narasumber', 'Mengikuti']) ? $customRole : 'Mengikuti';
            }

            $pDates = $this->resolveParticipantDates($p);
            $execDateLabel = isset($p['execution_dates']) ? trim((string) $p['execution_dates']) : null;
            if (empty($execDateLabel) && !empty($pDates)) {
                $execDateLabel = Letter::formatIndonesianDateList($pDates, false);
            }

            if ($type === 'external') {
                $extName = trim((string) ($p['external_name'] ?? ''));
                if ($extName === '') {
                    continue;
                }
                $institution = isset($p['external_institution']) && trim((string) $p['external_institution']) !== ''
                    ? trim((string) $p['external_institution'])
                    : null;

                $partnerId = !empty($p['external_partner_id']) ? (int) $p['external_partner_id'] : null;
                if (!$partnerId && !empty($p['save_to_partners'])) {
                    $partner = ExternalPartner::firstOrCreate(
                        ['name' => $extName, 'institution' => $institution],
                        ['nip' => $nip, 'golongan' => $golongan, 'position' => $position]
                    );
                    $partnerId = $partner->id;
                }

                $externalRows[] = [
                    'external_partner_id' => $partnerId,
                    'sort_order' => $sortOrder,
                    'name' => $extName,
                    'nip' => $nip,
                    'golongan' => $golongan,
                    'position' => $position,
                    'institution' => $institution,
                    'custom_role' => $customRole,
                    'keterangan' => $p['keterangan'] ?? null,
                    'city_destination' => $p['city_destination'] ?? null,
                    'venue' => $p['venue'] ?? null,
                    'execution_dates' => $execDateLabel ?: null,
                    'execution_dates_list' => !empty($pDates) ? $pDates : null,
                    'person_in_charge' => $p['person_in_charge'] ?? null,
                ];
                continue;
            }

            $userId = $p['user_id'] ?? null;
            if (!$userId) {
                continue;
            }

            $pivotData[$userId] = [
                'user_nip' => $nip,
                'user_golongan' => $golongan,
                'user_position' => $position,
                'custom_role' => $customRole,
                'keterangan' => $p['keterangan'] ?? null,
                'city_destination' => $p['city_destination'] ?? null,
                'venue' => $p['venue'] ?? null,
                'execution_dates' => $execDateLabel ?: null,
                'execution_dates_list' => !empty($pDates) ? json_encode($pDates) : null,
                'person_in_charge' => $p['person_in_charge'] ?? null,
                'sort_order' => $sortOrder,
            ];

            if (!empty($nip) && $nip !== '-') {
                $userObj = User::find($userId);
                if ($userObj && (empty($userObj->nip) || $userObj->nip === '-')) {
                    $userObj->update(['nip' => $nip]);
                }
            }
        }

        $letter->users()->sync($pivotData);
        $letter->externalParticipants()->delete();
        if (!empty($externalRows)) {
            $letter->externalParticipants()->createMany($externalRows);
        }
    }

    public function approve(Request $request, $id)
    {
        $this->authorizeContextAccess();
        if (!in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            return abort(403, 'Akses Ditolak.');
        }

        $request->validate([
            'number_mode' => 'nullable|in:auto,manual',
            'number' => 'nullable|string|max:120',
        ]);

        $letter = $this->baseQuery()->with('users')->findOrFail($id);

        // Verifikasi ketat tidak ada bentrok sebelum di-approve
        $headerDates = $letter->getExecutionDatesForUser(null);
        $userTargetDates = [];
        foreach ($letter->users as $u) {
            $userTargetDates[$u->id] = $letter->getExecutionDatesForUser($u->id);
        }
        $allFlatDates = !empty($userTargetDates) ? array_values(array_unique(array_merge(...array_values($userTargetDates)))) : $headerDates;
        $minDate = !empty($allFlatDates) ? min($allFlatDates) : $letter->date_start->format('Y-m-d');
        $maxDate = !empty($allFlatDates) ? max($allFlatDates) : ($letter->date_end ? $letter->date_end->format('Y-m-d') : $minDate);

        $participantUserIds = $letter->users->pluck('id')->toArray();
        $conflicts = !empty($participantUserIds)
            ? $this->getDutyConflicts(
                $participantUserIds,
                $minDate,
                $maxDate,
                $letter->id,
                false,
                $headerDates,
                $userTargetDates
            )
            : [];

        if (!empty($conflicts)) {
            $conflictList = [];
            foreach ($conflicts as $c) {
                $conflictList[] = "{$c['user_name']} (sedang berdinas pada '{$c['title']}' tanggal {$c['date_range']})";
            }
            return back()->with('error', 'Gagal menyetujui Surat Tugas! Terdapat bentrok jadwal pegawai yang sedang berdinas: ' . implode('; ', $conflictList));
        }

        $numberMode = $request->input('number_mode');
        $manualNumber = trim((string) $request->input('number', ''));

        if ($numberMode === 'manual') {
            if ($manualNumber === '') {
                return back()->with('error', 'Nomor Surat wajib diisi jika memilih mode Input Manual.');
            }
            $finalNumber = $manualNumber;
        } elseif ($numberMode === 'auto') {
            $finalNumber = $letter->number ?: Letter::generateNextNumber();
        } else {
            $finalNumber = $manualNumber !== '' ? $manualNumber : ($letter->number ?: Letter::generateNextNumber());
        }

        $letter->update([
            'status' => 'Approved',
            'number' => $finalNumber,
            'verification_token' => $letter->verification_token ?: bin2hex(random_bytes(16)),
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        if ($this->isSpecial) {
            $letter->fresh('users')->syncSpecialDlAttendance();
            return back()->with('success', "Surat Khusus ({$finalNumber}) berhasil Disetujui! Status kehadiran pegawai otomatis menjadi DL, serta tanda tangan Kepala, stempel, dan barcode PDF417 telah diaktifkan.");
        }

        return back()->with('success', "Surat Tugas ({$finalNumber}) berhasil Disetujui! Tanda tangan Kepala, stempel, dan barcode PDF417 verifikasi telah diaktifkan.");
    }

    public function unapprove($id)
    {
        $this->authorizeContextAccess();
        if (!in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            return abort(403, 'Akses Ditolak.');
        }

        $letter = $this->baseQuery()->with('users')->findOrFail($id);
        $previousDates = $this->isSpecial ? $letter->getExecutionDatesMap() : [];
        
        $letter->update([
            'status' => 'Draft',
            'approved_by' => null,
            'approved_at' => null,
        ]);

        if ($this->isSpecial) {
            $letter->removeSpecialDlAttendance($previousDates);
            return back()->with('success', 'Persetujuan Surat Khusus ' . ($letter->number ?: '') . ' berhasil DIBATALKAN. Status kembali menjadi DRAFT dan status DL otomatis disinkronkan.');
        }

        return back()->with('success', 'Persetujuan Surat Tugas ' . ($letter->number ?: '') . ' berhasil DIBATALKAN. Status kembali menjadi DRAFT dan perhitungan Rekap Dinas Luar otomatis disinkronkan.');
    }

    public function reject($id)
    {
        $this->authorizeContextAccess();
        if (!in_array(auth()->user()->role, ['Admin', 'Pimpinan', 'Kasubag'])) {
            return abort(403, 'Akses Ditolak.');
        }

        $letter = $this->baseQuery()->with('users')->findOrFail($id);
        $previousDates = $this->isSpecial ? $letter->getExecutionDatesMap() : [];
        $letter->update(['status' => 'Rejected']);

        if ($this->isSpecial) {
            $letter->removeSpecialDlAttendance($previousDates);
            return back()->with('success', 'Surat Khusus ditolak (Rejected). Status DL pegawai otomatis disinkronkan.');
        }

        return back()->with('success', 'Surat Tugas ditolak (Rejected). Data tidak dihitung dalam Rekap Dinas Luar.');
    }

    public function checkConflicts(Request $request)
    {
        $this->authorizeContextAccess();
        $request->validate([
            'execution_date_mode' => 'nullable|in:range,custom',
            'date_start' => 'required_unless:execution_date_mode,custom|nullable|date',
            'date_end' => 'nullable|date',
            'execution_dates_list' => 'nullable|array',
            'execution_dates_list.*' => 'nullable|date',
            'exclude_letter_id' => 'nullable|integer',
        ]);

        [$mode, $headerDates, $dateStart, $dateEnd] = $this->resolveHeaderDates($request);
        if (empty($headerDates)) {
            return response()->json(['success' => true, 'conflicts' => []]);
        }

        $excludeId = $request->exclude_letter_id;
        $conflicts = $this->getDutyConflicts([], $dateStart, $dateEnd, $excludeId, true, $headerDates);

        return response()->json([
            'success' => true,
            'conflicts' => $conflicts
        ]);
    }

    protected function resolveHeaderDates(Request $request): array
    {
        $mode = $request->input('execution_date_mode', 'range') === 'custom' ? 'custom' : 'range';

        if ($mode === 'custom') {
            $dates = Letter::normalizeDateArray($request->input('execution_dates_list', []));
            if (empty($dates) && $request->filled('date_start')) {
                $dates = Letter::expandDateRange($request->date_start, $request->date_end);
            }
            $dateStart = !empty($dates) ? min($dates) : date('Y-m-d');
            $dateEnd = !empty($dates) ? max($dates) : $dateStart;

            return [$mode, $dates, $dateStart, $dateEnd];
        }

        $dateStart = $request->date_start;
        $dateEnd = $request->date_end ?? $dateStart;
        $dates = Letter::expandDateRange($dateStart, $dateEnd);

        return [$mode, $dates, $dateStart, $dateEnd];
    }

    protected function resolveParticipantDates(array $participant): array
    {
        $dates = Letter::normalizeDateArray($participant['execution_dates_list'] ?? []);
        if (empty($dates) && !empty($participant['date_start'])) {
            $dates = Letter::expandDateRange(
                $participant['date_start'],
                $participant['date_end'] ?? $participant['date_start']
            );
        }

        return $dates;
    }

    protected function buildParticipantTargetDates(array $participants, array $headerDates): array
    {
        $map = [];
        foreach ($participants as $p) {
            if (($p['type'] ?? 'internal') === 'external') {
                continue;
            }
            $uid = $p['user_id'] ?? null;
            if (!$uid) {
                continue;
            }
            $pDates = $this->resolveParticipantDates($p);
            $map[(int) $uid] = !empty($pDates) ? $pDates : $headerDates;
        }
        return $map;
    }

    protected function getDutyConflicts(
        array $userIds,
        string $dateStart,
        ?string $dateEnd,
        ?int $excludeLetterId = null,
        bool $allBusy = false,
        ?array $headerDates = null,
        array $userTargetDates = []
    ): array {
        \Carbon\Carbon::setLocale('id');
        $dateEnd = $dateEnd ?? $dateStart;
        $headerDates = $headerDates ?: Letter::expandDateRange($dateStart, $dateEnd);

        $allTargetDates = $headerDates;
        foreach ($userTargetDates as $uDates) {
            $allTargetDates = array_merge($allTargetDates, $uDates);
        }
        $allTargetDates = array_values(array_unique($allTargetDates));
        $minTarget = !empty($allTargetDates) ? min($allTargetDates) : $dateStart;
        $maxTarget = !empty($allTargetDates) ? max($allTargetDates) : $dateEnd;

        $query = Letter::where('status', 'Approved')
            ->where(function ($q) use ($minTarget, $maxTarget) {
                $q->where(function ($sub) use ($minTarget, $maxTarget) {
                    $sub->whereDate('date_start', '<=', $maxTarget)
                        ->whereRaw('DATE(COALESCE(date_end, date_start)) >= ?', [$minTarget]);
                })->orWhereHas('users', function ($u) {
                    $u->whereNotNull('letter_user.execution_dates_list');
                });
            })
            ->with('users');

        if ($excludeLetterId) {
            $query->where('id', '!=', $excludeLetterId);
        }

        if (!$allBusy && !empty($userIds)) {
            $query->whereHas('users', function ($q) use ($userIds) {
                $q->whereIn('users.id', $userIds);
            });
        }

        $approvedLetters = $query->get();
        $conflicts = [];

        foreach ($approvedLetters as $approved) {
            foreach ($approved->users as $u) {
                if (!$allBusy && !in_array($u->id, $userIds)) {
                    continue;
                }

                $targetForUser = $userTargetDates[$u->id] ?? $headerDates;
                $approvedForUser = $approved->getExecutionDatesForUser($u->id);
                $overlap = array_values(array_intersect($targetForUser, $approvedForUser));

                if (empty($overlap)) {
                    continue;
                }

                if (!isset($conflicts[$u->id])) {
                    $dateText = $approved->getFormattedParticipantDates($u->pivot);
                    $maskSpecial = (bool) $approved->is_special && auth()->user()?->role !== 'Kasubag';

                    $conflicts[$u->id] = [
                        'user_id' => $u->id,
                        'user_name' => $u->name,
                        'user_nip' => $u->nip ?? '-',
                        'letter_id' => $maskSpecial ? null : $approved->id,
                        'letter_number' => $maskSpecial ? '-' : ($approved->number ?? '-'),
                        'title' => $maskSpecial ? 'Dinas Luar (DL)' : $approved->title,
                        'location' => $maskSpecial ? '-' : ($approved->location ?? '-'),
                        'date_range' => $dateText,
                        'overlap_dates' => $overlap,
                        'date_start' => $approved->date_start ? $approved->date_start->format('Y-m-d') : '',
                        'date_end' => $approved->date_end ? $approved->date_end->format('Y-m-d') : ($approved->date_start ? $approved->date_start->format('Y-m-d') : ''),
                    ];
                }
            }
        }

        return $conflicts;
    }

    public function downloadPdfSt($id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with(['users', 'externalParticipants', 'creator', 'approver'])->findOrFail($id);

        $ttdBase64 = '';
        $stempelBase64 = '';
        $barcodeBase64 = '';
        $qrBase64 = '';

        if ($letter->status === 'Approved') {
            $token = $letter->ensureVerificationToken();
            if ($token) {
                $barcodeBase64 = LetterPdfAssets::makePdf417DataUri(route('letters.verify_public', $token));
                $qrBase64 = $barcodeBase64;
            }
            $ttdBase64 = LetterPdfAssets::toTransparentPngDataUri(public_path('images/ttd kepala.png'), 215);
            $stempelBase64 = LetterPdfAssets::toTransparentPngDataUri(public_path('images/stempel lembaga.jpg'), 200, true);
        }

        $pdf = Pdf::loadView('admin.letters.pdf', compact('letter', 'ttdBase64', 'stempelBase64', 'barcodeBase64', 'qrBase64'));
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'dpi' => 150,
            'defaultFont' => 'Bookman'
        ]);

        $prefix = $this->isSpecial ? 'Surat_Khusus_' : 'Surat_Tugas_';
        $fileName = $prefix . str_replace(['/', '\\', ' '], '_', $letter->number ?? $letter->id) . '.pdf';
        return $pdf->stream($fileName);
    }

    public function verifyPublic(string $token)
    {
        $letter = Letter::with(['users', 'externalParticipants', 'approver'])
            ->where('verification_token', $token)
            ->first();

        $isValid = $letter !== null && $letter->status === 'Approved';

        return view('letters.verify', compact('letter', 'isValid'));
    }

    public function downloadPdfSk($id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with('users')->findOrFail($id);
        $pdf = Pdf::loadView('admin.letters.pdf_sk', compact('letter'));
        $pdf->setPaper('a4', 'portrait');
        return $pdf->stream('Surat_Keputusan_' . str_replace('/', '_', $letter->number) . '.pdf');
    }

    public function destroy($id)
    {
        $this->authorizeContextAccess();
        $letter = $this->baseQuery()->with('users')->findOrFail($id);
        $previousDates = $this->isSpecial ? $letter->getExecutionDatesMap() : [];
        if ($this->isSpecial) {
            $letter->removeSpecialDlAttendance($previousDates);
        }
        $letter->users()->detach();
        $letter->externalParticipants()->delete();
        $letter->delete();
        return redirect()->route($this->routePrefix . '.index')->with('success', "{$this->letterLabel} berhasil dihapus.");
    }
}
