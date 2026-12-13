<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PerformanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CalculateDailyPerformanceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipega:calculate-daily-performance {date?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kalkulasi otomatis skor harian berbasis PerformanceService untuk tanggal tertentu';

    /**
     * Execute the console command.
     */
    public function handle(PerformanceService $service)
    {
        $calculationDate = $this->argument('date') ?? Carbon::yesterday('Asia/Makassar')->format('Y-m-d');
        $this->info("Memulai kalkulasi performa harian untuk tanggal: {$calculationDate}...");

        $users = User::realPegawai()->get();

        foreach ($users as $user) {
            $result = $service->updateScore($user, $calculationDate);
            if ($result) {
                $this->info("Pegawai {$user->name} skor: {$result['score']} ({$result['color']})");
            }
        }

        $this->info('Kalkulasi Selesai. Dashboard Top 5 siap dimuat.');
    }
}
