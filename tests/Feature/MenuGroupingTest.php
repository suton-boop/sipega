<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuGroupingTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_menu_definitions_match_corrected_grouping(): void
    {
        $menus = Setting::getMenuDefinitions();

        $this->assertSame('01. Home', $menus['menu_home']['label']);
        $this->assertCount(3, $menus['menu_home']['submenus']);
        $this->assertSame(['Dashboard', 'Notifikasi', 'Pengumuman'], array_column($menus['menu_home']['submenus'], 'label'));

        $this->assertSame('02. Arsip', $menus['menu_arsip']['label']);
        $this->assertCount(5, $menus['menu_arsip']['submenus']);
        $this->assertSame(['Arsip Pribadi', 'Arsip Surat', 'Arsip Kepegawaian', 'Arsip Kedinasan', 'Pencarian Arsip'], array_column($menus['menu_arsip']['submenus'], 'label'));

        $this->assertSame('03. Kinerja', $menus['menu_kinerja']['label']);
        $this->assertCount(4, $menus['menu_kinerja']['submenus']);
        $this->assertSame(['Kelola RHK', 'Agenda dan Realisasi', 'Bukti Fisik SKP', 'Agenda Individu'], array_column($menus['menu_kinerja']['submenus'], 'label'));

        $this->assertSame('04. Presensi', $menus['menu_presensi']['label']);
        $this->assertCount(4, $menus['menu_presensi']['submenus']);
        $this->assertSame(['Presensi Harian', 'Log Presensi', 'Presensi Rapat / Kegiatan', 'Rekapitulasi Presensi'], array_column($menus['menu_presensi']['submenus'], 'label'));

        $this->assertSame('05. Presensi & Kedinasan', $menus['menu_presensi_kedinasan']['label']);
        $this->assertCount(3, $menus['menu_presensi_kedinasan']['submenus']);
        $this->assertSame(['Laporan Harian (Log Presensi)', 'SK & Surat Tugas', 'Laporan Perjalanan Dinas'], array_column($menus['menu_presensi_kedinasan']['submenus'], 'label'));

        $this->assertSame('06. Tunjangan Kinerja (Tukin)', $menus['menu_tukin']['label']);
        $this->assertCount(6, $menus['menu_tukin']['submenus']);
        $this->assertSame(['Dashboard Tukin', 'Perhitungan Tukin', 'Komponen Potongan', 'Rekapitulasi Tukin', 'Riwayat Tukin', 'Laporan Tukin'], array_column($menus['menu_tukin']['submenus'], 'label'));

        $this->assertSame('07. Tools Digital', $menus['menu_tools_digital']['label']);
        $this->assertCount(3, $menus['menu_tools_digital']['submenus']);
        $this->assertSame(['Pembuat QR Code', 'Notulen', 'Drive Pegawai'], array_column($menus['menu_tools_digital']['submenus'], 'label'));
    }

    public function test_pegawai_can_access_all_grouped_menu_routes(): void
    {
        $pegawai = User::factory()->create([
            'role' => 'Pegawai',
            'email_verified_at' => now(),
        ]);

        $routes = [
            route('dashboard'),
            route('home.notifications'),
            route('home.announcements'),
            route('arsip.pribadi'),
            route('arsip.surat'),
            route('arsip.kepegawaian'),
            route('arsip.kedinasan'),
            route('arsip.pencarian'),
            route('agenda.index'),
            route('evidence.index'),
            route('schedules.index'),
            route('attendance.daily'),
            route('attendance.log'),
            route('attendance.index'),
            route('attendance.summary'),
            route('attendance.recap'),
            route('letters.index'),
            route('travel-reports.index'),
            route('tukin.dashboard'),
            route('tukin.pegawai'),
            route('tukin.komponen'),
            route('tukin.rekapitulasi'),
            route('tukin.riwayat'),
            route('tukin.laporan'),
            route('qrcode.index'),
            route('tools.notulen.index'),
            route('tools.drive'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($pegawai)->get($url);
            $response->assertOk();
        }

        // Verify navigation links for Pegawai point Perhitungan Tukin to tukin.pegawai (not tukin.index)
        $dash = $this->actingAs($pegawai)->get(route('dashboard'));
        $dash->assertOk();
        $dash->assertSee('Notifikasi');
        $dash->assertSee('Pengumuman');
        $dash->assertSee('Arsip Pribadi');
        $dash->assertSee('Pencarian Arsip');
        $dash->assertSee('Presensi Harian');
        $dash->assertSee('Rekapitulasi Presensi');
        $dash->assertSee('Presensi &amp; Kedinasan', false);
        $dash->assertSee('Dashboard Tukin');
        $dash->assertSee('Komponen Potongan');
        $dash->assertSee('Tools Digital');
        $dash->assertSee('Drive Pegawai');
        $dash->assertSee(route('tukin.pegawai'));
    }

    public function test_admin_can_access_grouped_routes_and_manage_announcements(): void
    {
        $admin = User::factory()->create([
            'role' => 'Admin',
            'email_verified_at' => now(),
        ]);

        $pegawai = User::factory()->create([
            'role' => 'Pegawai',
            'email_verified_at' => now(),
        ]);

        // Admin sees tukin.index for Perhitungan Tukin
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('tukin.index'));

        // Admin can access Tukin & Presensi Satker pages
        foreach ([
            route('tukin.dashboard'),
            route('tukin.index'),
            route('tukin.komponen'),
            route('tukin.rekapitulasi'),
            route('tukin.riwayat'),
            route('tukin.laporan'),
            route('attendance.daily'),
            route('attendance.log'),
            route('attendance.summary'),
            route('settings.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Pegawai cannot store announcements
        $this->actingAs($pegawai)->post(route('home.announcements.store'), [
            'title' => 'Test Pegawai',
            'content' => 'Isi test',
            'category' => 'umum',
        ])->assertForbidden();

        // Admin can store announcement and view it
        $this->actingAs($admin)->post(route('home.announcements.store'), [
            'title' => 'Pengumuman Resmi Uji Coba',
            'content' => 'Konten pengumuman resmi.',
            'category' => 'penting',
            'is_pinned' => true,
        ])->assertRedirect(route('home.announcements'));

        $this->actingAs($pegawai)->get(route('home.announcements'))
            ->assertOk()
            ->assertSee('Pengumuman Resmi Uji Coba');
    }
}
