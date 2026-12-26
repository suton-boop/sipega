<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Letter extends Model
{
    protected $fillable = [
        'type',
        'is_special',
        'st_model',
        'category',
        'number',
        'sk_number',
        'sk_date',
        'title',
        'date_start',
        'date_end',
        'execution_date_mode',
        'execution_dates_list',
        'activity_date_text',
        'custom_date_text',
        'location',
        'address',
        'basis',
        'purpose',
        'invitation_from',
        'invitation_number',
        'invitation_date',
        'invitation_subject',
        'dipa_source',
        'show_keterangan',
        'break_closing_paragraph',
        'signatory_name',
        'signatory_nip',
        'signature_date_type',
        'signed_at',
        'file_pdf',
        'justification',
        'created_by',
        'status',
        'verification_token',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'is_special' => 'boolean',
        'show_keterangan' => 'boolean',
        'break_closing_paragraph' => 'boolean',
        'invitation_date' => 'date',
        'sk_date' => 'date',
        'date_start' => 'date',
        'date_end' => 'date',
        'execution_dates_list' => 'array',
        'signed_at' => 'date',
        'approved_at' => 'datetime',
    ];

    public function scopeRegular($query)
    {
        return $query->where(function ($q) {
            $q->where('is_special', false)->orWhereNull('is_special');
        });
    }

    public function scopeSpecial($query)
    {
        return $query->where('is_special', true);
    }

    /**
     * Kumpulkan peta [user_id => array<Y-m-d>] untuk seluruh peserta internal surat ini.
     */
    public function getExecutionDatesMap(): array
    {
        $this->loadMissing('users');
        $map = [];
        foreach ($this->users as $u) {
            $map[(int) $u->id] = $this->getExecutionDatesForUser($u->id);
        }
        return $map;
    }

    /**
     * Sinkronkan status kehadiran DL di tabel attendance_logs untuk Surat Khusus yang Disetujui.
     * Catatan dibuat generik ("Dinas Luar (DL)") agar isi/nomor surat khusus tidak bocor ke modul lain.
     */
    public function syncSpecialDlAttendance(array $previousDatesByUser = []): void
    {
        if (!$this->is_special) {
            return;
        }

        if ($this->status !== 'Approved') {
            $this->removeSpecialDlAttendance($previousDatesByUser ?: $this->getExecutionDatesMap());
            return;
        }

        $currentMap = $this->getExecutionDatesMap();

        // Bersihkan tanggal lama yang tidak lagi termasuk dalam surat ini
        $removedMap = [];
        foreach ($previousDatesByUser as $userId => $oldDates) {
            $newDates = $currentMap[$userId] ?? [];
            $diff = array_values(array_diff($oldDates, $newDates));
            if (!empty($diff)) {
                $removedMap[(int) $userId] = $diff;
            }
        }
        if (!empty($removedMap)) {
            $this->removeSpecialDlAttendance($removedMap);
        }

        foreach ($currentMap as $userId => $dates) {
            foreach ($dates as $dateStr) {
                $log = AttendanceLog::where('user_id', $userId)
                    ->whereDate('date', $dateStr)
                    ->first();

                if ($log) {
                    $log->update([
                        'status' => 'DL',
                        'tl_minutes' => 0,
                        'psw_minutes' => 0,
                        'approval_status' => 'Approved',
                        'source' => 'ST',
                        'notes' => empty($log->notes) ? 'Dinas Luar (DL)' : $log->notes,
                    ]);
                } else {
                    AttendanceLog::create([
                        'user_id' => $userId,
                        'date' => $dateStr,
                        'tl_minutes' => 0,
                        'psw_minutes' => 0,
                        'status' => 'DL',
                        'notes' => 'Dinas Luar (DL)',
                        'approval_status' => 'Approved',
                        'source' => 'ST',
                    ]);
                }
            }
        }
    }

    /**
     * Hapus baris attendance_logs DL otomatis milik Surat Khusus (hanya jika tidak ada scan mesin
     * dan tidak ada surat tugas lain yang masih Approved pada tanggal tersebut).
     */
    public function removeSpecialDlAttendance(?array $datesByUser = null): void
    {
        if (!$this->is_special) {
            return;
        }

        $map = $datesByUser ?? $this->getExecutionDatesMap();

        foreach ($map as $userId => $dates) {
            $user = User::find($userId);
            if (!$user) {
                continue;
            }

            foreach (array_unique($dates) as $dateStr) {
                $stillCoveredByOtherLetter = self::where('id', '!=', $this->id)
                    ->where('status', 'Approved')
                    ->whereHas('users', fn ($q) => $q->where('users.id', $userId))
                    ->with('users')
                    ->get()
                    ->contains(fn (self $other) => in_array($dateStr, $other->getExecutionDatesForUser($userId), true));

                $stillCoveredByQuickSt = AssignmentLetter::whereDate('date', '<=', $dateStr)
                    ->whereRaw('COALESCE(end_date, date) >= ?', [$dateStr])
                    ->whereHas('users', fn ($q) => $q->where('users.id', $userId))
                    ->exists();

                if ($stillCoveredByOtherLetter || $stillCoveredByQuickSt) {
                    continue;
                }

                AttendanceLog::where('user_id', $userId)
                    ->whereDate('date', $dateStr)
                    ->where('source', 'ST')
                    ->where('status', 'DL')
                    ->where('notes', 'Dinas Luar (DL)')
                    ->whereNull('check_in')
                    ->whereNull('check_out')
                    ->delete();
            }
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Hasilkan nomor urut resmi Surat Tugas berikutnya untuk tahun berjalan.
     */
    public static function generateNextNumber(?int $year = null): string
    {
        $year = $year ?: (int) date('Y');
        $suffix = "/C6.24/DM.00.02/{$year}";

        $numbers = self::whereNotNull('number')
            ->where('number', 'like', '%' . $suffix)
            ->pluck('number');

        $maxSeq = 0;
        foreach ($numbers as $num) {
            if (preg_match('/^(\d+)\//', trim((string) $num), $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        $nextSeq = max($maxSeq + 1, self::whereYear('created_at', $year)->count() + 1);
        return sprintf('%04d%s', $nextSeq, $suffix);
    }

    /**
     * Pastikan Surat Tugas berstatus Approved memiliki token verifikasi QR unik.
     */
    public function ensureVerificationToken(): ?string
    {
        if ($this->status !== 'Approved') {
            return null;
        }

        if (empty($this->verification_token)) {
            $this->verification_token = bin2hex(random_bytes(16));
            $this->saveQuietly();
        }

        return $this->verification_token;
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'letter_user')
            ->withPivot(
                'user_nip',
                'user_golongan',
                'user_position',
                'report_text', 
                'report_photo_1', 
                'report_photo_2', 
                'report_status',
                'custom_role',
                'keterangan',
                'city_destination',
                'venue',
                'execution_dates',
                'execution_dates_list',
                'person_in_charge',
                'sort_order'
            )
            ->withTimestamps();
    }

    public function externalParticipants()
    {
        return $this->hasMany(LetterExternalParticipant::class, 'letter_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Gabungkan peserta internal (BPMP) dan eksternal (Mitra/APTP) sesuai urutan baris.
     */
    public function getCombinedParticipantsAttribute()
    {
        $items = collect();

        foreach ($this->users as $idx => $u) {
            $pivot = $u->pivot;
            $items->push((object) [
                'is_external' => false,
                'sort_order' => (int) ($pivot->sort_order ?? $idx),
                'user_id' => $u->id,
                'name' => $u->name,
                'nip' => $pivot->user_nip ?: ($u->nip ?? null),
                'golongan' => self::formatGolonganSafe($pivot->user_golongan) ?: ($u->pangkat_golongan ?? $u->golongan ?? null),
                'position' => $pivot->user_position ?: ($u->position ?? 'Widyaprada Ahli Madya'),
                'institution' => 'BPMP Provinsi Kalimantan Timur',
                'custom_role' => $pivot->custom_role ?? 'Petugas',
                'keterangan' => $pivot->keterangan ?? null,
                'city_destination' => $pivot->city_destination ?? null,
                'venue' => $pivot->venue ?? null,
                'execution_dates' => $pivot->execution_dates ?? null,
                'execution_dates_list' => $pivot->execution_dates_list ?? null,
                'person_in_charge' => $pivot->person_in_charge ?? null,
                'formatted_dates' => $this->getFormattedParticipantDates($pivot),
                'user_model' => $u,
                'external_model' => null,
            ]);
        }

        foreach ($this->externalParticipants as $idx => $ext) {
            $items->push((object) [
                'is_external' => true,
                'sort_order' => (int) ($ext->sort_order ?? (1000 + $idx)),
                'user_id' => null,
                'name' => $ext->name,
                'nip' => $ext->nip,
                'golongan' => self::formatGolonganSafe($ext->golongan) ?: $ext->golongan,
                'position' => $ext->position ?: 'Mitra / Pegawai Eksternal',
                'institution' => $ext->institution,
                'custom_role' => $ext->custom_role ?? 'Petugas',
                'keterangan' => $ext->keterangan,
                'city_destination' => $ext->city_destination,
                'venue' => $ext->venue,
                'execution_dates' => $ext->execution_dates,
                'execution_dates_list' => $ext->execution_dates_list,
                'person_in_charge' => $ext->person_in_charge,
                'formatted_dates' => $this->getFormattedParticipantDates($ext),
                'user_model' => null,
                'external_model' => $ext,
            ]);
        }

        return $items->sortBy('sort_order')->values();
    }

    private static function formatGolonganSafe(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }
        return User::formatPangkatGolongan($raw) ?: $raw;
    }

    public function travelReports()
    {
        return $this->hasMany(\App\Models\TravelReport::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match($this->category) {
            'DLK' => 'Kegiatan Kantor (DLK)',
            'DLP' => 'Kegiatan Pusat (DLP)',
            'DLN' => 'Kegiatan Kemitraan (DLN)',
            default => 'Kegiatan Kantor (DLK)',
        };
    }

    public function getModelLabelAttribute(): string
    {
        return match($this->st_model) {
            'model_1' => 'Model 1 (1 Orang)',
            'model_2' => 'Model 2 (>1 Orang)',
            'model_3' => 'Model 3 (Daring)',
            'model_4' => 'Model 4 (Lampiran Matriks)',
            'model_5' => 'Model 5 (Kolom Keterangan)',
            default => 'Model 1 (1 Orang)',
        };
    }

    /**
     * Normalisasi array tanggal mentah menjadi array terurut unik berformat Y-m-d.
     */
    public static function normalizeDateArray($rawDates): array
    {
        if (is_string($rawDates)) {
            $decoded = json_decode($rawDates, true);
            $rawDates = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $rawDates)));
        }

        if (!is_array($rawDates)) {
            return [];
        }

        $clean = [];
        foreach ($rawDates as $d) {
            $d = trim((string) $d);
            if ($d === '') {
                continue;
            }
            try {
                $clean[] = \Carbon\Carbon::parse($d)->format('Y-m-d');
            } catch (\Throwable $e) {
                // abaikan nilai tanggal tidak valid
            }
        }

        $clean = array_values(array_unique($clean));
        sort($clean);

        return $clean;
    }

    /**
     * Ekspansi rentang tanggal mulai..selesai menjadi daftar Y-m-d.
     */
    public static function expandDateRange(?string $start, ?string $end = null): array
    {
        if (empty($start)) {
            return [];
        }

        $s = \Carbon\Carbon::parse($start)->startOfDay();
        $e = \Carbon\Carbon::parse($end ?: $start)->startOfDay();
        if ($e->lt($s)) {
            $e = $s->copy();
        }

        $dates = [];
        foreach (\Carbon\CarbonPeriod::create($s, $e) as $day) {
            $dates[] = $day->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * Format daftar tanggal terpisah atau berurutan ke format resmi bahasa Indonesia.
     */
    public static function formatIndonesianDateList(array $dates, bool $withDayNames = true): string
    {
        $dates = self::normalizeDateArray($dates);
        if (empty($dates)) {
            return '-';
        }

        \Carbon\Carbon::setLocale('id');

        if (count($dates) === 1) {
            $dt = \Carbon\Carbon::parse($dates[0]);
            return $withDayNames ? $dt->translatedFormat('l, d F Y') : $dt->translatedFormat('d F Y');
        }

        // Cek apakah seluruh tanggal berurutan tanpa jeda
        $isContiguous = true;
        for ($i = 1; $i < count($dates); $i++) {
            $prev = \Carbon\Carbon::parse($dates[$i - 1]);
            $curr = \Carbon\Carbon::parse($dates[$i]);
            if ((int) $prev->diffInDays($curr) !== 1) {
                $isContiguous = false;
                break;
            }
        }

        $first = \Carbon\Carbon::parse($dates[0]);
        $last = \Carbon\Carbon::parse($dates[count($dates) - 1]);

        if ($isContiguous) {
            if ($first->format('Y-m') === $last->format('Y-m')) {
                $datePart = $first->format('d') . ' s.d ' . $last->translatedFormat('d F Y');
            } elseif ($first->format('Y') === $last->format('Y')) {
                $datePart = $first->translatedFormat('d F') . ' s.d ' . $last->translatedFormat('d F Y');
            } else {
                $datePart = $first->translatedFormat('d F Y') . ' s.d ' . $last->translatedFormat('d F Y');
            }

            if (!$withDayNames) {
                return $datePart;
            }

            return $first->translatedFormat('l') . ' - ' . $last->translatedFormat('l') . ', ' . $datePart;
        }

        // Tanggal tidak berurutan (custom): kelompokkan per bulan & tahun jika sama
        $sameMonthYear = collect($dates)->every(fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m') === $first->format('Y-m'));

        if ($sameMonthYear) {
            $dayNums = array_map(fn ($d) => \Carbon\Carbon::parse($d)->format('d'), $dates);
            $lastNum = array_pop($dayNums);
            $joinedNums = count($dayNums) > 0 ? implode(', ', $dayNums) . ' dan ' . $lastNum : $lastNum;
            $datePart = $joinedNums . ' ' . $first->translatedFormat('F Y');

            if (!$withDayNames || count($dates) > 4) {
                return $datePart;
            }

            $dayNames = array_map(fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('l'), $dates);
            $lastDay = array_pop($dayNames);
            $joinedDays = count($dayNames) > 0 ? implode(', ', $dayNames) . ' dan ' . $lastDay : $lastDay;

            return $joinedDays . ', ' . $datePart;
        }

        $formatted = array_map(fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('d F Y'), $dates);
        $lastFull = array_pop($formatted);
        return implode(', ', $formatted) . ' dan ' . $lastFull;
    }

    /**
     * Dapatkan seluruh tanggal pelaksanaan efektif (Y-m-d) untuk surat tugas atau pegawai tertentu.
     */
    public function getExecutionDatesForUser(?int $userId = null): array
    {
        if ($userId !== null) {
            $participant = $this->relationLoaded('users')
                ? $this->users->firstWhere('id', $userId)
                : $this->users()->where('users.id', $userId)->first();

            if ($participant && !empty($participant->pivot->execution_dates_list)) {
                $pDates = self::normalizeDateArray($participant->pivot->execution_dates_list);
                if (!empty($pDates)) {
                    return $pDates;
                }
            }
        }

        if ($this->execution_date_mode === 'custom' && !empty($this->execution_dates_list)) {
            $customDates = self::normalizeDateArray($this->execution_dates_list);
            if (!empty($customDates)) {
                return $customDates;
            }
        }

        return self::expandDateRange(
            $this->date_start ? $this->date_start->format('Y-m-d') : null,
            $this->date_end ? $this->date_end->format('Y-m-d') : null
        );
    }

    /**
     * Dapatkan jumlah hari pelaksanaan efektif.
     */
    public function getExecutionDayCountForUser(?int $userId = null): int
    {
        return count($this->getExecutionDatesForUser($userId));
    }

    /**
     * Format tanggal pelaksanaan surat tugas untuk PDF dan UI.
     */
    public function getFormattedExecutionDatesAttribute(): string
    {
        if (!empty($this->custom_date_text)) {
            return $this->custom_date_text;
        }

        $dates = $this->getExecutionDatesForUser(null);
        return self::formatIndonesianDateList($dates, true);
    }

    /**
     * Format tanggal pelaksanaan untuk 1 baris pegawai (mendukung tanggal berbeda per pegawai).
     */
    public function getFormattedParticipantDates($pivot): string
    {
        if ($pivot && !empty($pivot->execution_dates)) {
            return $pivot->execution_dates;
        }

        if ($pivot && !empty($pivot->execution_dates_list)) {
            $pDates = self::normalizeDateArray($pivot->execution_dates_list);
            if (!empty($pDates)) {
                return self::formatIndonesianDateList($pDates, false);
            }
        }

        return $this->formatted_execution_dates;
    }

    /**
     * Periksa apakah peserta dalam surat ini memiliki tanggal pelaksanaan khusus yang berbeda-beda.
     */
    public function hasDifferentParticipantDates(): bool
    {
        foreach ($this->users as $u) {
            if (!empty($u->pivot->execution_dates) || !empty($u->pivot->execution_dates_list)) {
                return true;
            }
        }
        foreach ($this->externalParticipants as $ext) {
            if (!empty($ext->execution_dates) || !empty($ext->execution_dates_list)) {
                return true;
            }
        }
        return false;
    }
}
