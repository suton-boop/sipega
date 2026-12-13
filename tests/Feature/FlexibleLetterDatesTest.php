<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\User;
use App\Services\PerformanceService;
use App\Services\TukinCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlexibleLetterDatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_non_contiguous_execution_dates_and_activity_date_render_and_score_only_exact_days(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $pegawai = User::factory()->create(['role' => 'Pegawai']);

        // Simpan ST dengan tanggal pelaksanaan terpisah: 14, 16, 18 Des 2026 + tanggal kegiatan berbeda
        $response = $this->actingAs($admin)->post(route('letters.store'), [
            'st_model' => 'model_2',
            'category' => 'DLK',
            'number' => 'ST-TEST-001',
            'title' => 'Monitoring Kegiatan Terpisah',
            'execution_date_mode' => 'custom',
            'execution_dates_list' => ['2026-12-14', '2026-12-16', '2026-12-18'],
            'activity_date_text' => 'Rabu, 16 Desember 2026',
            'location' => 'Hotel Tangerang',
            'submit_action' => 'draft',
            'participants' => [
                ['user_id' => $pegawai->id],
            ],
        ]);

        $response->assertRedirect();
        $letter = Letter::where('number', 'ST-TEST-001')->firstOrFail();

        $this->assertSame('custom', $letter->execution_date_mode);
        $this->assertSame(['2026-12-14', '2026-12-16', '2026-12-18'], $letter->execution_dates_list);
        $this->assertSame('2026-12-14', $letter->date_start->format('Y-m-d'));
        $this->assertSame('2026-12-18', $letter->date_end->format('Y-m-d'));
        $this->assertSame('Rabu, 16 Desember 2026', $letter->activity_date_text);
        $this->assertSame(['2026-12-14', '2026-12-16', '2026-12-18'], $letter->getExecutionDatesForUser($pegawai->id));

        // Approve agar masuk perhitungan bentrok, absensi/DL, tukin & performa
        $letter->update(['status' => 'Approved']);

        // Hari jeda (15 Des) TIDAK bentrok
        $conflictGap = $this->actingAs($admin)->getJson(route('letters.check_conflicts', [
            'date_start' => '2026-12-15',
            'date_end' => '2026-12-15',
        ]));
        $conflictGap->assertOk();
        $this->assertEmpty($conflictGap->json('conflicts'));

        // Hari aktif (16 Des) HARUS bentrok
        $conflictActive = $this->actingAs($admin)->getJson(route('letters.check_conflicts', [
            'date_start' => '2026-12-16',
            'date_end' => '2026-12-16',
        ]));
        $conflictActive->assertOk();
        $this->assertNotEmpty($conflictActive->json('conflicts'));

        // Performa: dengan presensi satker tercatat, 14 Des dianggap DL (presensi 40), sedangkan 15 Des bukan DL (presensi 0)
        $perfService = new PerformanceService();
        $resActive = $perfService->calculateForUser($pegawai, '2026-12-14', ['has_unit_logs' => true, 'is_holiday' => false]);
        $resGap = $perfService->calculateForUser($pegawai, '2026-12-15', ['has_unit_logs' => true, 'is_holiday' => false]);
        $this->assertSame(40.0, $resActive['breakdown']['attendance']);
        $this->assertSame(0.0, $resGap['breakdown']['attendance']);

        // Tukin: hanya 3 hari aktif terhitung DL (14, 16, 18), bukan 5 hari berturut-turut
        $tukin = (new TukinCalculatorService())->calculateSingleUserAttendance(
            $pegawai,
            \Carbon\Carbon::parse('2026-12-14'),
            \Carbon\Carbon::parse('2026-12-18'),
            []
        );
        $this->assertSame(3, $tukin['dl_count']);

        // Render PDF & Detail menampilkan tanggal kegiatan & format tanggal terpisah
        $pdfHtml = view('admin.letters.pdf', ['letter' => $letter->fresh('users'), 'qrCodeSvg' => ''])->render();
        $this->assertStringContainsString('Tanggal Kegiatan', $pdfHtml);
        $this->assertStringContainsString('Rabu, 16 Desember 2026', $pdfHtml);
        $this->assertStringContainsString('14, 16 dan 18 Desember 2026', $pdfHtml);
    }

    public function test_per_participant_different_dates_isolate_conflicts_and_render_table_column(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $userA = User::factory()->create(['role' => 'Pegawai']);
        $userB = User::factory()->create(['role' => 'Pegawai']);

        $this->actingAs($admin)->post(route('letters.store'), [
            'st_model' => 'model_2',
            'category' => 'DLK',
            'number' => 'ST-TEST-002',
            'title' => 'Penugasan Tanggal Berbeda per Peserta',
            'execution_date_mode' => 'range',
            'date_start' => '2026-12-14',
            'date_end' => '2026-12-18',
            'location' => 'Jakarta',
            'submit_action' => 'draft',
            'participants' => [
                [
                    'user_id' => $userA->id,
                    'execution_dates_list' => ['2026-12-14', '2026-12-15'],
                ],
                [
                    'user_id' => $userB->id,
                    'execution_dates_list' => ['2026-12-17', '2026-12-18'],
                ],
            ],
        ])->assertRedirect();

        $letter = Letter::where('number', 'ST-TEST-002')->firstOrFail();
        $letter->update(['status' => 'Approved']);

        $this->assertSame(['2026-12-14', '2026-12-15'], $letter->getExecutionDatesForUser($userA->id));
        $this->assertSame(['2026-12-17', '2026-12-18'], $letter->getExecutionDatesForUser($userB->id));
        $this->assertTrue($letter->hasDifferentParticipantDates());

        // Pegawai A bebas pada 17-18 Des; Pegawai B bebas pada 14-15 Des
        $storeSecond = $this->actingAs($admin)->post(route('letters.store'), [
            'st_model' => 'model_2',
            'category' => 'DLK',
            'number' => 'ST-TEST-003',
            'title' => 'Penugasan Silang Tanpa Bentrok',
            'execution_date_mode' => 'range',
            'date_start' => '2026-12-14',
            'date_end' => '2026-12-18',
            'location' => 'Bandung',
            'submit_action' => 'draft',
            'participants' => [
                [
                    'user_id' => $userA->id,
                    'execution_dates_list' => ['2026-12-17', '2026-12-18'],
                ],
                [
                    'user_id' => $userB->id,
                    'execution_dates_list' => ['2026-12-14', '2026-12-15'],
                ],
            ],
        ]);
        $storeSecond->assertSessionHasNoErrors();
        $this->assertDatabaseHas('letters', ['number' => 'ST-TEST-003']);

        $pdfHtml = view('admin.letters.pdf', ['letter' => $letter->fresh('users'), 'qrCodeSvg' => ''])->render();
        $this->assertStringContainsString('Tanggal Pelaksanaan', $pdfHtml);
        $this->assertStringContainsString('14 s.d 15 Desember 2026', $pdfHtml);
        $this->assertStringContainsString('17 s.d 18 Desember 2026', $pdfHtml);
    }

    public function test_participant_date_start_and_end_auto_formats_indonesian_range_text(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $pegawai = User::factory()->create(['role' => 'Pegawai']);

        $this->actingAs($admin)->post(route('letters.store'), [
            'st_model' => 'model_4',
            'category' => 'DLK',
            'number' => 'ST-TEST-RANGE-001',
            'title' => 'Penugasan Rentang Peserta',
            'execution_date_mode' => 'range',
            'date_start' => '2026-12-20',
            'date_end' => '2026-12-23',
            'location' => 'Samarinda',
            'submit_action' => 'draft',
            'participants' => [
                [
                    'user_id' => $pegawai->id,
                    'city_destination' => 'Kota Samarinda',
                    'date_start' => '2026-12-20',
                    'date_end' => '2026-12-23',
                ],
            ],
        ])->assertRedirect();

        $letter = Letter::where('number', 'ST-TEST-RANGE-001')->firstOrFail();
        $pivot = $letter->users()->where('users.id', $pegawai->id)->firstOrFail()->pivot;

        $this->assertSame('20 s.d 23 Desember 2026', $pivot->execution_dates);
        $this->assertSame(['2026-12-20', '2026-12-21', '2026-12-22', '2026-12-23'], $letter->getExecutionDatesForUser($pegawai->id));

        $pdfHtml = view('admin.letters.pdf', ['letter' => $letter->fresh('users'), 'qrCodeSvg' => ''])->render();
        $this->assertStringContainsString('20 s.d 23 Desember 2026', $pdfHtml);
    }
}
