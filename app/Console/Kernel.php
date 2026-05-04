<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Bot No-show: Mỗi phút kiểm tra và tự động hủy cuộc họp
        // nếu user không check-in trong 15 phút sau start_time.
        // → Giải phóng phòng trên Timeline để người khác đặt ngay.
        $schedule->command('bookings:auto-cancel-noshow')
                 ->everyMinute()
                 ->appendOutputTo(storage_path('logs/noshow-bot.log'));
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
