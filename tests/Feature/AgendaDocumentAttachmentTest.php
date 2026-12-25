<?php

namespace Tests\Feature;

use App\Models\DailyAgenda;
use App\Models\DailyAgendaAttachment;
use App\Models\DailyAgendaItem;
use App\Models\User;
use App\Support\AgendaDocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Tests\TestCase;

class AgendaDocumentAttachmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            $this->buildSqliteAgendaSchema();
        }
    }

    private function buildSqliteAgendaSchema(): void
    {
        Schema::dropIfExists('daily_agenda_attachments');
        Schema::dropIfExists('daily_agenda_items');
        Schema::dropIfExists('daily_agendas');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('nip')->nullable();
            $table->string('position')->nullable();
            $table->string('golongan')->nullable();
            $table->string('role')->default('Pegawai');
            $table->string('drive_folder_link')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_agendas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->text('activity_plan')->nullable();
            $table->text('activity_realization')->nullable();
            $table->string('proof_file_path')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('realization_submitted_at')->nullable();
            $table->string('status')->default('Submitted');
            $table->timestamps();
        });

        Schema::create('daily_agenda_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('daily_agenda_id');
            $table->text('plan_description');
            $table->string('status')->default('pending');
            $table->text('realization_notes')->nullable();
            $table->string('proof_file_path')->nullable();
            $table->text('proof_text')->nullable();
            $table->string('workflow_phase')->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->text('improvement_plan')->nullable();
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->text('rhk_text')->nullable();
            $table->string('drive_link')->nullable();
            $table->string('drive_file_id')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_agenda_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('daily_agenda_item_id');
            $table->unsignedBigInteger('user_id');
            $table->string('attachment_type', 16)->default('file');
            $table->string('original_name');
            $table->string('stored_path')->nullable();
            $table->text('external_url')->nullable();
            $table->string('extension', 16);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('merge_into_pdf')->default(false);
            $table->string('merge_status', 32)->default('separate');
            $table->string('merge_note', 255)->nullable();
            $table->timestamps();
        });
    }

    private function createUser(string $role = 'Pegawai', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'nip' => '198109282002121005',
            'position' => 'Widyaprada Ahli Pertama',
            'golongan' => 'Penata Muda Tingkat I, III/b',
        ], $overrides));
    }

    private function makeValidPdfUpload(string $name = 'laporan.pdf', bool $withTteMarker = false): UploadedFile
    {
        $bytes = Pdf::loadHTML('<html><body><h1>Lampiran Pendukung</h1><p>Isi dokumen resmi.</p></body></html>')->output();
        if ($withTteMarker) {
            $bytes .= "\n% /Type /Sig /ByteRange [0 100 200 300]\n";
        }
        $tmp = tempnam(sys_get_temp_dir(), 'pdf_');
        file_put_contents($tmp, $bytes);

        return new UploadedFile($tmp, $name, 'application/pdf', null, true);
    }

    private function makeOfficeZipUpload(string $ext, bool $withMacro = false): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ooxml_');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types></Types>');
        if ($ext === 'docx') {
            $zip->addFromString('word/document.xml', '<w:document/>');
            if ($withMacro) {
                $zip->addFromString('word/vbaProject.bin', 'FAKE_MACRO');
            }
        } else {
            $zip->addFromString('xl/workbook.xml', '<workbook/>');
            if ($withMacro) {
                $zip->addFromString('xl/vbaProject.bin', 'FAKE_MACRO');
            }
        }
        $zip->close();

        $mime = $ext === 'docx'
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return new UploadedFile($tmp, "rekap.{$ext}", $mime, null, true);
    }

    public function test_upload_separate_and_merged_pdf_with_download_authorization(): void
    {
        Storage::fake('local');

        $pegawai = $this->createUser('Pegawai', ['nip' => '198109282002121005']);
        $otherPegawai = $this->createUser('Pegawai', ['nip' => '198801012015031009']);
        $kasubag = $this->createUser('Kasubag', ['nip' => '197501012000031001']);

        // 1. Upload 1 PDF digabung + 1 DOCX terpisah
        $pdfUpload = $this->makeValidPdfUpload('surat_undangan.pdf');
        $docxUpload = $this->makeOfficeZipUpload('docx');

        $resp = $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Rapat Koordinasi Digitalisasi Pendidikan',
            'realization_notes' => 'Tersusunnya notulen rapat dan daftar hadir.',
            'merge_pdf_attachments' => '1',
            'document_files' => [$pdfUpload, $docxUpload],
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHasNoErrors();

        $item = DailyAgendaItem::with('attachments')->firstOrFail();
        $this->assertCount(2, $item->attachments);

        $pdfAtt = $item->attachments->firstWhere('extension', 'pdf');
        $docxAtt = $item->attachments->firstWhere('extension', 'docx');

        $this->assertTrue(Storage::disk('local')->exists($pdfAtt->stored_path));
        $this->assertTrue(Storage::disk('local')->exists($docxAtt->stored_path));
        $this->assertSame('merged', $pdfAtt->merge_status);
        $this->assertSame('separate', $docxAtt->merge_status);

        // Verify base PDF contains >= 2 pages (original description page + merged attachment page)
        $mergedPdfPath = storage_path('app/public/' . $item->proof_file_path);
        $this->assertFileExists($mergedPdfPath);
        $fpdi = new Fpdi();
        $pageCount = $fpdi->setSourceFile($mergedPdfPath);
        $this->assertGreaterThanOrEqual(2, $pageCount);

        // Owner & Kasubag can download; unrelated Pegawai gets 403
        $this->actingAs($pegawai)
            ->get(route('agenda.attachments.download', $docxAtt->id))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($kasubag)
            ->get(route('agenda.attachments.download', $pdfAtt->id))
            ->assertOk();

        $this->actingAs($otherPegawai)
            ->get(route('agenda.attachments.download', $pdfAtt->id))
            ->assertForbidden();

        // Owner can delete an attachment and clean up physical private file
        $storedDocxPath = $docxAtt->stored_path;
        $this->actingAs($pegawai)
            ->delete(route('agenda.attachments.destroy', $docxAtt->id))
            ->assertRedirect();
        $this->assertFalse(Storage::disk('local')->exists($storedDocxPath));
        $this->assertDatabaseMissing('daily_agenda_attachments', ['id' => $docxAtt->id]);

        @unlink($mergedPdfPath);
    }

    public function test_signed_tte_pdf_falls_back_to_separate_safely(): void
    {
        Storage::fake('local');

        $pegawai = $this->createUser('Pegawai');
        $ttePdf = $this->makeValidPdfUpload('sk_tte_resmi.pdf', true);

        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Pelaksanaan Pendampingan Kurikulum',
            'realization_notes' => 'Dilaksanakan sesuai surat tugas bertanda tangan elektronik.',
            'merge_pdf_attachments' => '1',
            'document_files' => [$ttePdf],
        ])->assertSessionHasNoErrors();

        $item = DailyAgendaItem::with('attachments')->firstOrFail();
        $att = $item->attachments->first();
        $this->assertSame('fallback_separate', $att->merge_status);
        $this->assertStringContainsString('TTE', (string) $att->merge_note);
        $this->assertTrue(Storage::disk('local')->exists($att->stored_path));

        @unlink(storage_path('app/public/' . $item->proof_file_path));
    }

    public function test_security_rejects_fake_pdf_macro_office_and_exceeding_quota(): void
    {
        Storage::fake('local');

        $pegawai = $this->createUser('Pegawai');

        // 1. PHP shell disguised as .pdf
        $fakePdfTmp = tempnam(sys_get_temp_dir(), 'fake_');
        file_put_contents($fakePdfTmp, '<?php echo "hacked"; ?>');
        $fakePdf = new UploadedFile($fakePdfTmp, 'shell.pdf', 'application/pdf', null, true);

        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Uji Keamanan Upload',
            'document_files' => [$fakePdf],
        ])->assertSessionHasErrors('document_files');
        $this->assertSame(0, DailyAgendaAttachment::count());

        // 2. DOCX carrying hidden VBA macro (vbaProject.bin)
        $macroDocx = $this->makeOfficeZipUpload('docx', true);
        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Uji Keamanan Macro Office',
            'document_files' => [$macroDocx],
        ])->assertSessionHasErrors('document_files');
        $this->assertSame(0, DailyAgendaAttachment::count());

        // 3. Quota max 3 documents per item
        $docs = [
            $this->makeValidPdfUpload('doc1.pdf'),
            $this->makeValidPdfUpload('doc2.pdf'),
            $this->makeOfficeZipUpload('xlsx'),
            $this->makeOfficeZipUpload('docx'),
        ];
        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Uji Batas Jumlah Berkas',
            'document_files' => $docs,
        ])->assertSessionHasErrors('document_files');
        $this->assertSame(0, DailyAgendaAttachment::count());
    }

    public function test_link_attachment_as_alternative_and_security_validation(): void
    {
        $pegawai = $this->createUser('Pegawai');

        // 1. Tolak protokol berbahaya (javascript:)
        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Uji Keamanan Link Berbahaya',
            'attachment_links' => [
                ['url' => 'javascript:alert(1)', 'label' => 'Bahaya'],
            ],
        ])->assertSessionHasErrors('attachment_links');
        $this->assertSame(0, DailyAgendaAttachment::count());

        // 2. Simpan lampiran link yang valid
        $this->actingAs($pegawai)->post(route('agenda.quick_add'), [
            'date' => '2026-12-15',
            'plan_description' => 'Koordinasi Penyusunan Modul',
            'realization_notes' => 'Draft modul tersimpan di Google Drive.',
            'attachment_links' => [
                ['url' => 'https://drive.google.com/file/d/abc123/view', 'label' => 'Draft Modul'],
                ['url' => 'https://docs.google.com/document/d/xyz789/edit', 'label' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $item = DailyAgendaItem::with('attachments')->firstOrFail();
        $this->assertCount(2, $item->attachments);

        $firstLink = $item->attachments->firstWhere('original_name', 'Draft Modul');
        $this->assertNotNull($firstLink);
        $this->assertTrue($firstLink->isLink());
        $this->assertSame('https://drive.google.com/file/d/abc123/view', $firstLink->external_url);
        $this->assertSame('Tautan', $firstLink->human_size);
        $this->assertNull($firstLink->stored_path);

        // Route download/preview mengarahkan aman ke tautan eksternal
        $this->actingAs($pegawai)
            ->get(route('agenda.attachments.download', $firstLink->id))
            ->assertRedirect('https://drive.google.com/file/d/abc123/view');

        // Toggle merge ditolak untuk lampiran link
        $this->actingAs($pegawai)
            ->post(route('agenda.attachments.toggle_merge', $firstLink->id))
            ->assertSessionHas('error');

        // Hapus tautan tanpa error storage
        $this->actingAs($pegawai)
            ->delete(route('agenda.attachments.destroy', $firstLink->id))
            ->assertRedirect();
        $this->assertDatabaseMissing('daily_agenda_attachments', ['id' => $firstLink->id]);

        @unlink(storage_path('app/public/' . $item->proof_file_path));
    }
}
