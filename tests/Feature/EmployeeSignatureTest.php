<?php

namespace Tests\Feature;

use App\Models\DailyAgenda;
use App\Models\DailyAgendaItem;
use App\Models\LeaveRequest;
use App\Models\TravelReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_upload_and_remove_signature_in_profile(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'Pegawai',
            'email_verified_at' => now(),
        ]);

        $png = UploadedFile::fake()->image('ttd.png', 200, 80);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'signature_image' => $png,
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotNull($user->signature_path);
        Storage::disk('public')->assertExists($user->signature_path);
        $this->assertStringContainsString('storage/' . $user->signature_path, (string) $user->signature_url);

        $oldPath = $user->signature_path;

        // Hapus TTD
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'remove_signature' => '1',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNull($user->signature_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_travel_report_can_use_profile_signature_via_checkbox(): void
    {
        Storage::fake('public');

        $png = UploadedFile::fake()->image('ttd-profil.png', 200, 80);
        $sigPath = $png->store('signatures', 'public');

        $user = User::factory()->create([
            'role' => 'Pegawai',
            'signature_path' => $sigPath,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('travel-reports.create'))
            ->assertOk()
            ->assertSee('Pakai Tanda Tangan dari Profil')
            ->assertSee('name="use_profile_signature"', false);

        $this->actingAs($user)->post(route('travel-reports.store'), [
            'employee_name' => $user->name,
            'employee_nip' => '199001012020121001',
            'employee_position' => 'Analis',
            'st_number' => 'ST-TTD-001',
            'activity_name' => 'Koordinasi Mutu',
            'location' => 'Samarinda',
            'description' => 'Pelaksanaan kegiatan selesai.',
            'use_profile_signature' => '1',
        ])->assertRedirect();

        $report = TravelReport::where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($report->signature_image);
        $this->assertNotSame($sigPath, $report->signature_image);
        Storage::disk('public')->assertExists($report->signature_image);

        // Pastikan PDF Laporan Perjadin sukses dirender dengan TTD profil
        $trPdf = $this->actingAs($user)->get(route('travel-reports.pdf', $report->id));
        $trPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $trPdf->headers->get('content-type'));
    }

    public function test_leave_request_and_evidence_can_use_profile_signature_via_checkbox(): void
    {
        Storage::fake('public');

        $png = UploadedFile::fake()->image('ttd-cuti.png', 200, 80);
        $sigPath = $png->store('signatures', 'public');

        $user = User::factory()->create([
            'role' => 'Pegawai',
            'nip' => '199001012020121009',
            'tmt_cpns_pppk' => '2018-01-01',
            'signature_path' => $sigPath,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('leaves.create'))
            ->assertOk()
            ->assertSee('Pakai Tanda Tangan Pemohon dari Profil')
            ->assertSee('name="use_profile_signature"', false);

        $this->actingAs($user)->post(route('leaves.store'), [
            'leave_type' => 'cuti_tahunan',
            'duration_amount' => 1,
            'duration_unit' => 'hari',
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-22',
            'reason' => 'Urusan keluarga',
            'leave_address' => 'Samarinda',
            'phone_number' => '08123456789',
            'use_profile_signature' => '1',
        ])->assertRedirect();

        $leave = LeaveRequest::where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($leave->signature_applicant);
        Storage::disk('public')->assertExists($leave->signature_applicant);

        // Pastikan lembar print cuti menampilkan data URI TTD pemohon
        $this->actingAs($user)->get(route('leaves.print', $leave->id))
            ->assertOk()
            ->assertSee('data:image/png;base64,', false);

        DailyAgenda::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'activity_plan' => 'Rencana Kerja',
            'status' => 'Submitted',
        ]);

        $this->actingAs($user)->get(route('evidence.index', ['date' => '2026-12-16']))
            ->assertOk()
            ->assertSee('Pakai TTD Profil')
            ->assertSee('name="use_signature"', false);

        $pdfRes = $this->actingAs($user)->get(route('evidence.download', [
            'date' => '2026-12-16',
            'use_signature' => '1',
        ]));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }

    public function test_activity_evidence_pdf_replaces_verification_badge_with_qr_code(): void
    {
        $user = User::factory()->create([
            'role' => 'Pegawai',
            'nip' => '199001012020121010',
        ]);

        $agenda = DailyAgenda::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'activity_plan' => 'Rencana Uji QR',
            'status' => 'Submitted',
        ]);

        $item = DailyAgendaItem::create([
            'daily_agenda_id' => $agenda->id,
            'plan_description' => 'Penyusunan Bukti Dukung QR',
            'status' => 'completed',
        ]);

        $html = view('pdf.activity_evidence', [
            'item' => $item,
            'user' => $user,
            'date' => '2026-12-16',
            'photoBase64s' => [],
            'photoBase64' => null,
            'attachments' => collect(),
        ])->render();

        $this->assertStringContainsString('alt="Barcode PDF417 Verifikasi Bukti e-Kinerja"', $html);
        $this->assertStringNotContainsString('SCAN HERE', $html);
        $this->assertStringNotContainsString('VERIFIKASI SISTEM ELEKTRONIK SIPEGA', $html);
    }

    public function test_employee_can_upload_signature_from_agenda_and_embed_in_activity_evidence_pdf(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'role' => 'Pegawai',
            'nip' => '199001012020121011',
            'email_verified_at' => now(),
        ]);

        $png = UploadedFile::fake()->image('ttd-agenda.png', 200, 80);

        $this->actingAs($user)->post(route('agenda.signature.update'), [
            'signature_image' => $png,
        ])->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->signature_path);
        Storage::disk('public')->assertExists($user->signature_path);

        $agenda = DailyAgenda::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'activity_plan' => 'Rencana Uji TTD',
            'status' => 'Submitted',
        ]);

        $item = DailyAgendaItem::create([
            'daily_agenda_id' => $agenda->id,
            'plan_description' => 'Bukti Dukung dengan TTD',
            'status' => 'completed',
        ]);

        $html = view('pdf.activity_evidence', [
            'item' => $item,
            'user' => $user,
            'date' => '2026-12-16',
            'photoBase64s' => [],
            'photoBase64' => null,
            'attachments' => collect(),
            'signatureBase64' => $user->getSignatureDataUri(),
        ])->render();

        $this->assertStringContainsString('alt="Tanda Tangan ' . $user->name . '"', $html);
        $this->assertStringContainsString('alt="Barcode PDF417 Verifikasi Bukti e-Kinerja"', $html);
    }
}
