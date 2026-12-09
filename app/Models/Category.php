<?php

namespace App\Models;

use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'description', 'seo_title', 'seo_description'];

    protected array $requiredTranslations = ['name'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
