<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A path that returned 404, with how many times it was hit (spec 6.5). */
class NotFoundLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public static function hit(string $path, ?string $referrer): void
    {
        $path = mb_substr(Redirect::clean($path), 0, 250);
        $log = self::query()->firstOrNew(['path' => $path]);
        $log->hits = $log->exists ? $log->hits + 1 : 1;
        $log->referrer = $referrer ? mb_substr($referrer, 0, 250) : $log->referrer;
        $log->last_seen_at = now();
        $log->save();
    }
}
