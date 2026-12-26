<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SpecialLetterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'sqlite') {
            $this->buildSqliteSchema();
        }
    }

    private function buildSqliteSchema(): void
    {
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('assignment_letter_user');
        Schema::dropIfExists('assignment_letters');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('letter_external_participants');
        Schema::dropIfExists('external_partners');
        Schema::dropIfExists('letter_user');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('user_rhks');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('users');

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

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
            $table->string('photo')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('user_rhks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title')->nullable();
            $table->string('classification')->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('ST');
            $table->boolean('is_special')->default(false)->index();
            $table->string('st_model')->default('model_1');
            $table->string('category')->default('DLK');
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
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('external_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nip')->nullable();
            $table->string('golongan')->nullable();
            $table->string('position')->nullable();
            $table->string('institution')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_external_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('letter_id');
            $table->unsignedBigInteger('external_partner_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('name');
            $table->string('nip')->nullable();
            $table->string('golongan')->nullable();
            $table->string('position')->nullable();
            $table->string('institution')->nullable();
            $table->string('custom_role')->nullable();
            $table->string('keterangan')->nullable();
            $table->string('city_destination')->nullable();
            $table->text('venue')->nullable();
            $table->string('execution_dates')->nullable();
            $table->json('execution_dates_list')->nullable();
            $table->string('person_in_charge')->nullable();
            $table->timestamps();
        });

        Schema::create('assignment_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number')->nullable();
            $table->string('title');
            $table->date('date');
            $table->date('end_date')->nullable();
            $table->boolean('is_private')->default(false);
            $table->timestamps();
        });

        Schema::create('assignment_letter_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_letter_id');
            $table->unsignedBigInteger('user_id');
        });

        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->integer('tl_minutes')->default(0);
            $table->integer('psw_minutes')->default(0);
            $table->string('status')->nullable();
            $table->text('notes')->nullable();
            $table->string('proof_file_path')->nullable();
            $table->string('approval_status')->default('None');
            $table->string('source')->default('Manual');
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('type');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    private function createUser(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'email_verified_at' => now(),
            'nip' => '19810928200212' . random_int(1000, 9999),
            'position' => $role === 'Kasubag' ? 'Kasubag Umum' : 'Widyaprada Ahli Pertama',
            'golongan' => 'Penata Tingkat I, III/d',
        ], $overrides));
    }

    public function test_special_letter_menu_is_only_visible_to_kasubag(): void
    {
        $kasubag = $this->createUser('Kasubag');
        $admin = $this->createUser('Admin');
        $pimpinan = $this->createUser('Pimpinan');
        $operator = $this->createUser('Operator');
        $pegawai = $this->createUser('Pegawai');

        $this->actingAs($kasubag)->get(route('special-letters.index'))
            ->assertOk()
            ->assertSee('Surat Khusus')
            ->assertSee(route('special-letters.create'));

        foreach ([$admin, $pimpinan, $operator, $pegawai] as $user) {
            $this->actingAs($user)->get(route('letters.index'))
                ->assertOk()
                ->assertDontSee(route('special-letters.index'));
        }
    }

    public function test_non_kasubag_roles_are_forbidden_from_special_letter_routes(): void
    {
        $kasubag = $this->createUser('Kasubag');
        $pegawai = $this->createUser('Pegawai');
        $special = Letter::create([
            'type' => 'ST',
            'is_special' => true,
            'st_model' => 'model_1',
            'category' => 'DLK',
            'title' => 'Tugas Khusus Rahasia',
            'date_start' => '2026-12-28',
            'date_end' => '2026-12-28',
            'location' => 'Samarinda',
            'status' => 'Draft',
            'created_by' => $kasubag->id,
        ]);

        foreach (['Admin', 'Pimpinan', 'Operator', 'Pegawai'] as $role) {
            $user = $this->createUser($role);

            $this->actingAs($user)->get(route('special-letters.index'))->assertForbidden();
            $this->actingAs($user)->get(route('special-letters.create'))->assertForbidden();
            $this->actingAs($user)->get(route('special-letters.show', $special->id))->assertForbidden();
            $this->actingAs($user)->post(route('special-letters.store'), [
                'st_model' => 'model_1',
                'category' => 'DLK',
                'title' => 'Percobaan Tidak Sah',
                'execution_date_mode' => 'range',
                'date_start' => '2026-12-28',
                'location' => 'Samarinda',
                'participants' => [['type' => 'internal', 'user_id' => $pegawai->id]],
            ])->assertForbidden();
            $this->actingAs($user)->post(route('special-letters.approve', $special->id), ['number_mode' => 'auto'])->assertForbidden();
            $this->actingAs($user)->delete(route('special-letters.destroy', $special->id))->assertForbidden();
        }
    }

    public function test_kasubag_can_create_special_letter_with_same_models_and_employee_gets_dl_status(): void
    {
        $kasubag = $this->createUser('Kasubag');
        $pegawai = $this->createUser('Pegawai', ['name' => 'Budi Santoso']);

        // 1. Create view displays all 5 models identical to Surat Tugas
        $this->actingAs($kasubag)->get(route('special-letters.create'))
            ->assertOk()
            ->assertSee('MODEL 1')
            ->assertSee('MODEL 2')
            ->assertSee('MODEL 3')
            ->assertSee('MODEL 4')
            ->assertSee('MODEL 5')
            ->assertSee(route('special-letters.store'))
            ->assertSee(route('special-letters.check_conflicts'));

        // 2. Store directly as Approved (Model 2)
        $this->actingAs($kasubag)->post(route('special-letters.store'), [
            'st_model' => 'model_2',
            'category' => 'DLK',
            'title' => 'Koordinasi Khusus Kasubag Rahasia',
            'execution_date_mode' => 'range',
            'date_start' => '2026-12-22',
            'date_end' => '2026-12-23',
            'location' => 'Balikpapan',
            'action_type' => 'approve',
            'participants' => [
                [
                    'type' => 'internal',
                    'user_id' => $pegawai->id,
                    'nip' => $pegawai->nip,
                    'golongan' => $pegawai->golongan,
                    'position' => $pegawai->position,
                    'custom_role' => 'Petugas',
                ],
            ],
        ])->assertRedirect(route('special-letters.index'))
          ->assertSessionHasNoErrors();

        $letter = Letter::special()->with('users')->firstOrFail();
        $this->assertTrue($letter->is_special);
        $this->assertSame('Approved', $letter->status);
        $this->assertSame('model_2', $letter->st_model);
        $this->assertNotEmpty($letter->verification_token);

        // 3. Employee attendance_logs MUST have status DL with generic note (no title/number leak)
        foreach (['2026-12-22', '2026-12-23'] as $d) {
            $log = AttendanceLog::where('user_id', $pegawai->id)->whereDate('date', $d)->first();
            $this->assertNotNull($log, "Expected DL attendance log on {$d}");
            $this->assertSame('DL', $log->status);
            $this->assertSame('ST', $log->source);
            $this->assertSame('Dinas Luar (DL)', $log->notes);
            $this->assertSame(0, $log->tl_minutes);
            $this->assertSame(0, $log->psw_minutes);
        }

        // 4. Attendance recap shows Tugas Luar (ST) / DL for those days
        $recap = app(\App\Http\Controllers\AttendanceController::class)->buildRecapData($pegawai, '2026-12');
        $byDate = collect($recap['recapData'])->keyBy('date');
        $this->assertSame('Tugas Luar (ST)', $byDate->get('2026-12-22')['status']);
        $this->assertSame('Tugas Luar (ST)', $byDate->get('2026-12-23')['status']);

        // 5. Special letter is completely isolated from regular /letters routes
        $this->actingAs($kasubag)->get(route('letters.index'))
            ->assertOk()
            ->assertDontSee('Koordinasi Khusus Kasubag Rahasia');
        $this->actingAs($kasubag)->get(route('letters.show', $letter->id))->assertNotFound();

        $admin = $this->createUser('Admin');
        $this->actingAs($admin)->get(route('letters.index'))
            ->assertOk()
            ->assertDontSee('Koordinasi Khusus Kasubag Rahasia');
        $this->actingAs($admin)->get(route('letters.show', $letter->id))->assertNotFound();

        // 6. Conflict check detects busy status but masks special letter details for non-Kasubag
        $adminConflictResp = $this->actingAs($admin)->getJson(route('letters.check_conflicts', [
            'execution_date_mode' => 'range',
            'date_start' => '2026-12-22',
            'date_end' => '2026-12-22',
        ]))->assertOk();
        $conflict = $adminConflictResp->json('conflicts.' . $pegawai->id);
        $this->assertNotNull($conflict);
        $this->assertSame('Dinas Luar (DL)', $conflict['title']);
        $this->assertSame('-', $conflict['letter_number']);
        $this->assertSame('-', $conflict['location']);

        // 7. Unapproving cleans up auto-created DL attendance logs
        $this->actingAs($kasubag)->post(route('special-letters.unapprove', $letter->id))
            ->assertRedirect();
        $this->assertSame('Draft', $letter->fresh()->status);
        $this->assertSame(0, AttendanceLog::where('user_id', $pegawai->id)->whereDate('date', '2026-12-22')->count());
        $this->assertSame(0, AttendanceLog::where('user_id', $pegawai->id)->whereDate('date', '2026-12-23')->count());

        // 8. Re-approving restores DL attendance logs
        $this->actingAs($kasubag)->post(route('special-letters.approve', $letter->id), [
            'number_mode' => 'manual',
            'number' => '9999/C6.24/DM.00.02/2026',
        ])->assertRedirect();
        $this->assertSame('DL', AttendanceLog::where('user_id', $pegawai->id)->whereDate('date', '2026-12-22')->value('status'));
        $this->assertSame('DL', AttendanceLog::where('user_id', $pegawai->id)->whereDate('date', '2026-12-23')->value('status'));
    }
}
