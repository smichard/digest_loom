<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class HashPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:hash-password
                            {password? : The password to hash; asked for when left out}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Print a bcrypt hash of a password for AUTH_PASSWORD_HASH';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $password = (string) ($this->argument('password') ?? $this->secret('Password'));
        if ($password === '') {
            $this->error('The password must not be empty.');
            return 1;
        }

        $this->line(Hash::make($password));
        return 0;
    }
}
