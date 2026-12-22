<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The work page filters by service now, so the services lose their separate filter group (work_category).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('services', 'work_category')) {
            Schema::table('services', function (Blueprint $t) {
                $t->dropColumn('work_category');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('services', 'work_category')) {
            Schema::table('services', function (Blueprint $t) {
                $t->string('work_category', 30)->default('other')->after('method');
            });
        }
    }
};
