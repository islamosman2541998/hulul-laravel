<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** An application sent from /jobs, with its CV on the private disk. */
class JobApplication extends Model
{
    use SoftDeletes;

    /** CVs are kept off the public disk: only the dashboard can download them. */
    public const DISK = 'local';

    public const DIR = 'job-applications';

    public const STATUSES = ['new', 'reviewing', 'shortlisted', 'interview', 'hired', 'rejected'];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::forceDeleted(fn (JobApplication $a) => $a->cv_path && Storage::disk(self::DISK)->delete($a->cv_path));
    }

    protected function casts(): array
    {
        return [
            'is_starred' => 'boolean',
            'experience_years' => 'integer',
            'cv_size' => 'integer',
            'consent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class)->withTrashed();
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by');
    }

    /** The position's title, or "open application". */
    public function positionLabel(?string $locale = null): string
    {
        return $this->vacancy_title ?: trans('jobs.open_application', [], $locale);
    }

    public function hasCv(): bool
    {
        return $this->cv_path && Storage::disk(self::DISK)->exists($this->cv_path);
    }
}
