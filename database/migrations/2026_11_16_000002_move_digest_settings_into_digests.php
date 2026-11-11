<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The single per-user digest in the settings table becomes the digest "Digest" with the same values and on/off
 * state, so a saved digest keeps its schedule. Its delivery history moves with it, which keeps the (digest, period)
 * key of a period already sent, so the update never sends one twice. The digest time zone becomes the account time
 * zone. A user who never saved digest settings gets no digest.
 */
return new class () extends Migration {
    private const array KEYS = ['digest_enabled', 'digest_frequency', 'digest_weekday', 'digest_hour', 'digest_timezone', 'digest_tags', 'digest_ai_summary'];

    public function up(): void
    {
        $byUser = DB::table('settings')->whereIn('key', self::KEYS)->get()->groupBy('user_id');

        foreach ($byUser as $userId => $rows) {
            $values = $rows->pluck('value', 'key');
            $now = now();

            $configured = $rows->contains(fn ($row) => $row->key !== 'digest_timezone');
            if ($configured && !DB::table('digests')->where('user_id', $userId)->exists()) {
                $hour = $values['digest_hour'] ?? null;
                $weekday = (int) ($values['digest_weekday'] ?? 0);
                $tags = json_decode((string) ($values['digest_tags'] ?? ''), true);
                $digestId = DB::table('digests')->insertGetId([
                    'user_id' => $userId,
                    'name' => 'Digest',
                    'frequency' => ($values['digest_frequency'] ?? null) === 'weekly' ? 'weekly' : 'daily',
                    'weekday' => $weekday >= 1 && $weekday <= 7 ? $weekday : 1,
                    'hour' => is_numeric($hour) && (int) $hour >= 0 && (int) $hour <= 23 ? (int) $hour : 7,
                    'tags' => json_encode(is_array($tags) ? array_values(array_filter($tags, 'is_string')) : []),
                    'ai_summary' => ($values['digest_ai_summary'] ?? null) === '1',
                    'enabled' => ($values['digest_enabled'] ?? null) === '1',
                    // As before: a due time before the last save of the on/off switch is not sent
                    'schedule_saved_at' => optional($rows->firstWhere('key', 'digest_enabled'))->updated_at,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('digest_deliveries')->where('user_id', $userId)->whereNull('digest_id')->update(['digest_id' => $digestId]);
            }

            $timezone = $rows->firstWhere('key', 'digest_timezone');
            if ($timezone !== null && !DB::table('settings')->where('user_id', $userId)->where('key', 'timezone')->exists()) {
                DB::table('settings')->insert([
                    'user_id' => $userId,
                    'key' => 'timezone',
                    'value' => $timezone->value,
                    'created_at' => $timezone->created_at,
                    'updated_at' => $timezone->updated_at,
                ]);
            }
        }

        // Deliveries of users without a digest cannot exist in practice
        DB::table('digest_deliveries')->whereNull('digest_id')->delete();
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
    }

    /**
     * Best effort: the user's first digest goes back into the single-digest settings, and the account time zone
     * becomes the digest time zone. Further digests are lost, so take a backup before rolling back.
     */
    public function down(): void
    {
        $now = now();
        $first = DB::table('digests')->orderBy('id')->get()->unique('user_id');

        foreach ($first as $digest) {
            $values = [
                'digest_enabled' => $digest->enabled ? '1' : '0',
                'digest_frequency' => $digest->frequency,
                'digest_weekday' => (string) $digest->weekday,
                'digest_hour' => (string) $digest->hour,
                'digest_tags' => (string) $digest->tags,
                'digest_ai_summary' => $digest->ai_summary ? '1' : '0',
            ];
            foreach ($values as $key => $value) {
                DB::table('settings')->updateOrInsert(
                    ['user_id' => $digest->user_id, 'key' => $key],
                    ['value' => $value, 'created_at' => $now, 'updated_at' => $digest->schedule_saved_at ?? $now],
                );
            }
        }

        foreach (DB::table('settings')->where('key', 'timezone')->get() as $row) {
            DB::table('settings')->updateOrInsert(
                ['user_id' => $row->user_id, 'key' => 'digest_timezone'],
                ['value' => $row->value, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at],
            );
        }
        DB::table('settings')->where('key', 'timezone')->delete();
    }
};
