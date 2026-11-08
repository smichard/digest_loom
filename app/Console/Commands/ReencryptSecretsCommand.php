<?php

namespace App\Console\Commands;

use App\Config\AppSettings;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ReencryptSecretsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rss:reencrypt-secrets';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Encrypt all saved secrets again with the current APP_KEY, after rotating it with APP_PREVIOUS_KEYS';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $reencrypted = 0;
        $unreadable = [];

        // Every user's secrets: this runs across the whole installation
        foreach (DB::table('settings')->whereIn('key', AppSettings::ENCRYPTED_KEYS)->get() as $row) {
            try {
                $value = Crypt::decryptString($row->value);
            } catch (DecryptException) {
                $unreadable[] = $row->user_id;
                continue;
            }

            DB::table('settings')->where('user_id', $row->user_id)->where('key', $row->key)
                ->update(['value' => Crypt::encryptString($value)]);
            $reencrypted++;
        }

        $this->info("Re-encrypted {$reencrypted} saved secret(s).");
        if ($unreadable) {
            // User IDs only, never the values
            $this->warn(count($unreadable) . ' saved secret(s) could not be read with APP_KEY or APP_PREVIOUS_KEYS, for user IDs: '
                . implode(', ', array_unique($unreadable)) . '. These users have to enter their key again.');
            return 1;
        }

        return 0;
    }
}
