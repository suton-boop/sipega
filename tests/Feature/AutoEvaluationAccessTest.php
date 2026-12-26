<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoEvaluationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasubag_can_access_and_toggle_auto_evaluation(): void
    {
        $kasubag = User::factory()->create([
            'role' => 'Kasubag',
            'email_verified_at' => now(),
        ]);

        $pegawai = User::factory()->create([
            'role' => 'Pegawai',
            'email_verified_at' => now(),
        ]);

        // Pegawai tetap ditolak (403)
        $this->actingAs($pegawai)->get(route('pimpinan.auto_evaluation.index'))->assertForbidden();

        // Menu muncul di navigasi untuk Kasubag
        $this->actingAs($kasubag)->get(route('pimpinan.auto_evaluation.index'))
            ->assertOk()
            ->assertSee('LEVEL PIMPINAN &amp; KASUBAG', false)
            ->assertSee(route('pimpinan.auto_evaluation.index'));

        // Kasubag bisa mengaktifkan (ON)
        $this->actingAs($kasubag)->post(route('pimpinan.auto_evaluation.update'), [
            'enabled' => '1',
            'score' => 92,
            'time' => '24:00',
            'scope' => 'all_unrated',
            'feedback' => 'Penilaian otomatis saat Kasubag sibuk.',
            'auto_realization' => '1',
        ])->assertRedirect();

        $this->assertSame('1', Setting::get('auto_evaluate_enabled'));
        $this->assertSame('92', Setting::get('auto_evaluate_score'));

        // Kasubag bisa menonaktifkan (OFF)
        $this->actingAs($kasubag)->post(route('pimpinan.auto_evaluation.update'), [
            'score' => 92,
            'time' => '24:00',
            'scope' => 'all_unrated',
            'feedback' => 'Penilaian otomatis saat Kasubag sibuk.',
        ])->assertRedirect();

        $this->assertSame('0', Setting::get('auto_evaluate_enabled'));
    }
}
