<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CalendarImportAndYearTest extends TestCase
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
        Schema::dropIfExists('calendar_events');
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
            $table->boolean('is_special')->default(false);
            $table->string('category')->default('DLK');
            $table->string('number')->nullable();
            $table->string('title');
            $table->date('date_start')->nullable();
            $table->date('date_end')->nullable();
            $table->string('location')->nullable();
            $table->string('status')->default('Draft');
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
            $table->string('person_in_charge')->nullable();
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('type')->default('Working Day');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function test_calendar_page_defaults_to_current_year_and_shows_year_selector_and_import_form(): void
    {
        $admin = User::factory()->create(['role' => 'Admin', 'email_verified_at' => now()]);
        $pegawai = User::factory()->create(['role' => 'Pegawai', 'email_verified_at' => now()]);

        $currentYear = (int) now()->year;
        $nextYear = $currentYear + 1;

        $this->actingAs($admin)->get(route('admin.calendar.index'))
            ->assertOk()
            ->assertSee((string) $currentYear)
            ->assertSee((string) $nextYear)
            ->assertSee('id="calendar_year"', false)
            ->assertSee(route('admin.calendar.import'))
            ->assertSee(route('admin.calendar.template', ['year' => $currentYear]));

        // Pegawai sees year dropdown, NOT the admin import form
        $this->actingAs($pegawai)->get(route('admin.calendar.index', ['year' => 2027, 'month' => 1]))
            ->assertOk()
            ->assertSee('Januari 2027')
            ->assertSee('id="calendar_year"', false)
            ->assertDontSee(route('admin.calendar.import'));
    }

    public function test_calendar_import_upserts_without_duplicates_and_supports_indonesian_aliases(): void
    {
        $admin = User::factory()->create(['role' => 'Admin', 'email_verified_at' => now()]);
        $pegawai = User::factory()->create(['role' => 'Pegawai', 'email_verified_at' => now()]);

        $csv1 = implode("\n", [
            'date,type,description',
            '2027-01-01,Holiday,Tahun Baru 2027 Masehi',
            '17/08/2027,Libur Nasional,HUT RI ke-82',
            '2027-12-26,Cuti Bersama,Cuti Bersama Natal',
            ',Holiday,Baris Kosong Harus Dilewati',
        ]);

        $file1 = UploadedFile::fake()->createWithContent('kalender_2027.csv', $csv1);

        $this->actingAs($pegawai)->post(route('admin.calendar.import'), ['excel_file' => $file1])
            ->assertForbidden();

        $this->actingAs($admin)->post(route('admin.calendar.import'), ['excel_file' => $file1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(3, CalendarEvent::count());
        $this->assertDatabaseHas('calendar_events', ['date' => '2027-01-01', 'type' => 'Holiday', 'description' => 'Tahun Baru 2027 Masehi']);
        $this->assertDatabaseHas('calendar_events', ['date' => '2027-08-17', 'type' => 'Holiday', 'description' => 'HUT RI ke-82']);
        $this->assertDatabaseHas('calendar_events', ['date' => '2027-12-26', 'type' => 'Shared Leave', 'description' => 'Cuti Bersama Natal']);

        // Re-import with updated description must update existing row, NOT duplicate or fail
        $csv2 = implode("\n", [
            'date,type,description',
            '2027-01-01,Holiday,Tahun Baru 2027 (Revisi)',
            '2027-12-25,Holiday,Hari Raya Natal 2027',
        ]);
        $file2 = UploadedFile::fake()->createWithContent('kalender_2027_update.csv', $csv2);

        $this->actingAs($admin)->post(route('admin.calendar.import'), ['excel_file' => $file2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(4, CalendarEvent::count());
        $this->assertDatabaseHas('calendar_events', ['date' => '2027-01-01', 'type' => 'Holiday', 'description' => 'Tahun Baru 2027 (Revisi)']);
        $this->assertDatabaseHas('calendar_events', ['date' => '2027-12-25', 'type' => 'Holiday', 'description' => 'Hari Raya Natal 2027']);

        // Template download returns CSV for requested year
        $resp = $this->actingAs($admin)->get(route('admin.calendar.template', ['year' => 2027]));
        $resp->assertOk();
        $content = $resp->streamedContent();
        $this->assertStringContainsString('date,type,description', $content);
        $this->assertStringContainsString('2027-01-01,Holiday', $content);
        $this->assertStringContainsString('Shared Leave', $content);
    }
}
