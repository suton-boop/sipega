<?php

namespace App\Imports;

use App\Models\CalendarEvent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class CalendarImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $skippedCount = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $rawDate = $row['date'] ?? $row['tanggal'] ?? null;
            if ($rawDate === null || trim((string) $rawDate) === '') {
                $this->skippedCount++;
                continue;
            }

            $parsedDate = $this->parseDate($rawDate);
            if (!$parsedDate) {
                $this->skippedCount++;
                continue;
            }

            $rawType = $row['type'] ?? $row['jenis'] ?? $row['status'] ?? 'Holiday';
            $type = $this->normalizeType((string) $rawType);

            $description = trim((string) ($row['description'] ?? $row['keterangan'] ?? $row['nama'] ?? ''));
            if ($description === '') {
                $description = $type === 'Shared Leave' ? 'Cuti Bersama' : ($type === 'Holiday' ? 'Hari Libur Nasional' : 'SIPEGA Import');
            }

            CalendarEvent::updateOrCreate(
                ['date' => $parsedDate],
                [
                    'type' => $type,
                    'description' => $description,
                ]
            );

            $this->importedCount++;
        }
    }

    protected function parseDate($value): ?string
    {
        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            }

            $text = trim((string) $value);
            if ($text === '') {
                return null;
            }

            // Format umum Indonesia: DD/MM/YYYY atau DD-MM-YYYY
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $text, $m)) {
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->format('Y-m-d');
            }

            return Carbon::parse($text)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function normalizeType(string $raw): string
    {
        $clean = strtolower(trim($raw));

        return match (true) {
            $clean === 'shared leave',
            str_contains($clean, 'cuti') => 'Shared Leave',

            $clean === 'working day',
            str_contains($clean, 'kerja') => 'Working Day',

            $clean === 'overtime',
            str_contains($clean, 'lembur') => 'Overtime',

            default => 'Holiday',
        };
    }
}
