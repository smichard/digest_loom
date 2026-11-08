<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A user's setting, stored as a string value under its key. The primary key is (user_id, key),
 * which Eloquent can't model, so rows are written with query builder upserts and deletes.
 *
 * @property int $user_id
 * @property string $key
 * @property string $value
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Setting extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;

    protected $fillable = ['user_id', 'key', 'value'];
}
