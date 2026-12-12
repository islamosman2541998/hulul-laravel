<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['services', 'projects', 'posts', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->text('marketing_head_script')->nullable();
                $table->text('marketing_body_script')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['services', 'projects', 'posts', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn(['marketing_head_script', 'marketing_body_script']);
            });
        }
    }
};
