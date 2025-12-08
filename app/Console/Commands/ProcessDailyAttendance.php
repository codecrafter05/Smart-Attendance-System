<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AttendanceCalculator;
use Carbon\Carbon;

class ProcessDailyAttendance extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:process-daily {--date=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process daily attendance for all employees';

    /**
     * Execute the console command.
     */
    public function handle(AttendanceCalculator $calculator)
    {
        $date = $this->option('date') 
            ? Carbon::parse($this->option('date'))
            : Carbon::yesterday();

        $this->info("Processing attendance for: {$date->format('Y-m-d')}");

        $calculator->processAllEmployeesAttendance($date);

        $this->info('Attendance processing completed successfully!');
    }
}
