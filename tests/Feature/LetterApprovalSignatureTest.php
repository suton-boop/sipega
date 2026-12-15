<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\User;
use App\Support\LetterPdfAssets;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LetterApprovalSignatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            $this->buildSqliteLetterSchema();
        }
    }

    private function buildSqliteLetterSchema(): void
    {
        Schema::dropIfExists('letter_user');
        Schema::dropIfExists('letters');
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
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('ST');
            $table->string('st_model')->default('model_1');
            $table->string('category')->default('DLN');
            $table->string('number')->nullable();
            $table->string('sk_number')->nullable();
            $table->date('sk_date')->nullable();
            $table->string('title');
            $table->date('date_start')->nullable();
            $table->date('date_end')->nullable();
            $table->string('execution_date_mode')->nullable();
            $table->json('execution_dates_list')->nullable();
            $table->string('activity_date_text')->nullable();
            $table->string('custom_date_text')->nullable();
            $table->string('location')->nullable();
            $table->text('address')->nullable();
            $table->text('basis')->nullable();
            $table->text('purpose')->nullable();
            $table->string('invitation_from')->nullable();
            $table->string('invitation_number')->nullable();
            $table->date('invitation_date')->nullable();
            $table->string('invitation_subject')->nullable();
            $table->string('dipa_source')->nullable();
            $table->boolean('show_keterangan')->default(false);
            $table->boolean('break_closing_paragraph')->default(false);
            $table->string('signatory_name')->nullable();
            $table->string('signatory_nip')->nullable();
            $table->string('signature_date_type')->nullable();
            $table->date('signed_at')->nullable();
            $table->text('justification')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status')->default('Draft');
            $table->string('verification_token', 64)->nullable()->unique();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('letter_id');
            $table->unsignedBigInteger('user_id');
            $table->string('user_nip')->nullable();
            $table->string('user_golongan')->nullable();
            $table->string('user_position')->nullable();
            $table->text('report_text')->nullable();
            $table->string('report_photo_1')->nullable();
            $table->string('report_photo_2')->nullable();
            $table->string('report_status')->nullable();
            $table->string('custom_role')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('city_destination')->nullable();
            $table->string('venue')->nullable();
            $table->string('execution_dates')->nullable();
            $table->json('execution_dates_list')->nullable();
            $table->string('person_in_charge')->nullable();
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

    private function createDraftLetter(User $creator, User $participant, array $overrides = []): Letter
    {
        $letter = Letter::create(array_merge([
            'type' => 'ST',
            'st_model' => 'model_1',
            'category' => 'DLN',
            'number' => null,
            'title' => 'Pengimbasan Digitalisasi Pembelajaran',
            'date_start' => '2026-12-20',
            'date_end' => '2026-12-21',
            'location' => 'SDN 016 Sungai Pinang',
            'signatory_name' => 'Dr. Jarwoko, M. Pd',
            'signatory_nip' => '197003191997031001',
            'status' => 'Draft',
            'created_by' => $creator->id,
        ], $overrides));

        $letter->users()->attach($participant->id, [
            'user_nip' => $participant->nip,
            'user_golongan' => $participant->golongan,
            'user_position' => $participant->position,
            'custom_role' => 'Narasumber',
        ]);

        return $letter->fresh(['users', 'creator']);
    }

    public function test_kasubag_can_approve_with_auto_number_mode(): void
    {
        $kasubag = $this->createUser('Kasubag', ['nip' => '197501012000031001']);
        $pegawai = $this->createUser('Pegawai', ['nip' => '198801012015031002']);
        $letter = $this->createDraftLetter($kasubag, $pegawai);

        $response = $this->actingAs($kasubag)->post(route('letters.approve', $letter->id), [
            'number_mode' => 'auto',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $letter->refresh();
        $this->assertSame('Approved', $letter->status);
        $this->assertMatchesRegularExpression('/^\d{4}\/C6\.24\/DM\.00\.02\/\d{4}$/', $letter->number);
        $this->assertNotEmpty($letter->verification_token);
        $this->assertSame($kasubag->id, $letter->approved_by);
        $this->assertNotNull($letter->approved_at);
    }

    public function test_kasubag_can_approve_with_manual_number_and_requires_non_empty_manual_input(): void
    {
        $kasubag = $this->createUser('Kasubag', ['nip' => '197501012000031003']);
        $pegawai = $this->createUser('Pegawai', ['nip' => '198801012015031004']);
        $letter = $this->createDraftLetter($kasubag, $pegawai);

        // Blank manual number is rejected
        $failResp = $this->actingAs($kasubag)->post(route('letters.approve', $letter->id), [
            'number_mode' => 'manual',
            'number' => '   ',
        ]);
        $failResp->assertRedirect();
        $failResp->assertSessionHas('error');
        $this->assertSame('Draft', $letter->fresh()->status);

        // Valid manual number succeeds
        $okResp = $this->actingAs($kasubag)->post(route('letters.approve', $letter->id), [
            'number_mode' => 'manual',
            'number' => '1782/C6.24/DM.00.02/2026',
        ]);
        $okResp->assertRedirect();
        $okResp->assertSessionHas('success');

        $letter->refresh();
        $this->assertSame('Approved', $letter->status);
        $this->assertSame('1782/C6.24/DM.00.02/2026', $letter->number);
        $this->assertNotEmpty($letter->verification_token);
    }

    public function test_public_verification_route_and_unapprove_flow(): void
    {
        $kasubag = $this->createUser('Kasubag', ['nip' => '197501012000031005']);
        $pegawai = $this->createUser('Pegawai', ['name' => 'Sutono, S.Kom.', 'nip' => '198109282002121005']);
        $letter = $this->createDraftLetter($kasubag, $pegawai);

        $this->actingAs($kasubag)->post(route('letters.approve', $letter->id), [
            'number_mode' => 'manual',
            'number' => '1782/C6.24/DM.00.02/2026',
        ]);

        $letter->refresh();
        $token = $letter->verification_token;

        // Public access without auth should succeed and show verified ST details
        auth()->logout();
        $validResp = $this->get(route('letters.verify_public', $token));
        $validResp->assertOk();
        $validResp->assertSee('SURAT TUGAS TERVERIFIKASI');
        $validResp->assertSee('1782/C6.24/DM.00.02/2026');
        $validResp->assertSee('Sutono, S.Kom.');

        // Invalid token shows invalid document state
        $badResp = $this->get(route('letters.verify_public', 'nonexistent-token-xyz'));
        $badResp->assertOk();
        $badResp->assertSee('DOKUMEN TIDAK VALID');

        // Unapproving reverts status to Draft and invalidates public verification page
        $this->actingAs($kasubag)->post(route('letters.unapprove', $letter->id))->assertRedirect();
        $letter->refresh();
        $this->assertSame('Draft', $letter->status);
        $this->assertNull($letter->approved_by);
        $this->assertNull($letter->approved_at);

        auth()->logout();
        $revokedResp = $this->get(route('letters.verify_public', $token));
        $revokedResp->assertOk();
        $revokedResp->assertSee('DOKUMEN TIDAK VALID');
    }

    public function test_pegawai_cannot_approve_or_unapprove_letter(): void
    {
        $pegawai = $this->createUser('Pegawai', ['nip' => '198801012015031006']);
        $letter = $this->createDraftLetter($pegawai, $pegawai);

        $this->actingAs($pegawai)
            ->post(route('letters.approve', $letter->id), ['number_mode' => 'auto'])
            ->assertForbidden();

        $this->actingAs($pegawai)
            ->post(route('letters.unapprove', $letter->id))
            ->assertForbidden();
    }

    public function test_pdf_view_embeds_signature_stamp_and_qr_only_when_approved(): void
    {
        $kasubag = $this->createUser('Kasubag', ['nip' => '197501012000031007']);
        $pegawai = $this->createUser('Pegawai', ['nip' => '198109282002121008']);
        $letter = $this->createDraftLetter($kasubag, $pegawai);

        // Draft HTML must not include signature, stamp, or QR
        $draftHtml = view('admin.letters.pdf', [
            'letter' => $letter,
            'ttdBase64' => '',
            'stempelBase64' => '',
            'qrBase64' => '',
        ])->render();
        $this->assertStringNotContainsString('alt="Stempel Lembaga"', $draftHtml);
        $this->assertStringNotContainsString('alt="Tanda Tangan Kepala"', $draftHtml);
        $this->assertStringNotContainsString('alt="QR Verifikasi ST"', $draftHtml);
        $this->assertStringNotContainsString('SCAN HERE', $draftHtml);

        // Approved HTML includes transparent signature, stamp, and QR verification block
        $this->actingAs($kasubag)->post(route('letters.approve', $letter->id), [
            'number_mode' => 'manual',
            'number' => '1782/C6.24/DM.00.02/2026',
        ]);
        $letter->refresh();

        $ttdBase64 = LetterPdfAssets::toTransparentPngDataUri(public_path('images/ttd kepala.png'), 215);
        $stempelBase64 = LetterPdfAssets::toTransparentPngDataUri(public_path('images/stempel lembaga.jpg'), 200, true);
        $qrBase64 = LetterPdfAssets::makeQrDataUri(route('letters.verify_public', $letter->verification_token), 92);

        $this->assertStringStartsWith('data:image/png;base64,', $ttdBase64);
        $this->assertStringStartsWith('data:image/png;base64,', $stempelBase64);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrBase64);

        $approvedHtml = view('admin.letters.pdf', compact('letter', 'ttdBase64', 'stempelBase64', 'qrBase64'))->render();
        $this->assertStringContainsString('alt="Stempel Lembaga"', $approvedHtml);
        $this->assertStringContainsString('alt="Tanda Tangan Kepala"', $approvedHtml);
        $this->assertStringContainsString('alt="QR Verifikasi ST"', $approvedHtml);
        $this->assertStringContainsString('SCAN HERE', $approvedHtml);
        $this->assertStringNotContainsString('Verifikasi Dokumen Resmi', $approvedHtml);
    }
}
