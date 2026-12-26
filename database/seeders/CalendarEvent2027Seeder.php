<?php

namespace Database\Seeders;

use App\Models\CalendarEvent;
use Illuminate\Database\Seeder;

class CalendarEvent2027Seeder extends Seeder
{
    /**
     * Data Hari Libur Nasional & Cuti Bersama Tahun 2027
     * Berdasarkan SKB 3 Menteri (Menag No. 1205/2026, Menaker No. 3/2026, MenPANRB No. 2/2026)
     * Total: 18 Hari Libur Nasional + 8 Hari Cuti Bersama = 26 Hari
     */
    public function run(): void
    {
        $events = [
            // === HARI LIBUR NASIONAL 2027 (18 HARI) ===
            ['2027-01-01', 'Holiday', 'Tahun Baru 2027 Masehi'],
            ['2027-01-05', 'Holiday', 'Isra Mikraj Nabi Muhammad SAW (1448 H)'],
            ['2027-02-06', 'Holiday', 'Tahun Baru Imlek 2578 Kongzili'],
            ['2027-03-08', 'Holiday', 'Hari Suci Nyepi (Tahun Baru Saka 1949)'],
            ['2027-03-10', 'Holiday', 'Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-11', 'Holiday', 'Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-26', 'Holiday', 'Wafat Yesus Kristus'],
            ['2027-03-28', 'Holiday', 'Kebangkitan Yesus Kristus (Paskah)'],
            ['2027-05-01', 'Holiday', 'Hari Buruh Internasional'],
            ['2027-05-06', 'Holiday', 'Kenaikan Yesus Kristus'],
            ['2027-05-17', 'Holiday', 'Hari Raya Iduladha 1448 Hijriah'],
            ['2027-05-20', 'Holiday', 'Hari Raya Waisak 2571 BE'],
            ['2027-06-01', 'Holiday', 'Hari Lahir Pancasila'],
            ['2027-06-06', 'Holiday', '1 Muharam Tahun Baru Islam 1449 Hijriah'],
            ['2027-08-15', 'Holiday', 'Maulid Nabi Muhammad SAW'],
            ['2027-08-17', 'Holiday', 'Proklamasi Kemerdekaan Republik Indonesia'],
            ['2027-12-25', 'Holiday', 'Kelahiran Yesus Kristus (Natal)'],
            ['2027-12-26', 'Holiday', 'Isra Mikraj Nabi Muhammad SAW (1449 H)'],

            // === CUTI BERSAMA 2027 (8 HARI) ===
            ['2027-02-05', 'Shared Leave', 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili'],
            ['2027-03-09', 'Shared Leave', 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-12', 'Shared Leave', 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-15', 'Shared Leave', 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah'],
            ['2027-03-25', 'Shared Leave', 'Cuti Bersama Wafat Yesus Kristus'],
            ['2027-05-18', 'Shared Leave', 'Cuti Bersama Hari Raya Iduladha 1448 Hijriah'],
            ['2027-05-19', 'Shared Leave', 'Cuti Bersama Hari Raya Waisak 2571 BE'],
            ['2027-12-24', 'Shared Leave', 'Cuti Bersama Kelahiran Yesus Kristus (Natal)'],
        ];

        foreach ($events as [$date, $type, $description]) {
            CalendarEvent::updateOrCreate(
                ['date' => $date],
                [
                    'type' => $type,
                    'description' => $description,
                ]
            );
        }
    }
}
