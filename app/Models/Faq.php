<?php

namespace App\Models;

use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    use IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['question', 'answer'];

    protected array $requiredTranslations = ['question', 'answer'];

    protected function casts(): array
    {
        return ['show_on_home' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
