<?php

namespace Tests\Feature;

use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveSupervisorSignatoryTest extends TestCase
{
    use RefreshDatabase;

    private User $kepala;
    private User $kasubag;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kepala = User::factory()->create([
            'name' => 'Dr. Jarwoko, M. Pd.',
            'nip' => '197003191997031001',
            'position' => 'Kepala BPMP Kalimantan Timur',
            'role' => 'Pimpinan',
            'is_active' => 1,
        ]);

        $this->kasubag = User::factory()->create([
            'name' => 'Soerjo Adi Poernomo, S.S., M.Pd',
            'nip' => '197512192003121001',
            'position' => 'Kasubag Umum',
            'role' => 'Kasubag',
            'is_active' => 1,
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Kepegawaian',
            'nip' => '199001012019011001',
            'position' => 'Pengadministrasi Kepegawaian',
            'role' => 'Admin',
            'is_active' => 1,
        ]);
    }

    public function test_position_matching_for_kepala_direct_supervisor(): void
    {
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('Kasubag'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('Kasubag Umum'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('kasubbag'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('Kepala Subbagian Umum'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('Widyaprada Ahli Muda'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('  widyaprada   ahli  muda '));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('Widyaprada Ahli Madya'));
        $this->assertTrue(LeaveRequest::usesKepalaAsDirectSupervisor('widyaprada ahli madya'));

        $this->assertFalse(LeaveRequest::usesKepalaAsDirectSupervisor('Widyaprada Ahli Pertama'));
        $this->assertFalse(LeaveRequest::usesKepalaAsDirectSupervisor('Penelaah Informasi dan Komunikasi Publik'));
        $this->assertFalse(LeaveRequest::usesKepalaAsDirectSupervisor(null));
        $this->assertFalse(LeaveRequest::usesKepalaAsDirectSupervisor(''));
    }

    public function test_store_assigns_kepala_as_supervisor_for_kasubag_and_widyaprada_muda_madya(): void
    {
        $cases = [
            'Kasubag Umum',
            'Widyaprada Ahli Muda',
            'Widyaprada Ahli Madya',
        ];

        foreach ($cases as $index => $position) {
            $employee = User::factory()->create([
                'name' => "Pegawai Uji {$index}",
                'nip' => '19850101201001100' . ($index + 1),
                'position' => $position,
                'role' => 'Pegawai',
                'is_active' => 1,
            ]);

            LeaveBalance::create([
                'user_id' => $employee->id,
                'year' => 2026,
                'initial_quota' => 12,
                'used_quota' => 0,
                'remaining_quota' => 12,
                'remaining_n1' => 0,
                'remaining_n2' => 0,
            ]);

            // Sengaja kirim supervisor_id = kasubag untuk memastikan backend tetap mengarahkan ke Kepala
            $this->actingAs($employee)->post(route('leaves.store'), [
                'user_id' => $employee->id,
                'employee_name' => $employee->name,
                'employee_nip' => $employee->nip,
                'employee_position' => $position,
                'employee_status' => 'PNS',
                'work_duration' => '16 Tahun',
                'work_unit' => 'BPMP Kalimantan Timur',
                'leave_type' => 'cuti_tahunan',
                'duration_amount' => 1,
                'duration_unit' => 'hari',
                'start_date' => '2026-12-23',
                'end_date' => '2026-12-23',
                'reason' => 'Keperluan keluarga',
                'leave_address' => 'Samarinda',
                'phone_number' => '08123456789',
                'supervisor_id' => $this->kasubag->id,
                'approver_id' => $this->kepala->id,
            ])->assertRedirect();

            $leave = LeaveRequest::where('user_id', $employee->id)->firstOrFail();
            $this->assertSame($this->kepala->id, $leave->supervisor_id);
            $this->assertSame($this->kepala->name, $leave->supervisor_name);
            $this->assertSame($this->kepala->nip, $leave->supervisor_nip);

            // Cek print HTML
            $printResponse = $this->actingAs($employee)->get(route('leaves.print', $leave->id));
            $printResponse->assertOk();
            $this->assertSame(2, substr_count($printResponse->getContent(), $this->kepala->name));
            $printResponse->assertDontSee($this->kasubag->name);

            // Cek template PDF form
            $pdfHtml = view('leaves.pdf_form', ['leave' => $leave->fresh(['user', 'supervisor', 'approver'])])->render();
            $this->assertSame(2, substr_count($pdfHtml, $this->kepala->name));
            $this->assertStringNotContainsString($this->kasubag->name, $pdfHtml);
        }
    }

    public function test_other_positions_keep_kasubag_as_supervisor(): void
    {
        $employee = User::factory()->create([
            'name' => 'Pegawai Pertama',
            'nip' => '199201012020121001',
            'position' => 'Widyaprada Ahli Pertama',
            'role' => 'Pegawai',
            'is_active' => 1,
        ]);

        LeaveBalance::create([
            'user_id' => $employee->id,
            'year' => 2026,
            'initial_quota' => 12,
            'used_quota' => 0,
            'remaining_quota' => 12,
            'remaining_n1' => 0,
            'remaining_n2' => 0,
        ]);

        $this->actingAs($employee)->post(route('leaves.store'), [
            'user_id' => $employee->id,
            'employee_name' => $employee->name,
            'employee_nip' => $employee->nip,
            'employee_position' => 'Widyaprada Ahli Pertama',
            'employee_status' => 'PNS',
            'work_duration' => '6 Tahun',
            'work_unit' => 'BPMP Kalimantan Timur',
            'leave_type' => 'cuti_tahunan',
            'duration_amount' => 1,
            'duration_unit' => 'hari',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-24',
            'reason' => 'Keperluan keluarga',
            'leave_address' => 'Samarinda',
            'phone_number' => '08123456789',
            'supervisor_id' => $this->kasubag->id,
            'approver_id' => $this->kepala->id,
        ])->assertRedirect();

        $leave = LeaveRequest::where('user_id', $employee->id)->firstOrFail();
        $this->assertSame($this->kasubag->id, $leave->supervisor_id);
        $this->assertSame($this->kasubag->name, $leave->supervisor_name);

        $printResponse = $this->actingAs($employee)->get(route('leaves.print', $leave->id));
        $printResponse->assertOk();
        $printResponse->assertSee($this->kasubag->name);
        $printResponse->assertSee($this->kepala->name);
    }

    public function test_legacy_record_for_widyaprada_madya_renders_kepala_on_point_vii(): void
    {
        $employee = User::factory()->create([
            'nip' => '197801012005011001',
            'position' => 'Widyaprada Ahli Madya',
            'role' => 'Pegawai',
        ]);

        // Simulasi data lama yang terlanjur menyimpan Kasubag sebagai atasan langsung
        $leave = LeaveRequest::create([
            'user_id' => $employee->id,
            'request_number' => 'CUTI/20261222/0099',
            'request_date' => '2026-12-22',
            'employee_name' => $employee->name,
            'employee_nip' => $employee->nip,
            'employee_position' => 'Widyaprada Ahli Madya',
            'employee_status' => 'PNS',
            'work_duration' => '21 Tahun',
            'work_unit' => 'BPMP Kalimantan Timur',
            'leave_type' => 'cuti_tahunan',
            'reason' => 'Cuti tahunan',
            'duration_amount' => 2,
            'duration_unit' => 'hari',
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-24',
            'leave_address' => 'Samarinda',
            'phone_number' => '08123456789',
            'supervisor_id' => $this->kasubag->id,
            'supervisor_name' => $this->kasubag->name,
            'supervisor_nip' => $this->kasubag->nip,
            'supervisor_position' => $this->kasubag->position,
            'supervisor_decision' => 'pending',
            'approver_id' => $this->kepala->id,
            'approver_name' => $this->kepala->name,
            'approver_nip' => $this->kepala->nip,
            'approver_position' => $this->kepala->position,
            'approver_decision' => 'pending',
            'status' => 'Diajukan',
        ]);

        $printResponse = $this->actingAs($employee)->get(route('leaves.print', $leave->id));
        $printResponse->assertOk();
        $this->assertSame(2, substr_count($printResponse->getContent(), $this->kepala->name));
        $printResponse->assertDontSee($this->kasubag->name);

        $pdfHtml = view('leaves.pdf_form', ['leave' => $leave->fresh(['user', 'supervisor', 'approver'])])->render();
        $this->assertSame(2, substr_count($pdfHtml, $this->kepala->name));
        $this->assertStringNotContainsString($this->kasubag->name, $pdfHtml);

        $showResponse = $this->actingAs($employee)->get(route('leaves.show', $leave->id));
        $showResponse->assertOk();
        $showResponse->assertDontSee($this->kasubag->name);

        // Kasubag tidak boleh memproses Pertimbangan VII milik Widyaprada Ahli Madya
        $this->actingAs($this->kasubag)->post(route('leaves.process_approval', $leave->id), [
            'action_type' => 'supervisor',
            'decision' => 'DISETUJUI',
        ])->assertForbidden();

        // Jika Admin memproses, penanda tangan tetap Kepala (bukan Admin)
        $this->actingAs($this->admin)->post(route('leaves.process_approval', $leave->id), [
            'action_type' => 'supervisor',
            'decision' => 'DISETUJUI',
        ])->assertRedirect();

        $leave->refresh();
        $this->assertSame($this->kepala->name, $leave->supervisor_name);
        $this->assertSame($this->kepala->nip, $leave->supervisor_nip);
    }

    public function test_create_form_preselects_kepala_for_widyaprada_ahli_muda(): void
    {
        $employee = User::factory()->create([
            'nip' => '198401012010012001',
            'position' => 'Widyaprada Ahli Muda',
            'role' => 'Pegawai',
            'is_active' => 1,
        ]);

        $response = $this->actingAs($employee)->get(route('leaves.create'));
        $response->assertOk();
        $response->assertSee('value="' . $this->kepala->id . '" selected', false);
        $response->assertSee('penanda tangan Poin VII otomatis Kepala');
    }
}
