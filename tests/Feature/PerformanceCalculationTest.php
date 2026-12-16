<?php

namespace Tests\Feature;

use App\Models\AssignmentLetter;
use App\Models\AttendanceLog;
use App\Models\DailyAgenda;
use App\Models\LeaveRequest;
use App\Models\Letter;
use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MeetingParticipant;
use App\Models\MikPermit;
use App\Models\TravelReport;
use App\Models\User;
use App\Services\PerformanceService;
use Carbon\Carbon;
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

    public function test_dl_without_daily_agenda_is_protected_and_has_three_workday_report_grace(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $userGrace = User::factory()->create(['role' => 'Pegawai']);
            $userOverdue = User::factory()->create(['role' => 'Pegawai']);

            // ST selesai 14 Des (2 hari kerja lalu -> masih dalam masa tenggang 3 hari kerja s.d. 17 Des)
            $stGrace = Letter::create([
                'type' => 'ST',
                'number' => 'ST-GRACE-001',
                'title' => 'Pendampingan Sekolah',
                'date_start' => '2026-12-14',
                'date_end' => '2026-12-14',
                'status' => 'Approved',
                'created_by' => $userGrace->id,
            ]);
            $stGrace->users()->attach($userGrace->id);

            $resGrace = (new PerformanceService())->calculateForUser($userGrace, '2026-12-14', ['has_unit_logs' => true]);
            $this->assertSame(40.0, $resGrace['breakdown']['attendance']);
            $this->assertSame(30.0, $resGrace['breakdown']['agenda']);
            $this->assertSame(30.0, $resGrace['breakdown']['task']);
            $this->assertSame(100.0, $resGrace['score']);

            // ST selesai 9 Des (5 hari kerja lalu -> lewat tenggang 3 hari kerja) tanpa laporan perjadin
            $stOverdue = Letter::create([
                'type' => 'ST',
                'number' => 'ST-OVERDUE-001',
                'title' => 'Koordinasi Luar Daerah',
                'date_start' => '2026-12-09',
                'date_end' => '2026-12-09',
                'status' => 'Approved',
                'created_by' => $userOverdue->id,
            ]);
            $stOverdue->users()->attach($userOverdue->id);

            $resOverdue = (new PerformanceService())->calculateForUser($userOverdue, '2026-12-09', ['has_unit_logs' => true]);
            $this->assertSame(40.0, $resOverdue['breakdown']['attendance']);
            $this->assertSame(30.0, $resOverdue['breakdown']['agenda']);
            $this->assertSame(0.0, $resOverdue['breakdown']['task']);
            $this->assertSame(70.0, $resOverdue['score']);
            $this->assertSame('Kuning', $resOverdue['color']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dl_log_and_multiday_quick_st_exempt_from_office_meeting_penalty(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $workday = '2026-12-10';
            $userDlLog = User::factory()->create(['role' => 'Pegawai']);
            $userQuickSt = User::factory()->create(['role' => 'Pegawai']);

            Meeting::create([
                'title' => 'Rapat Internal Kantor',
                'target_type' => 'All',
                'date' => $workday,
                'start_time' => '09:00:00',
                'location_name' => 'Aula',
                'is_active' => true,
            ]);

            AttendanceLog::create([
                'user_id' => $userDlLog->id,
                'date' => $workday,
                'status' => 'DL',
            ]);

            $quickSt = AssignmentLetter::create([
                'letter_number' => 'ST-CEPAT-01',
                'title' => 'Tugas Lapangan Multi-hari',
                'date' => '2026-12-09',
                'end_date' => '2026-12-11',
                'is_private' => false,
                'type' => 'Individu',
                'created_by' => $userQuickSt->id,
            ]);
            $quickSt->users()->attach($userQuickSt->id);

            $svc = new PerformanceService();
            $resLog = $svc->calculateForUser($userDlLog, $workday, ['has_unit_logs' => true]);
            $resQuick = $svc->calculateForUser($userQuickSt, $workday, ['has_unit_logs' => true]);

            $this->assertSame(100.0, $resLog['score']);
            $this->assertSame(100.0, $resQuick['score']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_approved_leave_disetujui_exempts_attendance_agenda_and_meeting(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $workday = '2026-12-10';
            $user = User::factory()->create(['role' => 'Pegawai']);

            Meeting::create([
                'title' => 'Rapat Pleno',
                'target_type' => 'All',
                'date' => $workday,
                'start_time' => '09:00:00',
                'location_name' => 'Aula',
                'is_active' => true,
            ]);

            LeaveRequest::create([
                'user_id' => $user->id,
                'request_number' => 'CUTI/20261210/0001',
                'request_date' => '2026-12-08',
                'employee_name' => $user->name,
                'employee_nip' => '199001012020121002',
                'employee_position' => 'Analis',
                'employee_status' => 'PNS',
                'leave_type' => 'cuti_tahunan',
                'reason' => 'Keperluan keluarga',
                'duration_amount' => 1,
                'duration_unit' => 'hari',
                'start_date' => $workday,
                'end_date' => $workday,
                'leave_address' => 'Samarinda',
                'phone_number' => '08123456789',
                'status' => 'Disetujui',
            ]);

            $res = (new PerformanceService())->calculateForUser($user, $workday, ['has_unit_logs' => true]);
            $this->assertSame(100.0, $res['score']);
            $this->assertSame(40.0, $res['breakdown']['attendance']);
            $this->assertSame(30.0, $res['breakdown']['agenda']);
            $this->assertSame(30.0, $res['breakdown']['task']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_meeting_fairness_handles_izin_mik_overlap_and_proportional_deduction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $workday = '2026-12-10';
            $svc = new PerformanceService();

            $makeActiveEmployee = function () use ($workday) {
                $u = User::factory()->create(['role' => 'Pegawai']);
                AttendanceLog::create([
                    'user_id' => $u->id,
                    'date' => $workday,
                    'check_in' => '07:20:00',
                    'check_out' => '16:05:00',
                    'status' => 'Hadir',
                ]);
                DailyAgenda::create([
                    'user_id' => $u->id,
                    'date' => $workday,
                    'activity_plan' => 'Pekerjaan rutin',
                    'activity_realization' => 'Selesai',
                    'submitted_at' => $workday . ' 08:00:00',
                    'realization_submitted_at' => $workday . ' 16:10:00',
                    'status' => 'Submitted',
                ]);

                return $u;
            };

            $userOverlap = $makeActiveEmployee();
            $userExcused = $makeActiveEmployee();
            $userAllMissed = $makeActiveEmployee();
            $userSpecificMissed = $makeActiveEmployee();

            $m1 = Meeting::create([
                'title' => 'Rapat A (09:00)',
                'target_type' => 'Specific',
                'date' => $workday,
                'start_time' => '09:00:00',
                'location_name' => 'Ruang 1',
                'is_active' => true,
            ]);
            $m2 = Meeting::create([
                'title' => 'Rapat B (09:30 bentrok)',
                'target_type' => 'Specific',
                'date' => $workday,
                'start_time' => '09:30:00',
                'location_name' => 'Ruang 2',
                'is_active' => true,
            ]);
            $mAll = Meeting::create([
                'title' => 'Sosialisasi Umum (13:00)',
                'target_type' => 'All',
                'date' => $workday,
                'start_time' => '13:00:00',
                'location_name' => 'Aula',
                'is_active' => true,
            ]);
            $mSpec = Meeting::create([
                'title' => 'Rapat Khusus (15:00)',
                'target_type' => 'Specific',
                'date' => $workday,
                'start_time' => '15:00:00',
                'location_name' => 'Ruang 3',
                'is_active' => true,
            ]);

            // UserOverlap: diundang m1, m2 (jam bentrok) dan mAll; hadir di m1 dan mAll -> m2 tidak menghukum
            MeetingParticipant::create(['meeting_id' => $m1->id, 'user_id' => $userOverlap->id, 'status' => 'Undangan', 'is_mandatory' => true]);
            MeetingParticipant::create(['meeting_id' => $m2->id, 'user_id' => $userOverlap->id, 'status' => 'Undangan', 'is_mandatory' => true]);
            MeetingLog::create(['meeting_id' => $m1->id, 'user_id' => $userOverlap->id, 'check_in_time' => $workday . ' 09:00:00', 'is_valid' => true]);
            MeetingLog::create(['meeting_id' => $mAll->id, 'user_id' => $userOverlap->id, 'check_in_time' => $workday . ' 13:00:00', 'is_valid' => true]);

            $resOverlap = $svc->calculateForUser($userOverlap, $workday);
            $this->assertSame(30.0, $resOverlap['breakdown']['task']);
            $this->assertSame(100.0, $resOverlap['score']);

            // UserExcused: izin di m1, hadir di mAll, dan ada MiK kantor disetujui saat mSpec (15:00)
            MeetingParticipant::create(['meeting_id' => $m1->id, 'user_id' => $userExcused->id, 'status' => 'Izin', 'is_mandatory' => true]);
            MeetingParticipant::create(['meeting_id' => $mSpec->id, 'user_id' => $userExcused->id, 'status' => 'Undangan', 'is_mandatory' => true]);
            MeetingLog::create(['meeting_id' => $mAll->id, 'user_id' => $userExcused->id, 'check_in_time' => $workday . ' 13:00:00', 'is_valid' => true]);
            MikPermit::create([
                'user_id' => $userExcused->id,
                'type' => 'kantor',
                'employee_name' => $userExcused->name,
                'date' => $workday,
                'out_time' => '14:30:00',
                'estimated_return_time' => '16:00:00',
                'purpose' => 'Koordinasi Dinas',
                'status' => 'disetujui',
                'responder_role' => 'Kasubbag. Umum',
            ]);

            $resExcused = $svc->calculateForUser($userExcused, $workday);
            $this->assertSame(30.0, $resExcused['breakdown']['task']);
            $this->assertSame(100.0, $resExcused['score']);

            // UserAllMissed: tidak hadir rapat All tapi tetap masuk & realisasi agenda -> potongan proporsional 7.5
            $resAllMissed = $svc->calculateForUser($userAllMissed, $workday);
            $this->assertSame(22.5, $resAllMissed['breakdown']['task']);
            $this->assertSame(92.5, $resAllMissed['score']);

            // UserSpecificMissed: hadir mAll, absen tanpa izin di mSpec -> potongan proporsional 15.0 (tidak langsung 0)
            MeetingParticipant::create(['meeting_id' => $mSpec->id, 'user_id' => $userSpecificMissed->id, 'status' => 'Undangan', 'is_mandatory' => true]);
            MeetingLog::create(['meeting_id' => $mAll->id, 'user_id' => $userSpecificMissed->id, 'check_in_time' => $workday . ' 13:00:00', 'is_valid' => true]);

            $resSpecMissed = $svc->calculateForUser($userSpecificMissed, $workday);
            $this->assertSame(15.0, $resSpecMissed['breakdown']['task']);
            $this->assertSame(85.0, $resSpecMissed['score']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_workload_bonus_compensates_high_dl_and_meetings_while_guarding_against_alpa(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $heavyUser = User::factory()->create(['role' => 'Pegawai']);
            $alpaUser = User::factory()->create(['role' => 'Pegawai']);

            // 5 hari kerja: 7-11 Des 2026
            $st = Letter::create([
                'type' => 'ST',
                'number' => 'ST-WL-001',
                'title' => 'Dinas Luar 4 Hari',
                'date_start' => '2026-12-07',
                'date_end' => '2026-12-10',
                'status' => 'Approved',
                'created_by' => $heavyUser->id,
            ]);
            $st->users()->attach($heavyUser->id);

            TravelReport::create([
                'user_id' => $heavyUser->id,
                'letter_id' => $st->id,
                'employee_name' => $heavyUser->name,
                'employee_nip' => '199001012020121003',
                'st_number' => 'ST-WL-001',
                'activity_name' => 'Dinas Luar 4 Hari',
                'start_date' => '2026-12-07',
                'end_date' => '2026-12-10',
                'location' => 'Balikpapan',
                'description' => 'Laporan lengkap',
                'status' => 'Submitted',
            ]);

            // Hari ke-5 (11 Des): telat 15 menit tapi hadir 2 rapat
            AttendanceLog::create([
                'user_id' => $heavyUser->id,
                'date' => '2026-12-11',
                'check_in' => '07:45:00',
                'check_out' => '16:05:00',
                'tl_minutes' => 15,
                'status' => 'Hadir',
            ]);
            DailyAgenda::create([
                'user_id' => $heavyUser->id,
                'date' => '2026-12-11',
                'activity_plan' => 'Rapat evaluasi',
                'activity_realization' => 'Tuntas',
                'submitted_at' => '2026-12-11 08:00:00',
                'realization_submitted_at' => '2026-12-11 16:15:00',
                'status' => 'Submitted',
            ]);

            $mA = Meeting::create(['title' => 'Rapat Pagi', 'target_type' => 'Specific', 'date' => '2026-12-11', 'start_time' => '09:00:00', 'is_active' => true]);
            $mB = Meeting::create(['title' => 'Rapat Siang', 'target_type' => 'Specific', 'date' => '2026-12-11', 'start_time' => '13:30:00', 'is_active' => true]);
            MeetingLog::create(['meeting_id' => $mA->id, 'user_id' => $heavyUser->id, 'check_in_time' => '2026-12-11 08:55:00', 'is_valid' => true]);
            MeetingLog::create(['meeting_id' => $mB->id, 'user_id' => $heavyUser->id, 'check_in_time' => '2026-12-11 13:25:00', 'is_valid' => true]);

            // AlpaUser: 2 hari ALPA + 1 hari DL + 2 hari hadir
            foreach (['2026-12-07', '2026-12-08'] as $alpaDate) {
                AttendanceLog::create(['user_id' => $alpaUser->id, 'date' => $alpaDate, 'status' => 'ALPA']);
            }
            AttendanceLog::create(['user_id' => $alpaUser->id, 'date' => '2026-12-09', 'status' => 'DL']);
            foreach (['2026-12-10', '2026-12-11'] as $okDate) {
                AttendanceLog::create(['user_id' => $alpaUser->id, 'date' => $okDate, 'check_in' => '07:20:00', 'check_out' => '16:05:00', 'status' => 'Hadir']);
                DailyAgenda::create([
                    'user_id' => $alpaUser->id,
                    'date' => $okDate,
                    'activity_plan' => 'Kerja',
                    'activity_realization' => 'Selesai',
                    'submitted_at' => $okDate . ' 08:00:00',
                    'realization_submitted_at' => $okDate . ' 16:10:00',
                    'status' => 'Submitted',
                ]);
            }

            $svc = new PerformanceService();
            $heavyRes = $svc->calculatePeriodForUser($heavyUser, '2026-12');
            $alpaRes = $svc->calculatePeriodForUser($alpaUser, '2026-12');

            // HeavyUser: 4 hari*100 + 1 hari*85 -> avg = 97.0, bonus = 4*0.4 + 2*0.4 = 2.4 -> score = 99.4
            $this->assertSame(97.0, $heavyRes['base_score']);
            $this->assertSame(2.4, $heavyRes['workload_bonus']);
            $this->assertSame(99.4, $heavyRes['score']);
            $this->assertSame(4, $heavyRes['workload']['dl_days']);
            $this->assertSame(2, $heavyRes['workload']['meetings_attended']);

            // AlpaUser: 2 hari ALPA menggugurkan bonus beban kerja
            $this->assertSame(0.0, $alpaRes['workload_bonus']);
            $this->assertSame(2, $alpaRes['workload']['alpa_days']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_daily_performance_view_renders_bar_and_trend_charts(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $user = User::factory()->create(['role' => 'Pegawai']);
            AttendanceLog::create([
                'user_id' => $user->id,
                'date' => '2026-12-10',
                'check_in' => '07:20:00',
                'check_out' => '16:05:00',
                'status' => 'Hadir',
            ]);
            DailyAgenda::create([
                'user_id' => $user->id,
                'date' => '2026-12-10',
                'activity_plan' => 'Agenda A',
                'activity_realization' => 'Selesai',
                'submitted_at' => '2026-12-10 08:00:00',
                'realization_submitted_at' => '2026-12-10 16:15:00',
                'status' => 'Submitted',
            ]);

            $response = $this->actingAs($user)->get(route('performance.daily', ['month' => '2026-12']));
            $response->assertOk();
            $response->assertSee('Grafik Batang Skor Harian');
            $response->assertSee('Tren Akumulasi Berjalan');
            $response->assertSee('height: 150px', false);
            $response->assertSee('sipegaTrendArea', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pegawai_dashboard_and_navbar_render_profile_photo_and_mini_chart(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Makassar'));
        try {
            $user = User::factory()->create([
                'role' => 'Pegawai',
                'name' => 'Sutono, S.Kom.',
                'profile_photo_path' => 'profile-photos/sutono.jpg',
            ]);

            AttendanceLog::create([
                'user_id' => $user->id,
                'date' => '2026-12-10',
                'check_in' => '07:20:00',
                'check_out' => '16:05:00',
                'status' => 'Hadir',
            ]);

            $this->assertStringContainsString('storage/profile-photos/sutono.jpg', (string) $user->profile_photo_url);

            $userWithAdminPhoto = User::factory()->create([
                'role' => 'Pegawai',
                'photo' => 'photos/admin-upload.png',
            ]);
            $this->assertStringContainsString('storage/photos/admin-upload.png', (string) $userWithAdminPhoto->profile_photo_url);

            $response = $this->actingAs($user)->get(route('dashboard'));
            $response->assertOk();
            $response->assertSee('storage/profile-photos/sutono.jpg', false);
            $response->assertSee('Ubah Foto Profil');
            $response->assertSee('height: 120px', false);
        } finally {
            Carbon::setTestNow();
        }
    }
}
