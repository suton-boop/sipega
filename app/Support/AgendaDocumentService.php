<?php

namespace App\Support;

use App\Models\DailyAgendaAttachment;
use App\Models\DailyAgendaItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;

class AgendaDocumentService
{
    public const MAX_FILE_BYTES = 5242880; // 5 MB
    public const MAX_FILE_KB = 5120;
    public const MAX_FILES_PER_ITEM = 3;

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    private const ALLOWED_MIMES = [
        'pdf' => ['application/pdf', 'application/x-pdf'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/cdfv2'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    public function assertValidUploadedDocument(UploadedFile $file): array
    {
        if (!$file->isValid()) {
            throw new \RuntimeException('Berkas lampiran rusak atau gagal diunggah.');
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new \RuntimeException("Format berkas '.{$ext}' tidak diizinkan. Gunakan PDF, DOC/DOCX, atau XLS/XLSX.");
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_FILE_BYTES) {
            throw new \RuntimeException('Ukuran berkas "' . $file->getClientOriginalName() . '" melebihi batas maksimal 5 MB.');
        }

        $realPath = $file->getRealPath();
        $detectedMime = $this->detectMimeType($realPath, $file);
        if (!in_array($detectedMime, self::ALLOWED_MIMES[$ext] ?? [], true)) {
            throw new \RuntimeException("Tipe konten berkas ({$detectedMime}) tidak sesuai dengan ekstensi .{$ext}.");
        }

        $this->verifySignatureAndSafety($realPath, $ext);

        return ['ext' => $ext, 'size' => $size, 'mime' => $detectedMime, 'real_path' => $realPath];
    }

    /**
     * Validasi keamanan berkas dokumen (ekstensi, MIME asli, magic bytes, anti-makro)
     * lalu simpan di disk privat 'local' (storage/app/private/agenda_attachments/...).
     *
     * @throws \RuntimeException jika berkas tidak lolos validasi keamanan atau kuota
     */
    public function storeForItem(
        DailyAgendaItem $item,
        User $user,
        UploadedFile $file,
        bool $mergeIntoPdf = false
    ): DailyAgendaAttachment {
        $currentCount = $item->attachments()->count();
        if ($currentCount >= self::MAX_FILES_PER_ITEM) {
            throw new \RuntimeException('Maksimal ' . self::MAX_FILES_PER_ITEM . ' dokumen lampiran per item kegiatan.');
        }

        $meta = $this->assertValidUploadedDocument($file);
        $ext = $meta['ext'];
        $size = $meta['size'];
        $detectedMime = $meta['mime'];
        $realPath = $meta['real_path'];

        $subDir = 'agenda_attachments/' . date('Y/m') . '/' . $user->id;
        $storedName = Str::uuid()->toString() . '.' . $ext;
        $storedPath = $subDir . '/' . $storedName;

        $stream = fopen($realPath, 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Gagal membaca stream berkas yang diunggah.');
        }
        try {
            Storage::disk('local')->put($storedPath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $originalName = $this->sanitizeDisplayName((string) $file->getClientOriginalName(), $ext);
        $shouldMerge = ($ext === 'pdf') && $mergeIntoPdf;

        return DailyAgendaAttachment::create([
            'daily_agenda_item_id' => $item->id,
            'user_id' => $user->id,
            'attachment_type' => 'file',
            'original_name' => $originalName,
            'stored_path' => $storedPath,
            'external_url' => null,
            'extension' => $ext,
            'mime_type' => $detectedMime,
            'size_bytes' => $size,
            'merge_into_pdf' => $shouldMerge,
            'merge_status' => 'separate',
            'merge_note' => $ext === 'pdf'
                ? ($shouldMerge ? 'Menunggu penggabungan ke PDF utama' : 'Disimpan terpisah (siap unduh)')
                : 'Dokumen Office disimpan terpisah (siap unduh)',
        ]);
    }

    /**
     * Validasi URL lampiran eksternal (hanya http:// atau https://).
     *
     * @return array{url: string, label: string}
     * @throws \RuntimeException
     */
    public function assertValidLink(string $url, ?string $label = null): array
    {
        $trimmedUrl = trim($url);
        if ($trimmedUrl === '') {
            throw new \RuntimeException('URL tautan lampiran tidak boleh kosong.');
        }

        if (strlen($trimmedUrl) > 2048) {
            throw new \RuntimeException('URL tautan lampiran terlalu panjang (maksimal 2048 karakter).');
        }

        if (!filter_var($trimmedUrl, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException("Format tautan '{$trimmedUrl}' tidak valid. Awali dengan https:// atau http://.");
        }

        $scheme = strtolower((string) parse_url($trimmedUrl, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new \RuntimeException('Hanya tautan dengan protokol http:// atau https:// yang diizinkan.');
        }

        $cleanLabel = trim((string) preg_replace('/[\r\n\0]+/', ' ', (string) $label));
        if ($cleanLabel === '') {
            $host = (string) parse_url($trimmedUrl, PHP_URL_HOST);
            $path = trim((string) parse_url($trimmedUrl, PHP_URL_PATH), '/');
            $cleanLabel = $host !== ''
                ? ($path !== '' ? $host . '/' . Str::limit($path, 45, '...') : $host)
                : 'Tautan Pendukung';
        }

        if (mb_strlen($cleanLabel) > 200) {
            $cleanLabel = mb_substr($cleanLabel, 0, 200);
        }

        return ['url' => $trimmedUrl, 'label' => $cleanLabel];
    }

    /**
     * Simpan lampiran berupa tautan eksternal pada item kegiatan.
     *
     * @throws \RuntimeException
     */
    public function storeLinkForItem(
        DailyAgendaItem $item,
        User $user,
        string $url,
        ?string $label = null
    ): DailyAgendaAttachment {
        $currentCount = $item->attachments()->count();
        if ($currentCount >= self::MAX_FILES_PER_ITEM) {
            throw new \RuntimeException('Maksimal ' . self::MAX_FILES_PER_ITEM . ' lampiran (berkas/link) per item kegiatan.');
        }

        $valid = $this->assertValidLink($url, $label);

        return DailyAgendaAttachment::create([
            'daily_agenda_item_id' => $item->id,
            'user_id' => $user->id,
            'attachment_type' => 'link',
            'original_name' => $valid['label'],
            'stored_path' => null,
            'external_url' => $valid['url'],
            'extension' => 'link',
            'mime_type' => 'text/uri-list',
            'size_bytes' => 0,
            'merge_into_pdf' => false,
            'merge_status' => 'separate',
            'merge_note' => 'Tautan eksternal (klik untuk membuka)',
        ]);
    }

    /**
     * Gabungkan lampiran PDF yang dicentang ke bagian akhir PDF utama (Bukti e-Kinerja).
     * Bila PDF bertanda tangan elektronik (TTE), terenkripsi, atau terkompresi tinggi,
     * otomatis fallback aman agar tetap utuh sebagai file unduhan terpisah.
     */
    public function applyOptionalPdfMerge(DailyAgendaItem $item, string $basePdfAbsolutePath): void
    {
        if (!file_exists($basePdfAbsolutePath)) {
            return;
        }

        $item->loadMissing('attachments');

        // Reset status lampiran non-PDF, tautan, atau yang tidak dicentang
        foreach ($item->attachments as $att) {
            if ($att->isLink()) {
                if ($att->merge_into_pdf || $att->merge_status !== 'separate' || $att->merge_note !== 'Tautan eksternal (klik untuk membuka)') {
                    $att->update([
                        'merge_into_pdf' => false,
                        'merge_status' => 'separate',
                        'merge_note' => 'Tautan eksternal (klik untuk membuka)',
                    ]);
                }
            } elseif ($att->extension !== 'pdf') {
                if ($att->merge_into_pdf || $att->merge_status !== 'separate') {
                    $att->update([
                        'merge_into_pdf' => false,
                        'merge_status' => 'separate',
                        'merge_note' => 'Dokumen Office disimpan terpisah (siap unduh)',
                    ]);
                }
            } elseif (!$att->merge_into_pdf && $att->merge_status !== 'separate') {
                $att->update([
                    'merge_status' => 'separate',
                    'merge_note' => 'Disimpan terpisah (siap unduh)',
                ]);
            }
        }

        $toMerge = $item->attachments->filter(
            fn (DailyAgendaAttachment $a) => !$a->isLink() && $a->extension === 'pdf' && $a->merge_into_pdf
        );

        if ($toMerge->isEmpty()) {
            return;
        }

        $fpdi = new Fpdi();
        $fpdi->SetAutoPageBreak(false);

        try {
            $basePageCount = $fpdi->setSourceFile($basePdfAbsolutePath);
            for ($pageNo = 1; $pageNo <= $basePageCount; $pageNo++) {
                $tplId = $fpdi->importPage($pageNo);
                $size = $fpdi->getTemplateSize($tplId);
                $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $fpdi->useTemplate($tplId);
            }
        } catch (\Throwable $e) {
            foreach ($toMerge as $att) {
                $att->update([
                    'merge_status' => 'fallback_separate',
                    'merge_note' => 'PDF dasar tidak dapat disatukan — lampiran tetap tersedia terpisah.',
                ]);
            }
            return;
        }

        $mergedAny = false;
        foreach ($toMerge as $att) {
            if (!Storage::disk('local')->exists($att->stored_path)) {
                $att->update([
                    'merge_status' => 'fallback_separate',
                    'merge_note' => 'Berkas fisik tidak ditemukan di penyimpanan privat.',
                ]);
                continue;
            }

            $attPath = Storage::disk('local')->path($att->stored_path);

            if ($this->hasDigitalSignature($attPath)) {
                $att->update([
                    'merge_status' => 'fallback_separate',
                    'merge_note' => 'Disimpan terpisah otomatis untuk menjaga keaslian Tanda Tangan Elektronik (TTE).',
                ]);
                continue;
            }

            try {
                $pageCount = $fpdi->setSourceFile($attPath);
                for ($p = 1; $p <= $pageCount; $p++) {
                    $tplId = $fpdi->importPage($p);
                    $size = $fpdi->getTemplateSize($tplId);
                    $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tplId);
                }
                $mergedAny = true;
                $att->update([
                    'merge_status' => 'merged',
                    'merge_note' => "Digabung ({$pageCount} halaman) ke PDF utama.",
                ]);
            } catch (\Throwable $e) {
                $att->update([
                    'merge_status' => 'fallback_separate',
                    'merge_note' => 'PDF terkompresi/terproteksi — tetap tersedia utuh sebagai file unduhan terpisah.',
                ]);
            }
        }

        if ($mergedAny) {
            $tmpOut = $basePdfAbsolutePath . '.merge_' . uniqid('', true) . '.tmp';
            $fpdi->Output('F', $tmpOut);
            if (file_exists($tmpOut) && filesize($tmpOut) > 0) {
                if (!@rename($tmpOut, $basePdfAbsolutePath)) {
                    @copy($tmpOut, $basePdfAbsolutePath);
                    @unlink($tmpOut);
                }
            } elseif (file_exists($tmpOut)) {
                @unlink($tmpOut);
            }
        }
    }

    public function deleteAttachment(DailyAgendaAttachment $attachment): void
    {
        if (!$attachment->isLink() && $attachment->stored_path && Storage::disk('local')->exists($attachment->stored_path)) {
            Storage::disk('local')->delete($attachment->stored_path);
        }
        $attachment->delete();
    }

    public function deleteAllForItem(DailyAgendaItem $item): void
    {
        $item->loadMissing('attachments');
        foreach ($item->attachments as $att) {
            $this->deleteAttachment($att);
        }
    }

    public static function sanitizeDownloadFilename(string $name, string $fallbackExt = 'bin'): string
    {
        $base = preg_replace('/[^\pL\pN\.\-\_\s\(\)]+/u', '_', basename($name));
        $base = trim((string) preg_replace('/\s+/', ' ', (string) $base));
        if ($base === '' || $base === '.' || $base === '..') {
            return 'lampiran.' . $fallbackExt;
        }
        return $base;
    }

    private function detectMimeType(string $realPath, UploadedFile $file): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower($mime);
                }
            }
        }
        return strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));
    }

    private function verifySignatureAndSafety(string $realPath, string $ext): void
    {
        $fh = fopen($realPath, 'rb');
        if ($fh === false) {
            throw new \RuntimeException('Tidak dapat membaca konten berkas.');
        }
        $head = (string) fread($fh, 16);
        fclose($fh);

        if ($ext === 'pdf') {
            if (!str_starts_with(ltrim($head), '%PDF-')) {
                throw new \RuntimeException('Berkas bukan dokumen PDF yang valid.');
            }
            return;
        }

        if (in_array($ext, ['doc', 'xls'], true)) {
            if (!str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
                throw new \RuntimeException("Format isi berkas tidak sesuai dengan dokumen .{$ext} yang valid.");
            }
            return;
        }

        if (in_array($ext, ['docx', 'xlsx'], true)) {
            if (!str_starts_with($head, "PK\x03\x04")) {
                throw new \RuntimeException("Format arsip Office .{$ext} tidak valid.");
            }
            if (class_exists(\ZipArchive::class)) {
                $zip = new \ZipArchive();
                if ($zip->open($realPath) !== true) {
                    throw new \RuntimeException("Dokumen .{$ext} korup atau tidak dapat dibuka.");
                }
                try {
                    $hasContentTypes = $zip->locateName('[Content_Types].xml') !== false;
                    $requiredPart = $ext === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
                    if (!$hasContentTypes || $zip->locateName($requiredPart) === false) {
                        throw new \RuntimeException("Struktur internal dokumen .{$ext} tidak valid.");
                    }
                    // Tolak dokumen yang menyisipkan macro VBA tersembunyi
                    if ($zip->locateName('word/vbaProject.bin') !== false || $zip->locateName('xl/vbaProject.bin') !== false) {
                        throw new \RuntimeException('Dokumen yang mengandung Macro VBA ditolak demi keamanan server.');
                    }
                } finally {
                    $zip->close();
                }
            }
        }
    }

    private function hasDigitalSignature(string $pdfPath): bool
    {
        $fh = @fopen($pdfPath, 'rb');
        if ($fh === false) {
            return false;
        }
        $size = filesize($pdfPath);
        // Baca maksimal 512 KB dari awal & akhir untuk mendeteksi kamus tanda tangan digital (/Sig + /ByteRange)
        $chunkSize = 262144;
        $sample = (string) fread($fh, $chunkSize);
        if ($size > $chunkSize) {
            fseek($fh, max(0, $size - $chunkSize));
            $sample .= (string) fread($fh, $chunkSize);
        }
        fclose($fh);

        return str_contains($sample, '/ByteRange') && (str_contains($sample, '/Type/Sig') || str_contains($sample, '/Type /Sig') || str_contains($sample, '/SubFilter/adbe') || str_contains($sample, '/ETSI.CAdES'));
    }

    private function sanitizeDisplayName(string $name, string $ext): string
    {
        $clean = str_replace(["\0", "\r", "\n", '/', '\\'], '_', $name);
        $clean = trim((string) preg_replace('/\s+/', ' ', $clean));
        if ($clean === '' || strlen($clean) > 200) {
            $clean = 'lampiran_' . date('Ymd_His') . '.' . $ext;
        }
        return $clean;
    }
}
