<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The printing, signage and outdoor works were filed under branding only, so the printing service page showed no
 * work. They are now filed under printing too (branding is kept). A work or service that is missing is skipped,
 * and a link that is already there is not added again.
 */
return new class extends Migration
{
    private const PRINTING_WORKS = [
        'acdelco-billboards-signage',
        'rest-water-billboards',
        'rovan-billboards',
        'lake-west-gate-sign',
        'shop-illuminated-signs',
        'storefronts-shop-signage',
        'exterior-cladding-installation',
        'rollups-instore-displays',
        'fixawy-mall-kiosk',
        'commercial-kiosk-branding-signage',
        'advertising-totem',
        'guide-business-cards',
        'branded-calendar-for-tegic',
        'branded-car-fresheners',
        'hulul-identity-on-mugs',
    ];

    public function up(): void
    {
        $printing = DB::table('services')->where('slug', 'printing')->whereNull('deleted_at')->value('id');
        if (! $printing) {
            return;
        }
        $works = DB::table('projects')->whereIn('slug', self::PRINTING_WORKS)->whereNull('deleted_at')->pluck('id');
        $linked = DB::table('project_service')->where('service_id', $printing)->whereIn('project_id', $works)->pluck('project_id');

        DB::table('project_service')->insert($works->diff($linked)
            ->map(fn (int $id) => ['project_id' => $id, 'service_id' => $printing])->values()->all());
    }

    public function down(): void
    {
        // content only: works are filed in the dashboard from now on
    }
};
