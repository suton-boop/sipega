<?php

namespace Tests\Feature;

use App\Models\Meeting;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApelUpacaraAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $role = 'Pegawai'): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_setting_menu_definitions_include_apel_submenu(): void
    {
        $defs = Setting::getMenuDefinitions();
        $this->assertArrayHasKey('menu_presensi', $defs);
        $this->assertArrayHasKey('submenu_presensi_apel', $defs['menu_presensi']['submenus']);
        $this->assertSame('attendance.apel', $defs['menu_presensi']['submenus']['submenu_presensi_apel']['route']);
    }

    public function test_apel_page_renders_for_officer_and_employee_with_correct_tabs(): void
    {
        $operator = $this->makeUser('Operator');
        $employee = $this->makeUser('Pegawai');

        Meeting::create([
            'title' => 'Apel Pagi Test',
            'category' => Meeting::CATEGORY_APEL,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-31',
            'start_time' => '07:30:00',
            'location_name' => 'Lapangan Utama',
            'agenda' => 'Pelaksanaan Apel Pagi.',
            'is_active' => true,
        ]);

        Meeting::create([
            'title' => 'Rapat Biasa Test',
            'category' => Meeting::CATEGORY_RAPAT,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-31',
            'start_time' => '09:00:00',
            'location_name' => 'Aula',
            'agenda' => 'Rapat biasa.',
            'is_active' => true,
        ]);

        // Officer sees create tab and apel activity, not regular rapat
        $this->actingAs($operator)->get(route('attendance.apel'))
            ->assertOk()
            ->assertSee('Daftar Hadir Apel / Upacara')
            ->assertSee('apelPanel_buat')
            ->assertSee('apelPanel_presensi')
            ->assertSee('apelPanel_riwayat')
            ->assertSee('Apel Pagi Test')
            ->assertDontSee('Rapat Biasa Test');

        // Regular meeting page excludes apel
        $this->actingAs($operator)->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Rapat Biasa Test')
            ->assertDontSee('Apel Pagi Test');

        // Employee does NOT see create panel
        $this->actingAs($employee)->get(route('attendance.apel'))
            ->assertOk()
            ->assertSee('apelPanel_presensi')
            ->assertSee('apelPanel_riwayat')
            ->assertDontSee('id="apelPanel_buat"', false)
            ->assertSee('Apel Pagi Test');
    }

    public function test_officer_can_quick_create_apel_with_minimal_fields_and_open_qr(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 07:10:00', 'Asia/Makassar'));
        $operator = $this->makeUser('Operator');

        $response = $this->actingAs($operator)->post(route('admin.meetings.store'), [
            'category' => 'apel',
            'title' => 'Apel Pagi - Kamis, 31 Desember 2026',
            'date' => '2026-12-31',
            'start_time' => '07:30',
            'open_time' => '07:00',
            'close_time' => '08:15',
            'open_qr' => '1',
        ]);

        $apel = Meeting::where('title', 'Apel Pagi - Kamis, 31 Desember 2026')->firstOrFail();
        $response->assertRedirect(route('admin.meetings.qr', $apel->id));

        $this->assertSame('apel', $apel->category);
        $this->assertSame('All', $apel->target_type);
        $this->assertSame('luring', $apel->mode);
        $this->assertSame(150, (int) $apel->geofence_radius);
        $this->assertNotEmpty($apel->location_name);
        $this->assertNotEmpty($apel->agenda);
        $this->assertNotEmpty($apel->current_qr_token);
    }

    public function test_officer_can_duplicate_upacara_for_today_and_employee_is_forbidden(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-31 07:00:00', 'Asia/Makassar'));
        $operator = $this->makeUser('Operator');
        $employee = $this->makeUser('Pegawai');

        $source = Meeting::create([
            'title' => 'Upacara Bendera - Senin, 28 Desember 2026',
            'category' => Meeting::CATEGORY_UPACARA,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-28',
            'start_time' => '07:30:00',
            'open_time' => '06:45:00',
            'close_time' => '08:30:00',
            'location_name' => 'Lapangan Utama',
            'geofence_radius' => 200,
            'agenda' => 'Pelaksanaan Upacara Bendera.',
            'is_active' => true,
        ]);

        $this->actingAs($employee)->post(route('admin.meetings.duplicate-today', $source->id))
            ->assertStatus(403);

        $resp = $this->actingAs($operator)->post(route('admin.meetings.duplicate-today', $source->id), [
            'open_qr' => '1',
        ]);

        $copy = Meeting::where('id', '!=', $source->id)->firstOrFail();
        $resp->assertRedirect(route('admin.meetings.qr', $copy->id));

        $this->assertSame('upacara', $copy->category);
        $this->assertSame('2026-12-31', $copy->date);
        $this->assertSame('Lapangan Utama', $copy->location_name);
        $this->assertSame(200, (int) $copy->geofence_radius);
        $this->assertStringStartsWith('Upacara Bendera - ', $copy->title);
        $this->assertNotSame($source->title, $copy->title);
        $this->assertNotEmpty($copy->current_qr_token);
    }

    public function test_qr_and_print_qr_pages_render_apel_and_upacara_labels(): void
    {
        $admin = $this->makeUser('Admin');
        $upacara = Meeting::create([
            'title' => 'Upacara Hari Ibu',
            'category' => Meeting::CATEGORY_UPACARA,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-31',
            'start_time' => '07:30:00',
            'location_name' => 'Lapangan Utama',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.meetings.qr', $upacara->id))
            ->assertOk()
            ->assertSee('QR Code Presensi Upacara SIPEGA')
            ->assertSee(route('attendance.apel', ['tab' => 'riwayat']), false);

        $this->actingAs($admin)->get(route('admin.meetings.print-qr', $upacara->id))
            ->assertOk()
            ->assertSee('Presensi Kehadiran Upacara');
    }

    public function test_apel_allows_checkin_with_full_score_while_open_and_blocks_after_close(): void
    {
        $employee = $this->makeUser('Pegawai');
        $apel = Meeting::create([
            'title' => 'Apel Pagi Terbuka',
            'category' => Meeting::CATEGORY_APEL,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-31',
            'start_time' => '07:30:00',
            'open_time' => '07:00:00',
            'close_time' => '08:15:00',
            'location_name' => 'Lapangan Utama',
            'current_qr_token' => 'APELTOKEN123',
            'is_active' => true,
        ]);

        // Absen pukul 07:55 (lewat start_time 07:30 tapi masih buka <= 08:15) -> skor tetap 100
        Carbon::setTestNow(Carbon::parse('2026-12-31 07:55:00', 'Asia/Makassar'));
        $this->actingAs($employee)->postJson(route('attendance.check-in'), [
            'meeting_id' => $apel->id,
            'token' => 'APELTOKEN123',
            'lat' => -0.5,
            'lng' => 117.15,
            'device_id' => 'DEV-APEL-1',
        ])->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('meeting_participants', [
            'meeting_id' => $apel->id,
            'user_id' => $employee->id,
            'status' => 'Hadir',
            'discipline_score' => 100,
            'remark' => 'Tepat Waktu',
        ]);

        // Absen pukul 08:20 (sudah tutup > 08:15) -> ditolak 403
        $employee2 = $this->makeUser('Pegawai');
        Carbon::setTestNow(Carbon::parse('2026-12-31 08:20:00', 'Asia/Makassar'));
        $this->actingAs($employee2)->postJson(route('attendance.check-in'), [
            'meeting_id' => $apel->id,
            'token' => 'APELTOKEN123',
            'lat' => -0.5,
            'lng' => 117.15,
            'device_id' => 'DEV-APEL-2',
        ])->assertStatus(403);
    }

    public function test_dl_employee_is_auto_marked_dl_and_not_penalized_on_apel_day(): void
    {
        $operator = $this->makeUser('Operator');
        $dlEmployee = $this->makeUser('Pegawai');
        $lateAttendee = $this->makeUser('Pegawai');

        \App\Models\AttendanceLog::create([
            'user_id' => $dlEmployee->id,
            'date' => '2026-12-28',
            'status' => 'DL',
            'notes' => 'Dinas Luar',
        ]);

        $apel = Meeting::create([
            'title' => 'Upacara Senin Lampau',
            'category' => Meeting::CATEGORY_UPACARA,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-28',
            'start_time' => '07:30:00',
            'open_time' => '06:45:00',
            'close_time' => '08:30:00',
            'location_name' => 'Lapangan Utama',
            'is_active' => true,
        ]);

        // Simulasikan data lama dengan discipline_score < 100 -> tetap tidak kena penalti
        \App\Models\MeetingParticipant::create([
            'meeting_id' => $apel->id,
            'user_id' => $lateAttendee->id,
            'status' => 'Hadir',
            'discipline_score' => 70,
            'is_mandatory' => true,
        ]);

        // Pegawai DL tidak masuk hitungan Belum Scan dan tampil badge DL di halaman apel
        $this->actingAs($operator)->get(route('attendance.apel'))
            ->assertOk()
            ->assertSee('DL: 1');

        // Di PerformanceService, pegawai DL dan peserta hadir upacara sama-sama bebas penalti (task_score 30)
        $perfService = new \App\Services\PerformanceService();
        $dlPerf = $perfService->calculateForUser($dlEmployee, '2026-12-28');
        $this->assertSame(30.0, (float) $dlPerf['breakdown']['task']);
        $this->assertSame(0, (int) $dlPerf['meetings_missed']);

        $latePerf = $perfService->calculateForUser($lateAttendee, '2026-12-28');
        $this->assertSame(30.0, (float) $latePerf['breakdown']['task']);
    }

    public function test_admin_can_delete_apel_or_meeting_and_non_admin_is_forbidden(): void
    {
        $admin = $this->makeUser('Admin');
        $operator = $this->makeUser('Operator');

        $apel = Meeting::create([
            'title' => 'Apel Untuk Dihapus',
            'category' => Meeting::CATEGORY_APEL,
            'target_type' => 'All',
            'mode' => Meeting::MODE_LURING,
            'date' => '2026-12-31',
            'start_time' => '07:30:00',
            'location_name' => 'Lapangan Utama',
            'is_active' => true,
        ]);

        \App\Models\MeetingParticipant::create([
            'meeting_id' => $apel->id,
            'user_id' => $operator->id,
            'status' => 'Hadir',
            'is_mandatory' => true,
        ]);

        // Non-Admin ditolak 403
        $this->actingAs($operator)->delete(route('admin.meetings.destroy', $apel->id))
            ->assertStatus(403);
        $this->assertDatabaseHas('meetings', ['id' => $apel->id]);

        // Admin berhasil menghapus beserta peserta terkait
        $this->actingAs($admin)->delete(route('admin.meetings.destroy', $apel->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('meetings', ['id' => $apel->id]);
        $this->assertDatabaseMissing('meeting_participants', ['meeting_id' => $apel->id]);
    }
}
