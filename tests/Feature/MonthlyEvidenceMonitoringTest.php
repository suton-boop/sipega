<?php

namespace Tests\Feature;

use App\Models\DailyAgenda;
use App\Models\DailyAgendaAttachment;
use App\Models\DailyAgendaItem;
use App\Models\Letter;
use App\Models\Setting;
use App\Models\TravelReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MonthlyEvidenceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_submenu_registered_and_accessible_for_pimpinan_and_kepegawaian_only(): void
    {
        $menus = Setting::getMenuDefinitions();
        $this->assertArrayHasKey('submenu_admin_monthly_evidence', $menus['menu_admin']['submenus']);
        $this->assertSame('evidence.monthly', $menus['menu_admin']['submenus']['submenu_admin_monthly_evidence']['route']);

        $pegawai = User::factory()->create(['role' => 'Pegawai', 'email_verified_at' => now()]);
        $pimpinan = User::factory()->create(['role' => 'Pimpinan', 'email_verified_at' => now()]);
        $kepegawaian = User::factory()->create(['role' => 'Kepegawaian', 'email_verified_at' => now()]);
        $operator = User::factory()->create(['role' => 'Operator', 'email_verified_at' => now()]);

        // Pegawai dilarang mengakses monitoring bulanan & tidak melihat menu tersebut
        $this->actingAs($pegawai)->get(route('evidence.monthly'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('evidence.monthly.detail', $pegawai->id))->assertForbidden();
        $this->actingAs($pegawai)->get(route('evidence.monthly.pdf'))->assertForbidden();
        $this->actingAs($pegawai)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('evidence.monthly'));

        // Pimpinan, Kepegawaian, dan Operator melihat submenu dan dapat mengakses halaman
        foreach ([$pimpinan, $kepegawaian, $operator] as $actor) {
            $this->actingAs($actor)->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Monitoring Bukti Fisik Bulanan')
                ->assertSee(route('evidence.monthly'));

            $this->actingAs($actor)->get(route('evidence.monthly'))
                ->assertOk()
                ->assertSee('Monitoring Bukti Fisik Pegawai Bulanan');
        }
    }

    public function test_monthly_monitoring_aggregates_skp_travel_reports_attachments_and_pdf(): void
    {
        Storage::fake('local');

        $pimpinan = User::factory()->create(['role' => 'Pimpinan', 'email_verified_at' => now()]);
        $kepegawaian = User::factory()->create(['role' => 'Kepegawaian', 'email_verified_at' => now()]);

        $empLengkap = User::factory()->create([
            'role' => 'Pegawai',
            'name' => 'Pegawai Bukti Lengkap',
            'gugus_mutu' => 'GM 1 - PAUD & Kesetaraan',
        ]);
        $empKosong = User::factory()->create([
            'role' => 'Pegawai',
            'name' => 'Pegawai Tanpa Bukti',
            'gugus_mutu' => 'GM 2 - Sekolah Dasar (SD)',
        ]);

        $agenda = DailyAgenda::create([
            'user_id' => $empLengkap->id,
            'date' => '2026-12-10',
            'activity_plan' => 'Pendampingan Mutu',
            'activity_realization' => 'Selesai dilaksanakan',
            'submitted_at' => '2026-12-10 08:00:00',
            'realization_submitted_at' => '2026-12-10 16:00:00',
            'leader_rating' => 92,
            'status' => 'Verified',
        ]);

        $item = DailyAgendaItem::create([
            'daily_agenda_id' => $agenda->id,
            'plan_description' => 'Penyusunan Laporan Pendampingan',
            'rhk_text' => 'RHK Pendampingan Sekolah',
            'status' => 'completed',
            'realization_notes' => 'Dokumen selesai disusun',
            'proof_file_path' => 'evidences/bukti-pendampingan.jpg',
            'drive_link' => 'https://drive.google.com/file/d/contoh123/view',
        ]);

        Storage::disk('local')->put('agenda_attachments/sample.pdf', '%PDF-1.4 sample');
        $attachment = DailyAgendaAttachment::create([
            'daily_agenda_item_id' => $item->id,
            'user_id' => $empLengkap->id,
            'original_name' => 'laporan-pendampingan.pdf',
            'stored_path' => 'agenda_attachments/sample.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $st = Letter::create([
            'type' => 'ST',
            'number' => 'ST-MON-001',
            'title' => 'Supervisi Sekolah Binaan',
            'date_start' => '2026-12-11',
            'date_end' => '2026-12-12',
            'location' => 'Balikpapan',
            'status' => 'Approved',
            'created_by' => $pimpinan->id,
        ]);
        $st->users()->attach($empLengkap->id);

        TravelReport::create([
            'user_id' => $empLengkap->id,
            'letter_id' => $st->id,
            'employee_name' => $empLengkap->name,
            'st_number' => 'ST-MON-001',
            'activity_name' => 'Supervisi Sekolah Binaan',
            'start_date' => '2026-12-11',
            'end_date' => '2026-12-12',
            'location' => 'Balikpapan',
            'description' => 'Laporan perjalanan selesai',
            'photos' => [['path' => 'travel_reports/photos/doc1.jpg', 'caption' => 'Dokumentasi']],
            'status' => 'Submitted',
        ]);

        // Filter Lengkap hanya menampilkan empLengkap
        $this->actingAs($pimpinan)->get(route('evidence.monthly', [
            'month' => '2026-12',
            'completeness' => 'lengkap',
        ]))
            ->assertOk()
            ->assertSee('Pegawai Bukti Lengkap')
            ->assertDontSee('Pegawai Tanpa Bukti');

        // Filter Kosong menampilkan empKosong
        $this->actingAs($kepegawaian)->get(route('evidence.monthly', [
            'month' => '2026-12',
            'completeness' => 'kosong',
        ]))
            ->assertOk()
            ->assertSee('Pegawai Tanpa Bukti')
            ->assertDontSee('Pegawai Bukti Lengkap');

        // Halaman Rincian Bukti Pegawai
        $this->actingAs($kepegawaian)->get(route('evidence.monthly.detail', [
            'userId' => $empLengkap->id,
            'month' => '2026-12',
        ]))
            ->assertOk()
            ->assertSee('Penyusunan Laporan Pendampingan')
            ->assertSee('laporan-pendampingan.pdf')
            ->assertSee('Supervisi Sekolah Binaan')
            ->assertSee('Sudah Dilaporkan');

        // Kepegawaian dapat mengunduh / pratinjau lampiran dokumen pegawai
        $this->actingAs($kepegawaian)->get(route('agenda.attachments.download', $attachment->id))
            ->assertOk();

        // Cetak PDF rekap monitoring bulanan
        $pdfRes = $this->actingAs($pimpinan)->get(route('evidence.monthly.pdf', ['month' => '2026-12']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }
}
