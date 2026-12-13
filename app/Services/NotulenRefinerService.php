<?php

namespace App\Services;

class NotulenRefinerService
{
    /**
     * Kata pengisi lisan (filler words) dan frasa basa-basi yang perlu dibuang agar notulen ringkas & baku.
     */
    protected array $fillerPhrases = [
        'apa namanya ya',
        'apa namanya',
        'apa ya',
        'kalau tidak salah',
        'mungkin seperti itu',
        'kira-kira seperti itu',
        'kurang lebih seperti itu',
        'baik bapak ibu sekalian',
        'bapak ibu sekalian',
        'sebenarnya sih',
        'intinya sih',
        'pada dasarnya sih',
        'jadi begini',
        'jadi gini',
        'ya kan ya',
        'gitu lho',
        'gitu ya',
        'gitu kan',
        'ya udah',
        'yaudah',
        'oke baiklah',
        'oke baik',
        'baik oke',
        'mohon maaf sebelumnya',
    ];

    protected array $fillerWords = [
        'eee+',
        'ee+',
        'emm+',
        'em+',
        'ehh+',
        'anu',
        'gitu',
        'kayak',
        'kayaknya',
        'sih',
        'deh',
        'dong',
        'lho',
        'kok',
        'nih',
        'tuh',
        'yah',
        'nah',
        'kan',
    ];

    protected array $slangReplacements = [
        '/\bnggak\b/iu' => 'tidak',
        '/\benggak\b/iu' => 'tidak',
        '/\bgak\b/iu' => 'tidak',
        '/\bndak\b/iu' => 'tidak',
        '/\btdk\b/iu' => 'tidak',
        '/\budah\b/iu' => 'sudah',
        '/\bsdh\b/iu' => 'sudah',
        '/\bblm\b/iu' => 'belum',
        '/\bgimana\b/iu' => 'bagaimana',
        '/\bkenapa\b/iu' => 'mengapa',
        '/\bbikin\b/iu' => 'membuat',
        '/\bbiar\b/iu' => 'agar',
        '/\bsampe\b/iu' => 'sampai',
        '/\bkalo\b/iu' => 'apabila',
        '/\bkalau\b/iu' => 'apabila',
        '/\bdgn\b/iu' => 'dengan',
        '/\byg\b/iu' => 'yang',
        '/\butk\b/iu' => 'untuk',
        '/\bkrn\b/iu' => 'karena',
        '/\bdlm\b/iu' => 'dalam',
        '/\btsb\b/iu' => 'tersebut',
        '/\baja\b/iu' => 'saja',
        '/\bcuma\b/iu' => 'hanya',
        '/\bbanget\b/iu' => 'sangat',
        '/\bsama\b/iu' => 'dengan',
        '/\bpake\b/iu' => 'menggunakan',
        '/\bpakai\b/iu' => 'menggunakan',
        '/\bentar\b/iu' => 'nanti',
        '/\bntar\b/iu' => 'nanti',
        '/\bsekarang ini\b/iu' => 'saat ini',
    ];

