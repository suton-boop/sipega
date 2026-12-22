<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'request_number',
        'request_date',
        'employee_name',
        'employee_nip',
        'employee_position',
        'employee_status',
        'work_duration',
        'work_unit',
        'leave_type',
        'reason',
        'duration_amount',
        'duration_unit',
        'start_date',
        'end_date',
        'quota_n2',
        'year_n2',
        'quota_n1',
        'year_n1',
        'quota_n',
        'year_n',
        'note_cuti_besar',
        'note_cuti_sakit',
        'note_cuti_melahirkan',
        'note_cuti_alasan_penting',
        'note_cltn',
        'leave_address',
        'phone_number',
        'signature_applicant',
        'attachment_path',
        'attachment_name',
        'attachment_type',
        'supervisor_id',
        'supervisor_name',
        'supervisor_nip',
        'supervisor_position',
        'supervisor_decision',
        'supervisor_notes',
        'supervisor_action_at',
        'verifier_id',
        'verifier_name',
        'verifier_notes',
        'verified_at',
        'approver_id',
        'approver_name',
        'approver_nip',
        'approver_position',
        'approver_decision',
        'approver_notes',
        'approver_action_at',
        'status',
        'ai_validation_status',
        'ai_validation_summary',
        'ai_validation_details',
    ];

    protected $casts = [
        'request_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'supervisor_action_at' => 'datetime',
        'verified_at' => 'datetime',
        'approver_action_at' => 'datetime',
        'ai_validation_details' => 'array',
    ];

    public const LEAVE_TYPES = [
        'cuti_tahunan' => 'Cuti Tahunan',
        'cuti_besar' => 'Cuti Besar',
        'cuti_sakit' => 'Cuti Sakit',
        'cuti_melahirkan' => 'Cuti Melahirkan',
        'cuti_alasan_penting' => 'Cuti Karena Alasan Penting',
        'cuti_cltn' => 'Cuti di Luar Tanggungan Negara',
    ];

    /**
     * Jabatan yang Atasan Langsung-nya (Poin VII) langsung dijabat oleh Kepala:
     * Kasubag, Widyaprada Ahli Muda, dan Widyaprada Ahli Madya.
     */
    public static function usesKepalaAsDirectSupervisor(?string $position): bool
    {
        if (blank($position)) {
            return false;
        }

        $normalized = preg_replace('/\s+/', ' ', mb_strtolower(trim($position)));

        return str_contains($normalized, 'kasubag')
            || str_contains($normalized, 'kasubbag')
            || str_contains($normalized, 'kepala subbagian')
            || str_contains($normalized, 'kepala sub bagian')
            || str_contains($normalized, 'widyaprada ahli muda')
            || str_contains($normalized, 'widyaprada ahli madya');
    }

    /**
     * Ambil user Kepala BPMP / Pimpinan sebagai default penanda tangan.
     */
    public static function resolveKepalaUser(): ?User
    {
        return User::where(function ($q) {
                $q->where('position', 'like', '%Kepala BPMP%')
                    ->orWhere(function ($sub) {
                        $sub->where('position', 'like', '%Kepala%')
                            ->where('position', 'not like', '%Subbag%')
                            ->where('position', 'not like', '%Sub Bagian%');
                    })
                    ->orWhere('role', 'Pimpinan');
            })
            ->orderByRaw("CASE WHEN position LIKE '%Kepala BPMP%' THEN 0 WHEN role = 'Pimpinan' THEN 1 ELSE 2 END")
            ->first();
    }

    public function getRequiresKepalaSupervisorAttribute(): bool
    {
        return self::usesKepalaAsDirectSupervisor($this->employee_position);
    }

    /**
     * Nama penanda tangan efektif untuk Poin VIII (Pejabat Berwenang / Kepala).
     */
    public function getEffectiveApproverNameAttribute(): string
    {
        return $this->approver_name
            ?? ($this->approver->name ?? (self::resolveKepalaUser()?->name ?? 'Dr. Jarwoko, M.Pd'));
    }

    /**
     * NIP penanda tangan efektif untuk Poin VIII (Pejabat Berwenang / Kepala).
     */
    public function getEffectiveApproverNipAttribute(): string
    {
        return $this->approver_nip
            ?? ($this->approver->nip ?? (self::resolveKepalaUser()?->nip ?? '197003191997031001'));
    }

    /**
     * Nama penanda tangan efektif untuk Poin VII (Pertimbangan Atasan Langsung).
     */
    public function getEffectiveSupervisorNameAttribute(): string
    {
        if ($this->requires_kepala_supervisor) {
            return $this->effective_approver_name;
        }

        return $this->supervisor_name
            ?? ($this->supervisor->name ?? 'Soerjo Adi Poernomo,SS.M.Pd');
    }

    /**
     * NIP penanda tangan efektif untuk Poin VII (Pertimbangan Atasan Langsung).
     */
    public function getEffectiveSupervisorNipAttribute(): string
    {
        if ($this->requires_kepala_supervisor) {
            return $this->effective_approver_nip;
        }

        return $this->supervisor_nip
            ?? ($this->supervisor->nip ?? '197512192003121001');
    }

    public function getLeaveTypeLabelAttribute(): string
    {
        return self::LEAVE_TYPES[$this->leave_type] ?? ucwords(str_replace('_', ' ', $this->leave_type));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verifier_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /**
     * Scope untuk permohonan yang perlu ditinjau oleh atasan atau admin
     */
    public function scopePendingSupervisor($query, $userId)
    {
        return $query->where('supervisor_id', $userId)
            ->where('supervisor_decision', 'pending');
    }

    public function scopePendingApprover($query, $userId = null)
    {
        $q = $query->where('supervisor_decision', 'DISETUJUI')
            ->where('approver_decision', 'pending');
        if ($userId) {
            $q->where(function($sub) use ($userId) {
                $sub->where('approver_id', $userId)->orWhereNull('approver_id');
            });
        }
        return $q;
    }
}
