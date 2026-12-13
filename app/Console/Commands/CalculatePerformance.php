<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PerformanceService;
use Illuminate\Console\Command;

class CalculatePerformance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipega:calculate-performance {date? : Tanggal spesifik (YYYY-MM-DD), kosongkan untuk kalkulasi periode aktif}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate weighted performance score for all real employees';

    /**
     * Execute the console command.
     */
    public function handle(PerformanceService $service)
    {
        $date = $this->argument('date');
        $this->info('Starting performance calculation...');
        $users = User::realPegawai()->get();
        $bar = $this->output->createProgressBar(count($users));

        $bar->start();
        foreach ($users as $user) {
            $service->updateScore($user, $date);
            $bar->advance();
        }
        $bar->finish();

        $this->newLine();
        $this->info('Performance calculation completed successfully!');
    }
}