    /**
     * Bersihkan transkrip/teks mentah, hilangkan kata yang tidak perlu, dan susun ke struktur notulen baku.
     */
    public function refine(string $rawText, ?string $title = null, array $participants = []): array
    {
        $removedCount = 0;
        $cleaned = $this->cleanText($rawText, $removedCount);
        $sentences = $this->splitSentences($cleaned);

        $agendaLines = [];
        $discussionLines = [];
        $decisionLines = [];
        $followUps = [];

        foreach ($sentences as $sentence) {
            $polished = $this->polishSentence($sentence);
            if ($polished === '' || mb_strlen($polished) < 4) {
                continue;
            }

            $lower = mb_strtolower($polished);

            if ($this->matchesAny($lower, ['tindak lanjut', 'menindaklanjuti', 'ditugaskan', 'bertugas', 'segera ', 'paling lambat', 'batas waktu', 'deadline', 'menyiapkan', 'mengirimkan', 'menyusun', 'berkoordinasi', 'melaporkan', 'pic '])) {
                $followUps[] = $this->extractFollowUp($polished, $participants);
            }

            if ($this->matchesAny($lower, ['disepakati', 'diputuskan', 'kesimpulan', 'disimpulkan', 'ditetapkan', 'hasil rapat', 'keputusan', 'sepakat', 'disetujui', 'mulai berlaku', 'wajib ', 'harus '])) {
                $decisionLines[] = $polished;
            }

            if ($this->matchesAny($lower, ['agenda', 'topik pembahasan', 'pokok bahasan', 'susunan acara', 'pembahasan pertama', 'pembahasan kedua', 'membahas mengenai', 'membahas tentang'])) {
                $agendaLines[] = $polished;
            }

            $discussionLines[] = $polished;
        }

        if (empty($discussionLines) && $cleaned !== '') {
            $discussionLines[] = $this->polishSentence($cleaned);
        }

        $formattedDiscussion = $this->formatNumberedList($discussionLines);
        $formattedAgenda = !empty($agendaLines)
            ? $this->formatNumberedList(array_values(array_unique($agendaLines)))
            : $this->deriveAgendaOutline($discussionLines, $title);
        $formattedDecisions = !empty($decisionLines)
            ? $this->formatNumberedList(array_values(array_unique($decisionLines)))
            : '';

        return [
            'cleaned_raw' => implode(' ', $discussionLines),
            'agenda' => $formattedAgenda,
            'discussion' => $formattedDiscussion,
            'decisions' => $formattedDecisions,
            'follow_ups' => $this->dedupeFollowUps($followUps),
            'removed_fillers_count' => $removedCount,
            'engine' => 'smart-id-cleaner',
        ];
    }

    /**
     * Hapus frasa pengisi, kata berulang, serta normalkan ragam lisan menjadi ragam tulis baku.
     */
    public function cleanText(string $text, int &$removedCount = 0): string
    {
        $text = preg_replace('/\r\n|\r/', "\n", trim($text));
        $text = preg_replace('/[ \t]+/', ' ', $text);

        // Hapus frasa basa-basi / pengisi lisan
        foreach ($this->fillerPhrases as $phrase) {
            $pattern = '/\b' . preg_quote($phrase, '/') . '\b[,.]?/iu';
            $text = preg_replace_callback($pattern, function () use (&$removedCount) {
                $removedCount++;
                return ' ';
            }, $text);
        }

        // Hapus kata pengisi satuan
        foreach ($this->fillerWords as $wordRegex) {
            $pattern = '/\b' . $wordRegex . '\b[,.]?/iu';
            $text = preg_replace_callback($pattern, function () use (&$removedCount) {
                $removedCount++;
                return ' ';
            }, $text);
        }

        // Hapus pengulangan kata akibat gugup / transkrip suara ("kita kita", "yang yang")
        $text = preg_replace_callback('/\b([a-zA-ZÀ-ÿ]+)(?:\s+\1\b)+/iu', function ($m) use (&$removedCount) {
            $removedCount++;
            return $m[1];
        }, $text);

        // Normalkan kata informal ke ragam tulis formal
        foreach ($this->slangReplacements as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }

        // Rapikan spasi di sekitar tanda baca
        $text = preg_replace('/\s+([,.;:!?])/', '$1', $text);
        $text = preg_replace('/([,.;:!?]){2,}/', '$1', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = preg_replace('/[ \t]{2,}/', ' ', $text);

        return trim($text);
    }

    protected function splitSentences(string $text): array
    {
        if ($text === '') {
            return [];
        }

        // Untuk hasil dikte suara tanpa titik, sisipkan pemisah sebelum kata transisi kalimat
        $roughChunks = preg_split('/(?<=[.!?])\s+|\n+/', $text) ?: [];
        $expandedChunks = [];

        foreach ($roughChunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            if (mb_strlen($chunk) > 85 && !preg_match('/[.!?]/', $chunk)) {
                $splitLong = preg_split(
                    '/\s+(?=(?:kemudian|selanjutnya|selain itu|berikutnya|di samping itu|adapun|sementara itu|habis itu|terus|disepakati|diputuskan|kesimpulannya|ditetapkan|tindak lanjutnya)\b)/iu',
                    $chunk
                ) ?: [$chunk];
                foreach ($splitLong as $sub) {
                    $expandedChunks[] = $sub;
                }
            } else {
                $expandedChunks[] = $chunk;
            }
        }

        $result = [];
        foreach ($expandedChunks as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }
            // Hapus nomor/bullet lama di awal baris agar penomoran seragam
            $chunk = preg_replace('/^(?:\d+[.)]|[-•*])\s*/', '', $chunk);
            $chunk = trim($chunk);
            if ($chunk !== '') {
                $result[] = $chunk;
            }
        }

        return $result;
    }

