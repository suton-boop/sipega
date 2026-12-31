<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Helper Static untuk ambil setting cepat
     */
    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Helper Static untuk update setting cepat
     */
    public static function set($key, $value)
    {
        return self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Memeriksa apakah suatu menu aktif
     */
    public static function isMenuEnabled(string $key, bool $default = true): bool
    {
        return self::get($key, $default ? '1' : '0') === '1';
    }

    /**
     * Memeriksa apakah sub-menu aktif (sekaligus memastikan parent menu aktif)
     */
    public static function isSubmenuEnabled(string $submenuKey, ?string $parentKey = null, bool $default = true): bool
    {
        if ($parentKey && !self::isMenuEnabled($parentKey, $default)) {
            return false;
        }
        return self::isMenuEnabled($submenuKey, $default);
    }

    /**
     * Definisi Lengkap Seluruh Menu dan Sub-Menu SIPEGA
     */
    public static function getMenuDefinitions(): array
    {
        return [
            'menu_home' => [
                'label' => '01. Home',
                'icon' => '🏠',
                'desc' => 'Dashboard utama, pusat notifikasi, dan pengumuman resmi instansi',
                'submenus' => [
                    'submenu_home_dashboard' => ['label' => 'Dashboard', 'route' => 'dashboard', 'tag' => 'UTAMA'],
                    'submenu_home_notifications' => ['label' => 'Notifikasi', 'route' => 'home.notifications', 'tag' => 'INFO'],
                    'submenu_home_announcements' => ['label' => 'Pengumuman', 'route' => 'home.announcements', 'tag' => 'RESMI'],
                ]
            ],
            'menu_arsip' => [
                'label' => '02. Arsip',
                'icon' => '📁',
                'desc' => 'Arsip pribadi, arsip surat, arsip kepegawaian, arsip kedinasan, dan pencarian arsip',
                'submenus' => [
                    'submenu_arsip_pribadi' => ['label' => 'Arsip Pribadi', 'route' => 'arsip.pribadi', 'tag' => 'PRIBADI'],
                    'submenu_arsip_surat' => ['label' => 'Arsip Surat', 'route' => 'arsip.surat', 'tag' => 'SURAT'],
                    'submenu_arsip_kepegawaian' => ['label' => 'Arsip Kepegawaian', 'route' => 'arsip.kepegawaian', 'tag' => 'ASN'],
                    'submenu_arsip_kedinasan' => ['label' => 'Arsip Kedinasan', 'route' => 'arsip.kedinasan', 'tag' => 'DINAS'],
                    'submenu_arsip_pencarian' => ['label' => 'Pencarian Arsip', 'route' => 'arsip.pencarian', 'tag' => 'CARI'],
                ]
            ],
            'menu_kinerja' => [
                'label' => '03. Kinerja',
                'icon' => '🎯',
                'desc' => 'Kelola RHK, realisasi agenda, bukti fisik SKP, serta agenda individu',
                'submenus' => [
                    'submenu_kinerja_rhk' => ['label' => 'Kelola RHK', 'route' => 'agenda.index', 'tag' => 'RHK'],
                    'submenu_kinerja_agenda' => ['label' => 'Realisasi Agenda', 'route' => 'agenda.index', 'tag' => 'SKP'],
                    'submenu_kinerja_evidence' => ['label' => 'Bukti Fisik SKP', 'route' => 'evidence.index', 'tag' => 'BUKTI'],
                    'submenu_kinerja_individu' => ['label' => 'Agenda Individu', 'route' => 'schedules.index', 'tag' => 'AGENDA'],
                ]
            ],
            'menu_presensi' => [
                'label' => '04. Presensi',
                'icon' => '⏱️',
                'desc' => 'Presensi harian, log presensi, presensi rapat / kegiatan, daftar hadir apel / upacara, dan rekapitulasi presensi',
                'submenus' => [
                    'submenu_presensi_harian' => ['label' => 'Presensi Harian', 'route' => 'attendance.daily', 'tag' => 'HARIAN'],
                    'submenu_presensi_log' => ['label' => 'Log Presensi', 'route' => 'attendance.log', 'tag' => 'LOG'],
                    'submenu_presensi_meeting' => ['label' => 'Presensi Rapat / Kegiatan', 'route' => 'attendance.index', 'tag' => 'KEGIATAN'],
                    'submenu_presensi_apel' => ['label' => 'Daftar Hadir Apel / Upacara', 'route' => 'attendance.apel', 'tag' => 'APEL'],
                    'submenu_presensi_rekap' => ['label' => 'Rekapitulasi Presensi', 'route' => 'attendance.summary', 'tag' => 'REKAP'],
                ]
            ],
            'menu_presensi_kedinasan' => [
                'label' => '05. Presensi & Kedinasan',
                'icon' => '🧳',
                'desc' => 'Laporan harian (log presensi), SK & Surat Tugas, dan laporan perjalanan dinas',
                'submenus' => [
                    'submenu_kedinasan_laporan_harian' => ['label' => 'Laporan Harian (Log Presensi)', 'route' => 'attendance.recap', 'tag' => 'LOG'],
                    'submenu_kedinasan_letters' => ['label' => 'SK & Surat Tugas', 'route' => 'letters.index', 'tag' => 'SURAT'],
                    'submenu_kedinasan_travel' => ['label' => 'Laporan Perjalanan Dinas', 'route' => 'travel-reports.index', 'tag' => 'LAPORAN'],
                ]
            ],
            'menu_tukin' => [
                'label' => '06. Tunjangan Kinerja (Tukin)',
                'icon' => '💰',
                'desc' => 'Dashboard, perhitungan, komponen potongan, rekapitulasi, riwayat, dan laporan Tukin',
                'submenus' => [
                    'submenu_tukin_dashboard' => ['label' => 'Dashboard Tukin', 'route' => 'tukin.dashboard', 'tag' => 'UTAMA'],
                    'submenu_tukin_perhitungan' => ['label' => 'Perhitungan Tukin', 'route' => 'tukin.pegawai', 'tag' => 'HITUNG'],
                    'submenu_tukin_komponen' => ['label' => 'Komponen Potongan', 'route' => 'tukin.komponen', 'tag' => 'ATURAN'],
                    'submenu_tukin_rekapitulasi' => ['label' => 'Rekapitulasi Tukin', 'route' => 'tukin.rekapitulasi', 'tag' => 'REKAP'],
                    'submenu_tukin_riwayat' => ['label' => 'Riwayat Tukin', 'route' => 'tukin.riwayat', 'tag' => 'RIWAYAT'],
                    'submenu_tukin_laporan' => ['label' => 'Laporan Tukin', 'route' => 'tukin.laporan', 'tag' => 'LAPORAN'],
                ]
            ],
            'menu_tools_digital' => [
                'label' => '07. Tools Digital',
                'icon' => '🧰',
                'desc' => 'Pembuat QR Code, Notulen Rapat, dan layanan Drive Pegawai',
                'submenus' => [
                    'submenu_tools_qrcode' => ['label' => 'Pembuat QR Code', 'route' => 'qrcode.index', 'tag' => 'QR'],
                    'submenu_tools_notulen' => ['label' => 'Notulen', 'route' => 'tools.notulen.index', 'tag' => 'NOTULEN'],
                    'submenu_tools_drive' => ['label' => 'Drive Pegawai', 'route' => 'tools.drive', 'tag' => 'DRIVE'],
                ]
            ],
            'menu_mik' => [
                'label' => 'MiK (Monitoring Izin Karyawan)',
                'icon' => '🏢',
                'desc' => 'Modul perizinan keluar kantor dan keluar ruangan',
                'submenus' => [
                    'submenu_mik_dashboard' => ['label' => 'Dashboard MiK (Statistik Izin Keluar)', 'route' => 'mik.index', 'tag' => 'UTAMA'],
                    'submenu_mik_form_kantor' => ['label' => 'Form_Kantor (Izin Keluar Kantor)', 'route' => 'mik.form_kantor', 'tag' => 'Kantor'],
                    'submenu_mik_form_ruangan' => ['label' => 'Form_Ruangan (Izin Keluar Ruangan)', 'route' => 'mik.form_ruangan', 'tag' => 'Ruangan'],
                    'submenu_mik_approvals' => ['label' => 'Persetujuan Izin MiK (Ketua GM / Kasubag / Kepala)', 'route' => 'mik.approvals', 'tag' => 'APPROVAL'],
                ]
            ],
            'menu_cuti' => [
                'label' => 'Cuti (Administrasi Cuti ASN)',
                'icon' => '🏖️',
                'desc' => 'Kelola data cuti ASN, pengajuan cuti baru, persetujuan dan saldo cuti',
                'submenus' => [
                    'submenu_cuti_index' => ['label' => 'Kelola Data Cuti ASN', 'route' => 'leaves.index', 'tag' => 'CUTI'],
                    'submenu_cuti_create' => ['label' => '+ Ajukan Cuti Baru', 'route' => 'leaves.create', 'tag' => 'FORM'],
                    'submenu_cuti_approvals' => ['label' => 'Persetujuan Cuti (Approval)', 'route' => 'leaves.approvals', 'tag' => 'APPROVAL'],
                    'submenu_cuti_balances' => ['label' => 'Saldo Cuti Satker', 'route' => 'leaves.balances', 'tag' => 'KUOTA'],
                ]
            ],
            'menu_piket' => [
                'label' => 'Piket (Pelayanan ULT & Perpustakaan)',
                'icon' => '🛡️',
                'desc' => 'Jadwal piket tahunan, kalender, deteksi konflik, penggantian dan laporan',
                'submenus' => [
                    'submenu_piket_dashboard' => ['label' => 'Dashboard Piket', 'route' => 'piket.dashboard', 'tag' => 'UTAMA'],
                    'submenu_piket_calendar' => ['label' => 'Kalender Piket', 'route' => 'piket.schedules.calendar', 'tag' => 'KALENDER'],
                    'submenu_piket_schedules' => ['label' => 'Pengaturan Jadwal Tahunan', 'route' => 'piket.schedules.index', 'tag' => 'JADWAL'],
                    'submenu_piket_conflicts' => ['label' => 'Deteksi Konflik Jadwal', 'route' => 'piket.conflicts.index', 'tag' => 'OTOMATIS'],
                    'submenu_piket_replacements' => ['label' => 'Penggantian Petugas (3 Prioritas)', 'route' => 'piket.replacements.index', 'tag' => '3 LEVEL'],
                    'submenu_piket_swaps' => ['label' => 'Pengajuan Tukar Jadwal', 'route' => 'piket.swaps.index', 'tag' => 'TUKAR'],
                    'submenu_piket_monitoring' => ['label' => 'Monitoring & Presensi Layanan', 'route' => 'piket.monitoring.index', 'tag' => 'PRESENSI'],
                    'submenu_piket_officers' => ['label' => 'Data Petugas Piket', 'route' => 'piket.officers.index', 'tag' => 'PETUGAS'],
                    'submenu_piket_reports' => ['label' => 'Laporan & Rekapitulasi', 'route' => 'piket.reports.index', 'tag' => 'REKAP'],
                ]
            ],
            'menu_admin' => [
                'label' => 'Admin (Peralatan & Pengaturan)',
                'icon' => '⚙️',
                'desc' => 'Fitur administratif pimpinan, import presensi, penilaian pegawai, dan smart pengaturan',
                'submenus' => [
                    'submenu_admin_auto_eval' => ['label' => 'Otomatisasi Penilaian Pegawai (Jam 24:00)', 'route' => 'pimpinan.auto_evaluation.index', 'tag' => 'AUTO'],
                    'submenu_admin_attendance_manage' => ['label' => 'Kelola Kehadiran Pegawai', 'route' => 'admin.attendance.manage', 'tag' => 'ABSEN'],
                    'submenu_admin_import_presence' => ['label' => 'Import Log Kehadiran (SIPEGA-Check)', 'route' => 'attendance.import.index', 'tag' => 'IMPORT'],
                    'submenu_admin_performance_recap' => ['label' => 'Raport Capaian Pegawai', 'route' => 'performance.recap', 'tag' => 'RAPORT'],
                    'submenu_admin_simulation' => ['label' => 'Simulasi Surat Tugas', 'route' => 'duty-simulation.index', 'tag' => 'SIMULASI'],
                    'submenu_admin_users' => ['label' => 'Data Pegawai (NIP & Satker)', 'route' => 'users.index', 'tag' => 'PEGAWAI'],
                    'submenu_admin_monitoring' => ['label' => 'Monitoring & Penilaian (Pimpinan)', 'route' => 'leader.agenda.index', 'tag' => 'MONITORING'],
                    'submenu_admin_monthly_evidence' => ['label' => 'Monitoring Bukti Fisik Bulanan', 'route' => 'evidence.monthly', 'tag' => 'BUKTI'],
                    'submenu_admin_travel_recap' => ['label' => 'Rekap Dinas Luar', 'route' => 'travel.recap', 'tag' => 'REKAP'],
                    'submenu_admin_calendar' => ['label' => 'Kalender Kerja Dinas', 'route' => 'admin.calendar.index', 'tag' => 'KALENDER'],
                    'submenu_admin_settings' => ['label' => 'Smart Pengaturan', 'route' => 'settings.index', 'tag' => 'SETTINGS'],
                ]
            ],
        ];
    }
}
