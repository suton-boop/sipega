<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\DailyAgenda;
use App\Models\Letter;
use App\Models\TravelReport;
use App\Models\User;
use App\Services\PerformanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_color_thresholds_match_sipega_standard(): void
    {
        $this->assertSame('Biru', PerformanceService::determineColor(95));
        $this->assertSame('Biru', PerformanceService::determineColor(90.5));
        $this->assertSame('Hijau', PerformanceService::determineColor(90));
        $this->assertSame('Hijau', PerformanceService::determineColor(76));
        $this->assertSame('Kuning', PerformanceService::determineColor(75.5));
        $this->assertSame('Kuning', PerformanceService::determineColor(61));
        $this->assertSame('Merah', PerformanceService::determineColor(60));
        $this->assertSame('Merah', PerformanceService::determineColor(0));
    }

    public function test_past_workday_ontime_checkin_and_agenda_scores_100_biru(): void
    {
        $user = User::factory()->create(['role' => 'Pegawai']);
        $workday = '2026-12-10'; // Kamis

        AttendanceLog::create([
            'user_id' => $user->id,
            'date' => $workday,
            'check_in' => '07:20:00',
            'check_out' => '16:05:00',
            'tl_minutes' => 0,
            'psw_minutes' => 0,
            'status' => 'Hadir',
        ]);

        DailyAgenda::create([
            'user_id' => $user->id,
            'date' => $workday,
            'activity_plan' => 'Rencana kerja',
            'activity_realization' => 'Realisasi selesai',
            'submitted_at' => $workday . ' 08:00:00',
            'realization_submitted_at' => $workday . ' 16:30:00',
            'status' => 'Submitted',
        ]);

        $res = (new PerformanceService())->calculateForUser($user, $workday);

        $this->assertSame(100.0, $res['score']);
        $this->assertSame('Biru', $res['color']);
        $this->assertSame(40.0, $res['breakdown']['attendance']);
        $this->assertSame(30.0, $res['breakdown']['agenda']);
        $this->assertSame(30.0, $res['breakdown']['task']);
    }

    public function test_dl_and_null_date_end_st_with_travel_report(): void
    {
        $user = User::factory()->create(['role' => 'Pegawai']);
        $workday = '2026-12-09'; // Rabu

        AttendanceLog::create([
            'user_id' => $user->id,
            'date' => $workday,
            'status' => 'DL',
        ]);

        $letter = Letter::create([
            'type' => 'ST',
            'number' => 'ST-001/2026',
            'title' => 'Perjalanan Dinas',
            'date_start' => $workday,
            'date_end' => null,
            'status' => 'Approved',
            'created_by' => $user->id,
        ]);
        $letter->users()->attach($user->id);

        TravelReport::create([
            'user_id' => $user->id,
            'letter_id' => $letter->id,
            'employee_name' => $user->name,
            'employee_nip' => $user->nip ?? '199001012020121001',
            'st_number' => 'ST-001/2026',
            'activity_name' => 'Perjalanan Dinas',
            'start_date' => $workday,
            'location' => 'Samarinda',
            'purpose' => 'Koordinasi',
            'description' => 'Laporan selesai',
            'status' => 'Submitted',
        ]);

        DailyAgenda::create([
            'user_id' => $user->id,
            'date' => $workday,
            'activity_plan' => 'Perjalanan Dinas',
            'submitted_at' => $workday . ' 08:00:00',
            'realization_submitted_at' => $workday . ' 16:00:00',
            'leader_rating' => 80,
            'status' => 'Verified',
        ]);

        $res = (new PerformanceService())->calculateForUser($user, $workday);

        $this->assertSame(40.0, $res['breakdown']['attendance']);
        $this->assertSame(24.0, $res['breakdown']['agenda']);
        $this->assertSame(30.0, $res['breakdown']['task']);
        $this->assertSame(94.0, $res['score']);
        $this->assertSame('Biru', $res['color']);
    }
}