    protected function polishSentence(string $sentence): string
    {
        // Hapus kata penghubung pembuka kalimat lisan yang tidak perlu di awal poin
        $sentence = preg_replace('/^(?:jadi|terus|lalu|kemudian|oke|baik|selanjutnya|pertama-tama)\s*,?\s+/iu', '', trim($sentence));
        $sentence = preg_replace('/^[,\s.;:]+/', '', $sentence);
        $sentence = trim($sentence);

        if ($sentence === '') {
            return '';
        }

        $firstChar = mb_strtoupper(mb_substr($sentence, 0, 1));
        $sentence = $firstChar . mb_substr($sentence, 1);

        if (!preg_match('/[.!?]$/', $sentence)) {
            $sentence .= '.';
        }

        return $sentence;
    }

    protected function formatNumberedList(array $lines): string
    {
        $out = [];
        foreach (array_values($lines) as $i => $line) {
            $out[] = ($i + 1) . '. ' . $line;
        }
        return implode("\n", $out);
    }

    protected function deriveAgendaOutline(array $discussionLines, ?string $title): string
    {
        $items = [];
        if ($title) {
            $items[] = '1. Pembukaan dan Pembahasan ' . trim($title) . '.';
        }
        if (count($discussionLines) > 1) {
            $items[] = (count($items) + 1) . '. Diskusi Teknis dan Penyepakatan Tindak Lanjut.';
        }
        return implode("\n", $items);
    }

    protected function extractFollowUp(string $sentence, array $participants): array
    {
        $pic = '';
        foreach ($participants as $p) {
            $name = trim((string) ($p['name'] ?? ''));
            if ($name !== '' && mb_stripos($sentence, $name) !== false) {
                $pic = $name;
                break;
            }
        }

        if ($pic === '' && preg_match('/(?:oleh|pic|penanggung jawab)\s+([A-Z][a-zA-Z.\s]{2,35})/u', $sentence, $m)) {
            $pic = trim($m[1], " .,");
        }

        $deadline = '';
        if (preg_match('/(?:paling lambat|sebelum|tenggat|deadline|tanggal)\s+([0-9]{1,2}\s+[a-zA-Z]+(?:\s+[0-9]{4})?|[a-zA-Z]+\s+ini|besok|minggu depan)/iu', $sentence, $dm)) {
            $deadline = trim($dm[1], " .,");
        }

        return [
            'task' => rtrim($sentence, '.'),
            'pic' => $pic,
            'deadline' => $deadline,
            'status' => 'Belum',
        ];
    }

    protected function dedupeFollowUps(array $items): array
    {
        $seen = [];
        $out = [];
        foreach ($items as $item) {
            $key = mb_strtolower($item['task']);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $item;
            }
        }
        return $out;
    }

    protected function matchesAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }
        return false;
    }
}
