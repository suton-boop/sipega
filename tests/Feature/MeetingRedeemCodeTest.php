<?php

namespace Tests\Feature;

use App\Models\Meeting;
use App\Models\MeetingLog;
use App\Models\MeetingParticipant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeetingRedeemCodeTest extends TestCase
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

    public function test_store_generates_redeem_code_only_for_daring_and_hybrid_modes(): void
    {
        $admin = $this->makeUser('Admin');

        $this->actingAs($admin)->post(route('admin.meetings.store'), [
            'title' => 'Rapat Luring',
            'date' => '2026-12-30',
            'start_time' => '09:00',
            'mode' => 'luring',
            'location_name' => 'Aula Utama',
            'agenda' => 'Evaluasi Luring',
            'target_type' => 'All',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.meetings.store'), [
            'title' => 'Rapat Daring',
            'date' => '2026-12-30',
            'start_time' => '10:00',
            'mode' => 'daring',
            'meeting_link' => 'https://zoom.us/j/123456789',
            'redeem_ttl_minutes' => 30,
            'agenda' => 'Evaluasi Daring',
            'target_type' => 'All',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.meetings.store'), [
            'title' => 'Rapat Hybrid',
            'date' => '2026-12-30',
            'start_time' => '11:00',
            'mode' => 'hybrid',
            'location_name' => 'Ruang Rapat',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'agenda' => 'Evaluasi Hybrid',
            'target_type' => 'All',
        ])->assertRedirect();

        $luring = Meeting::where('title', 'Rapat Luring')->firstOrFail();
        $daring = Meeting::where('title', 'Rapat Daring')->firstOrFail();
        $hybrid = Meeting::where('title', 'Rapat Hybrid')->firstOrFail();

        $this->assertSame('luring', $luring->mode);
        $this->assertNull($luring->redeem_code);
        $this->assertNull($luring->meeting_link);

        $this->assertSame('daring', $daring->mode);
        $this->assertSame('Daring (Online)', $daring->location_name);
        $this->assertNotEmpty($daring->redeem_code);
        $this->assertNotNull($daring->redeem_expires_at);
        $this->assertSame('https://zoom.us/j/123456789', $daring->meeting_link);

        $this->assertSame('hybrid', $hybrid->mode);
        $this->assertNotEmpty($hybrid->redeem_code);
        $this->assertSame('https://meet.google.com/abc-defg-hij', $hybrid->meeting_link);
    }

    public function test_updating_daring_meeting_to_luring_clears_redeem_code(): void
    {
        $admin = $this->makeUser('Admin');
        $meeting = Meeting::create([
            'title' => 'Semula Daring',
            'target_type' => 'All',
            'mode' => 'daring',
            'date' => '2026-12-30',
            'start_time' => '09:00',
            'location_name' => 'Daring (Online)',
            'meeting_link' => 'https://zoom.us/j/999',
            'redeem_code' => 'TEST2345',
            'redeem_expires_at' => now('Asia/Makassar')->addHour(),
            'agenda' => 'Test',
        ]);

        $this->actingAs($admin)->put(route('admin.meetings.update', $meeting->id), [
            'title' => 'Sekarang Luring',
            'date' => '2026-12-30',
            'start_time' => '09:00',
            'mode' => 'luring',
            'location_name' => 'Aula Utama',
            'agenda' => 'Test',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame('luring', $meeting->mode);
        $this->assertNull($meeting->redeem_code);
        $this->assertNull($meeting->redeem_expires_at);
        $this->assertNull($meeting->meeting_link);
    }

    public function test_employee_can_redeem_code_for_daring_and_hybrid_without_gps(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 09:05:00', 'Asia/Makassar'));
        $user = $this->makeUser('Pegawai');

        $daring = Meeting::create([
            'title' => 'Rakor Daring',
            'target_type' => 'All',
            'mode' => 'daring',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'open_time' => '08:30:00',
            'close_time' => '11:00:00',
            'location_name' => 'Daring (Online)',
            'redeem_code' => 'ABCD2345',
            'agenda' => 'Agenda Daring',
            'is_active' => true,
        ]);

        // Kirim huruf kecil + tanda hubung & spasi untuk menguji normalisasi
        $resp = $this->actingAs($user)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'abcd - 2345',
        ]);

        $resp->assertOk()
            ->assertJson([
                'success' => true,
                'meeting_id' => $daring->id,
                'attendance_mode' => 'daring',
                'discipline_score' => 95,
            ]);

        $log = MeetingLog::where('meeting_id', $daring->id)->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('daring', $log->attendance_mode);
        $this->assertSame('ABCD2345', $log->redeem_code_used);
        $this->assertNull($log->check_in_lat);
        $this->assertNull($log->check_in_lng);

        // Redeem ulang harus ditolak (409)
        $this->actingAs($user)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'ABCD-2345',
        ])->assertStatus(409);

        // Hybrid meeting juga bisa di-redeem
        $hybrid = Meeting::create([
            'title' => 'Rakor Hybrid',
            'target_type' => 'All',
            'mode' => 'hybrid',
            'date' => '2026-12-30',
            'start_time' => '09:30:00',
            'location_name' => 'Aula',
            'redeem_code' => 'HYBR6789',
            'agenda' => 'Agenda Hybrid',
            'is_active' => true,
        ]);

        $this->actingAs($user)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'HYBR-6789',
        ])->assertOk()->assertJson([
            'success' => true,
            'meeting_id' => $hybrid->id,
            'attendance_mode' => 'daring',
            'discipline_score' => 100,
        ]);
    }

    public function test_redeem_code_is_rejected_for_luring_meeting_and_expired_code(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 09:00:00', 'Asia/Makassar'));
        $admin = $this->makeUser('Admin');
        $user = $this->makeUser('Pegawai');

        // Paksa kode masuk ke meeting luring di DB — tetap harus ditolak
        $luring = Meeting::create([
            'title' => 'Rapat Luring Paksa Kode',
            'target_type' => 'All',
            'mode' => 'luring',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Aula',
            'redeem_code' => 'LURI9999',
            'agenda' => 'Luring',
            'is_active' => true,
        ]);

        $this->actingAs($user)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'LURI-9999',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson(route('admin.meetings.redeem-code.rotate', $luring->id))
            ->assertStatus(422);

        // Kode kedaluwarsa harus ditolak
        Meeting::create([
            'title' => 'Rapat Expired',
            'target_type' => 'All',
            'mode' => 'daring',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Daring (Online)',
            'redeem_code' => 'EXPD2222',
            'redeem_expires_at' => Carbon::parse('2026-12-30 08:59:00', 'Asia/Makassar'),
            'agenda' => 'Expired',
            'is_active' => true,
        ]);

        $this->actingAs($user)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'EXPD-2222',
        ])->assertStatus(403);
    }

    public function test_specific_meeting_rejects_uninvited_user_and_hides_code_in_json(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 09:00:00', 'Asia/Makassar'));
        $invited = $this->makeUser('Pegawai');
        $outsider = $this->makeUser('Pegawai');

        $meeting = Meeting::create([
            'title' => 'Rapat Terbatas Daring',
            'target_type' => 'Specific',
            'mode' => 'daring',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Daring (Online)',
            'redeem_code' => 'SPEC3333',
            'agenda' => 'Rahasia',
            'is_active' => true,
        ]);

        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'user_id' => $invited->id,
            'status' => 'Undangan',
            'is_mandatory' => true,
        ]);

        // Code harus disembunyikan saat serialisasi model maupun API
        $this->assertArrayNotHasKey('redeem_code', $meeting->toArray());

        Sanctum::actingAs($invited);
        $apiResp = $this->getJson('/api/presensi/rapat');
        $apiResp->assertOk();
        $first = $apiResp->json('available_meetings.0');
        $this->assertArrayNotHasKey('redeem_code', $first);
        $this->assertTrue($first['supports_redeem_code']);

        // Outsider ditolak
        $this->actingAs($outsider)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'SPEC-3333',
        ])->assertStatus(403);

        // Peserta undangan berhasil
        $this->actingAs($invited)->postJson(route('attendance.redeem-code'), [
            'redeem_code' => 'SPEC-3333',
        ])->assertOk();
    }

    public function test_rotate_redeem_code_requires_committee_and_qr_checkin_blocked_on_daring(): void
    {
        $admin = $this->makeUser('Admin');
        $employee = $this->makeUser('Pegawai');

        $meeting = Meeting::create([
            'title' => 'Daring Rotate Test',
            'target_type' => 'All',
            'mode' => 'daring',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Daring (Online)',
            'current_qr_token' => 'TOKEN123456',
            'redeem_code' => 'OLDK2345',
            'agenda' => 'Rotate',
            'is_active' => true,
        ]);

        // Pegawai biasa tidak boleh rotate
        $this->actingAs($employee)->postJson(route('admin.meetings.redeem-code.rotate', $meeting->id))
            ->assertStatus(403);

        // Admin boleh rotate
        $rotateResp = $this->actingAs($admin)->postJson(route('admin.meetings.redeem-code.rotate', $meeting->id), [
            'ttl_minutes' => 15,
        ]);
        $rotateResp->assertOk()->assertJson(['success' => true]);
        $meeting->refresh();
        $this->assertNotSame('OLDK2345', $meeting->redeem_code);
        $this->assertNotNull($meeting->redeem_expires_at);

        // Scan QR luring ditolak pada mode pure daring
        $this->actingAs($employee)->postJson(route('attendance.check-in'), [
            'meeting_id' => $meeting->id,
            'token' => 'TOKEN123456',
            'lat' => -0.5,
            'lng' => 117.15,
            'device_id' => 'DEV-001',
        ])->assertStatus(403);
    }

    public function test_update_syncs_target_type_and_preserves_attended_participants(): void
    {
        $admin = $this->makeUser('Admin');
        $attendedUser = $this->makeUser('Pegawai');
        $removedUser = $this->makeUser('Pegawai');
        $addedUser = $this->makeUser('Pegawai');

        $meeting = Meeting::create([
            'title' => 'Edit Undangan',
            'target_type' => 'Specific',
            'mode' => 'hybrid',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Aula',
            'redeem_code' => 'EDIT7777',
            'agenda' => 'Test',
            'is_active' => true,
        ]);

        // Peserta sudah hadir (harus tetap aman meski tidak dicentang)
        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'user_id' => $attendedUser->id,
            'status' => 'Hadir',
            'is_mandatory' => true,
        ]);
        MeetingLog::create([
            'meeting_id' => $meeting->id,
            'user_id' => $attendedUser->id,
            'check_in_time' => now('Asia/Makassar'),
            'is_valid' => true,
            'attendance_mode' => 'daring',
        ]);

        // Peserta undangan murni (boleh terhapus jika tidak dicentang)
        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'user_id' => $removedUser->id,
            'status' => 'Undangan',
            'approval_status' => 'none',
            'is_mandatory' => true,
        ]);

        // Update: hanya centang addedUser
        $this->actingAs($admin)->put(route('admin.meetings.update', $meeting->id), [
            'title' => 'Edit Undangan',
            'date' => '2026-12-30',
            'start_time' => '09:00',
            'mode' => 'hybrid',
            'location_name' => 'Aula',
            'agenda' => 'Test',
            'target_type' => 'Specific',
            'sync_participants' => '1',
            'user_ids' => [$addedUser->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('meeting_participants', [
            'meeting_id' => $meeting->id,
            'user_id' => $addedUser->id,
            'status' => 'Undangan',
        ]);
        $this->assertDatabaseMissing('meeting_participants', [
            'meeting_id' => $meeting->id,
            'user_id' => $removedUser->id,
        ]);
        $this->assertDatabaseHas('meeting_participants', [
            'meeting_id' => $meeting->id,
            'user_id' => $attendedUser->id,
            'status' => 'Hadir',
        ]);

        // Pindah ke All tidak menghapus histori peserta hadir
        $this->actingAs($admin)->put(route('admin.meetings.update', $meeting->id), [
            'title' => 'Edit Undangan',
            'date' => '2026-12-30',
            'start_time' => '09:00',
            'mode' => 'hybrid',
            'location_name' => 'Aula',
            'agenda' => 'Test',
            'target_type' => 'All',
            'sync_participants' => '1',
        ])->assertRedirect();

        $meeting->refresh();
        $this->assertSame('All', $meeting->target_type);
        $this->assertDatabaseHas('meeting_participants', [
            'meeting_id' => $meeting->id,
            'user_id' => $attendedUser->id,
            'status' => 'Hadir',
        ]);
    }

    public function test_attendance_index_renders_successfully_for_admin_and_employee(): void
    {
        $admin = $this->makeUser('Admin');
        $employee = $this->makeUser('Pegawai');

        Meeting::create([
            'title' => 'Rapat Render Test',
            'target_type' => 'All',
            'mode' => 'hybrid',
            'date' => '2026-12-30',
            'start_time' => '09:00:00',
            'location_name' => 'Aula',
            'redeem_code' => 'REND2345',
            'agenda' => 'Test render',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('tabPanel_presensi')
            ->assertSee('tabPanel_riwayat')
            ->assertSee('tabPanel_buat');

        $this->actingAs($employee)->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('tabPanel_presensi')
            ->assertSee('tabPanel_riwayat')
            ->assertDontSee('id="tabPanel_buat"', false)
            ->assertDontSee('REND2345');
    }
}
