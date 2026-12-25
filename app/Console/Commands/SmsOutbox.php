<?php

namespace App\Console\Commands;

use App\Services\Sms\DevOutboxSmsSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Local development only: shows the last messages written by the dev_outbox SMS driver. */
class SmsOutbox extends Command
{
    protected $signature = 'sms:outbox {--lines=10} {--clear}';

    protected $description = 'Show the local development SMS outbox (dev_outbox driver only)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('The SMS outbox exists only in local/testing environments.');

            return self::FAILURE;
        }
        $path = DevOutboxSmsSender::PATH;
        $disk = Storage::disk('local');
        if ($this->option('clear')) {
            $disk->delete($path);
            $this->info('Outbox cleared.');

            return self::SUCCESS;
        }
        if (! $disk->exists($path)) {
            $this->line('Outbox is empty. Is SMS_DRIVER=dev_outbox?');

            return self::SUCCESS;
        }
        $lines = array_slice(preg_split('/\R/', trim($disk->get($path))), -max(1, (int) $this->option('lines')));
        foreach ($lines as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}
