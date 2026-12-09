<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A redirect from an old path (spec 6.5). Paths are stored without the leading slash. */
class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'last_hit_at' => 'datetime'];

    public static function clean(string $path): string
    {
        $path = parse_url($path, PHP_URL_PATH) ?? $path;

        return trim(rawurldecode($path), '/');
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $r) {
            $r->from_path = self::clean($r->from_path);
            if (! preg_match('#^https?://#', $r->to_path)) {
                $r->to_path = self::clean($r->to_path);
            }
        });
    }

    public function target(): string
    {
        return preg_match('#^https?://#', $this->to_path) ? $this->to_path : url('/'.$this->to_path);
    }
}
