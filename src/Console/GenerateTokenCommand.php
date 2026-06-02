<?php

namespace Larascope\Agent\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateTokenCommand extends Command
{
    protected $signature = 'larascope:token';

    protected $description = 'Generate a Larascope agent token to paste into your .env (LARASCOPE_TOKEN).';

    public function handle(): int
    {
        $token = 'lsk_'.Str::random(48);

        $this->newLine();
        $this->info('Larascope token generated. Add this line to your .env:');
        $this->newLine();
        $this->line('  LARASCOPE_TOKEN='.$token);
        $this->newLine();
        $this->comment('Then add the project in the Larascope mobile app using its base URL and this token.');

        return self::SUCCESS;
    }
}
