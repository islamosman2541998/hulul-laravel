<?php

namespace App\Models;

use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'address', 'opening_hours'];

    protected array $requiredTranslations = ['name'];

    protected function casts(): array
    {
        return ['phones' => 'array'];
    }

    /** "+20 106 100 1368" -> "tel:+201061001368" */
    public static function tel(string $phone): string
    {
        return 'tel:+'.preg_replace('/\D/', '', $phone);
    }

    public function whatsappUrl(): ?string
    {
        return $this->whatsapp ? 'https://wa.me/'.preg_replace('/\D/', '', $this->whatsapp) : null;
    }
}
