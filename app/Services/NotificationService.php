<?php

namespace App\Services;

use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public const EVENT_KEYS = [
        'notif_event_meeting_invite' => [
            'label' => 'Undangan Rapat / Kegiatan Baru',
            'desc' => 'Terkirim otomatis saat rapat baru dipublikasikan atau peserta ditambahkan.',
        ],
        'notif_event_meeting_status_submit' => [
            'label' => 'Usulan Status Peserta Rapat (Panitia → Pimpinan)',
            'desc' => 'Memberi tahu pimpinan saat panitia mengajukan status Izin/Alpa/Hadir manual.',
        ],
        'notif_event_meeting_status_decision' => [
            'label' => 'Keputusan Status Peserta Rapat (Pimpinan → Pegawai)',
            'desc' => 'Memberi tahu pegawai saat usulan status Izin/Alpa/Hadir disetujui atau ditolak.',
        ],
        'notif_event_leave' => [
            'label' => 'Pengajuan & Persetujuan Cuti ASN',
            'desc' => 'Pemberitahuan status pengajuan dan keputusan cuti pegawai.',
        ],
        'notif_event_mik' => [
            'label' => 'Izin Keluar Kantor / Ruangan (MiK)',
            'desc' => 'Pemberitahuan pengajuan dan respon persetujuan izin MiK.',
        ],
        'notif_event_letter' => [
            'label' => 'Penerbitan Surat Tugas (ST)',
            'desc' => 'Informasi penugasan perjalanan dinas kepada pegawai terkait.',
        ],
        'notif_event_announcement' => [
            'label' => 'Pengumuman Resmi Instansi',
            'desc' => 'Siaran informasi penting ke grup Telegram kantor.',
        ],
    ];

    public static function getSettings(): array
    {
        $settings = [
            'notif_telegram_enabled' => Setting::get('notif_telegram_enabled', '0'),
            'notif_telegram_bot_token' => (string) Setting::get('notif_telegram_bot_token', ''),
            'notif_telegram_group_chat_id' => (string) Setting::get('notif_telegram_group_chat_id', ''),
            'notif_target_mode' => Setting::get('notif_target_mode', 'both'),
        ];

        foreach (array_keys(self::EVENT_KEYS) as $key) {
            $settings[$key] = Setting::get($key, '1');
        }

        return $settings;
    }

    public function isTelegramReady(): bool
    {
        return Setting::get('notif_telegram_enabled', '0') === '1'
            && trim((string) Setting::get('notif_telegram_bot_token', '')) !== '';
    }

    public function isEventEnabled(string $eventKey): bool
    {
        return $this->isTelegramReady() && Setting::get($eventKey, '1') === '1';
    }

    public function sendTelegramMessage(string $chatId, string $htmlMessage): array
    {
        $token = trim((string) Setting::get('notif_telegram_bot_token', ''));
        $chatId = trim($chatId);

        if ($token === '') {
            return ['ok' => false, 'error' => 'Bot Token Telegram belum dikonfigurasi.'];
        }
        if ($chatId === '') {
            return ['ok' => false, 'error' => 'Chat ID tujuan kosong.'];
        }

        try {
            $response = Http::timeout(6)
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $htmlMessage,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && $response->json('ok') === true) {
                return ['ok' => true, 'error' => null];
            }

            $desc = (string) ($response->json('description') ?: ('HTTP ' . $response->status()));
            Log::warning('Telegram notification failed', ['chat_id' => $chatId, 'error' => $desc]);
            return ['ok' => false, 'error' => $desc];
        } catch (\Throwable $e) {
            Log::warning('Telegram notification exception', ['chat_id' => $chatId, 'error' => $e->getMessage()]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function sendTestMessage(?string $targetChatId = null): array
    {
        $chatId = trim((string) ($targetChatId ?: Setting::get('notif_telegram_group_chat_id', '')));
        if ($chatId === '') {
            return ['ok' => false, 'error' => 'Isi Chat ID tujuan tes atau simpan Chat ID Grup Kantor terlebih dahulu.'];
        }

        $institution = $this->esc((string) Setting::get('institution_name', 'SIPEGA BPMP Kalimantan Timur'));
        $time = now('Asia/Makassar')->translatedFormat('d F Y H:i') . ' WITA';
        $message = "✅ <b>TES NOTIFIKASI SIPEGA BERHASIL</b>\n"
            . "Instansi: {$institution}\n"
            . "Waktu: {$time}\n\n"
            . "Bot Telegram sudah terhubung dan siap mengirim undangan rapat serta informasi lainnya.";

        return $this->sendTelegramMessage($chatId, $message);
    }

    public function notifyMeetingInvitation(Meeting $meeting, array $specificUserIds = []): void
    {
        if (!$this->isEventEnabled('notif_event_meeting_invite')) {
            return;
        }

        $dateStr = Carbon::parse($meeting->date)->translatedFormat('l, d F Y');
        $startStr = $meeting->start_time ? substr((string) $meeting->start_time, 0, 5) . ' WITA' : '-';
        $targetLabel = strtolower((string) $meeting->target_type) === 'all' ? 'Seluruh Pegawai' : 'Undangan Tertentu';
        $url = route('attendance.index');

        $message = "📅 <b>UNDANGAN RAPAT / KEGIATAN SIPEGA</b>\n\n"
            . "<b>" . $this->esc((string) $meeting->title) . "</b>\n"
            . "Tanggal: {$dateStr}\n"
            . "Pukul: {$startStr}\n"
            . "Lokasi: " . $this->esc((string) ($meeting->location_name ?: '-')) . "\n"
            . "Peserta: {$targetLabel}\n"
            . ($meeting->agenda ? "Agenda: " . $this->esc((string) $meeting->agenda) . "\n" : '')
            . "\nSilakan lakukan presensi QR Code melalui SIPEGA: {$url}";

        $mode = Setting::get('notif_target_mode', 'both');
        $groupChatId = trim((string) Setting::get('notif_telegram_group_chat_id', ''));

        if (in_array($mode, ['group', 'both'], true) && $groupChatId !== '') {
            $this->sendTelegramMessage($groupChatId, $message);
        }

        if (in_array($mode, ['personal', 'both'], true)) {
            $usersQuery = User::whereNotNull('telegram_id')->where('telegram_id', '!=', '');
            if (strtolower((string) $meeting->target_type) !== 'all' || !empty($specificUserIds)) {
                $ids = !empty($specificUserIds)
                    ? $specificUserIds
                    : $meeting->participants()->pluck('user_id')->all();
                if (empty($ids)) {
                    return;
                }
                $usersQuery->whereIn('id', $ids);
            } else {
                $usersQuery->where('is_active', true);
            }

            foreach ($usersQuery->get(['id', 'name', 'telegram_id']) as $recipient) {
                $this->sendTelegramMessage((string) $recipient->telegram_id, $message);
            }
        }
    }

    public function notifyMeetingStatusSubmitted(Meeting $meeting, int $count, User $submitter): void
    {
        if (!$this->isEventEnabled('notif_event_meeting_status_submit') || $count <= 0) {
            return;
        }

        $url = route('attendance.index') . '#riwayat-kegiatan';
        $message = "⏳ <b>USULAN STATUS PESERTA RAPAT</b>\n\n"
            . "Kegiatan: <b>" . $this->esc((string) $meeting->title) . "</b>\n"
            . "Jumlah usulan: <b>{$count} peserta</b>\n"
            . "Diajukan oleh: " . $this->esc((string) $submitter->name) . "\n\n"
            . "Mohon tinjau dan setujui/tolak melalui SIPEGA: {$url}";

        $mode = Setting::get('notif_target_mode', 'both');
        $groupChatId = trim((string) Setting::get('notif_telegram_group_chat_id', ''));

        if (in_array($mode, ['group', 'both'], true) && $groupChatId !== '') {
            $this->sendTelegramMessage($groupChatId, $message);
        }

        if (in_array($mode, ['personal', 'both'], true)) {
            $leaders = User::whereIn('role', ['Pimpinan', 'Kasubag', 'Admin'])
                ->whereNotNull('telegram_id')
                ->where('telegram_id', '!=', '')
                ->get(['id', 'telegram_id']);
            foreach ($leaders as $leader) {
                $this->sendTelegramMessage((string) $leader->telegram_id, $message);
            }
        }
    }

    public function notifyMeetingStatusDecided(MeetingParticipant $participant, User $approver): void
    {
        if (!$this->isEventEnabled('notif_event_meeting_status_decision')) {
            return;
        }

        $participant->loadMissing(['meeting', 'user']);
        $recipient = $participant->user;
        $meeting = $participant->meeting;
        if (!$recipient || !$meeting || empty($recipient->telegram_id)) {
            return;
        }

        $isApproved = $participant->approval_status === 'approved';
        $icon = $isApproved ? '✅' : '⚠️';
        $headline = $isApproved ? 'STATUS KEHADIRAN RAPAT DISETUJUI' : 'USULAN STATUS RAPAT DITOLAK';
        $statusLabel = $isApproved ? $participant->status : ($participant->proposed_status ?: $participant->status);

        $message = "{$icon} <b>{$headline}</b>\n\n"
            . "Kegiatan: <b>" . $this->esc((string) $meeting->title) . "</b>\n"
            . "Status: <b>" . $this->esc((string) $statusLabel) . "</b>\n"
            . "Diputuskan oleh: " . $this->esc((string) $approver->name) . "\n"
            . ($participant->approval_note ? "Catatan: " . $this->esc((string) $participant->approval_note) . "\n" : '');

        $this->sendTelegramMessage((string) $recipient->telegram_id, $message);
    }

    private function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
