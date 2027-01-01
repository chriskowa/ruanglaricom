<?php

namespace App\Console\Commands;

use App\Services\EventReminderService;
use Illuminate\Console\Command;

class SendEventRemindersCommand extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send due event reminders (registration open, H-7, H-1) via in-app notification, email, and mobile push';

    public function handle(EventReminderService $service): int
    {
        $stats = $service->dispatchDueReminders();

        $this->info(
            "Event reminders processed: checked={$stats['checked']}, sent={$stats['sent']}, emails={$stats['emails']}, pushes={$stats['pushes']}"
        );

        return self::SUCCESS;
    }
}
