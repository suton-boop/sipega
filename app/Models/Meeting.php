<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['title', 'category', 'target_type', 'mode', 'is_pleno', 'date', 'start_time', 'open_time', 'close_time', 'location_name', 'meeting_link', 'gps_lat', 'gps_lng', 'geofence_radius', 'current_qr_token', 'redeem_code', 'redeem_expires_at', 'agenda', 'minutes_text', 'minutes_file_path', 'created_by', 'is_active'])]
class Meeting extends Model
{
    public const CATEGORY_RAPAT = 'rapat';
    public const CATEGORY_APEL = 'apel';
    public const CATEGORY_UPACARA = 'upacara';

    public const CATEGORIES = [
        self::CATEGORY_RAPAT,
        self::CATEGORY_APEL,
        self::CATEGORY_UPACARA,
    ];

    public const MODE_LURING = 'luring';
    public const MODE_DARING = 'daring';
    public const MODE_HYBRID = 'hybrid';

    public const MODES = [
        self::MODE_LURING,
        self::MODE_DARING,
        self::MODE_HYBRID,
    ];

    protected $hidden = [
        'redeem_code',
    ];

    protected $casts = [
        'redeem_expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function logs()
    {
        return $this->hasMany(MeetingLog::class);
    }

    public function participants()
    {
        return $this->hasMany(MeetingParticipant::class);
    }

    public function supportsRedeemCode(): bool
    {
        return in_array(strtolower((string) $this->mode), [self::MODE_DARING, self::MODE_HYBRID], true);
    }

    public function categoryLabel(): string
    {
        return match (strtolower((string) $this->category)) {
            self::CATEGORY_APEL => 'Apel',
            self::CATEGORY_UPACARA => 'Upacara',
            default => 'Rapat / Kegiatan',
        };
    }

    public function isApelOrUpacara(): bool
    {
        return in_array(strtolower((string) $this->category), [self::CATEGORY_APEL, self::CATEGORY_UPACARA], true);
    }

    public function modeLabel(): string
    {
        return match (strtolower((string) $this->mode)) {
            self::MODE_DARING => 'Daring',
            self::MODE_HYBRID => 'Hybrid',
            default => 'Luring',
        };
    }

    public function formattedRedeemCode(): ?string
    {
        $code = static::normalizeRedeemCode($this->redeem_code);
        if ($code === '') {
            return null;
        }
        if (strlen($code) === 8) {
            return substr($code, 0, 4) . '-' . substr($code, 4, 4);
        }
        return $code;
    }

    public static function normalizeRedeemCode(?string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    public static function generateUniqueRedeemCode(int $length = 8): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIdx = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $maxIdx)];
            }
            if (!static::where('redeem_code', $code)->exists()) {
                return $code;
            }
        }

        return strtoupper(bin2hex(random_bytes(5)));
    }
}
