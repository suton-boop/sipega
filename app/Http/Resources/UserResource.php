<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'nip' => $this->nip,
            'role' => $this->role,
            'position' => $this->position,
            'gugus_mutu' => $this->gugus_mutu,
            'golongan' => $this->golongan,
            'grade' => $this->grade,
            'unit_kerja' => $this->unit_kerja,
            'status_kepegawaian' => $this->effective_status_kepegawaian ?? $this->status_kepegawaian,
            'phone' => $this->phone,
            'is_active' => (bool) $this->is_active,
            'photo_url' => $this->profile_photo_url,
            'initials' => $this->initials,
            'signature_url' => $this->signature_url,
            'drive_folder_url' => $this->drive_folder_link,
            'performance' => [
                'score' => (float) ($this->performance_score ?? 0),
                'color' => $this->performance_color,
                'predicate' => $this->performance_predicate,
            ],
            'job_class' => $this->whenLoaded('jobClass', fn () => $this->jobClass ? [
                'id' => $this->jobClass->id,
                'class_name' => $this->jobClass->class_name,
            ] : null),
            'abilities' => [
                'is_pimpinan_or_admin' => $this->isPimpinanOrAdmin(),
                'is_operator_kepegawaian' => $this->isOperatorKepegawaian(),
                'is_ketua_gm' => $this->isKetuaGm(),
                'can_approve_mik' => $this->canApproveMik(),
                'can_manage_tukin' => $this->canManageTukin(),
            ],
        ];
    }
}
