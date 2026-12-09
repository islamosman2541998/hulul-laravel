<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SEO (spec 6.2, 6.5): per-page canonical, noindex and share texts; redirects; the 404 log. */
return new class extends Migration
{
    private const SEO_TABLES = ['services', 'projects', 'posts', 'categories', 'pages'];

    public function up(): void
    {
        foreach (self::SEO_TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('seo_canonical')->nullable()->after('seo_description');
                $t->boolean('noindex')->default(false)->after('seo_canonical');
                $t->json('og_title')->nullable()->after('noindex');
                $t->json('og_description')->nullable()->after('og_title');
            });
        }

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path')->unique(); // without the leading slash, e.g. "ar/blog/old-slug"
            $t->string('to_path');             // a path ("ar/blog/new-slug") or a full URL
            $t->unsignedSmallInteger('status')->default(301);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('hits')->default(0);
            $t->timestamp('last_hit_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('not_found_logs', function (Blueprint $t) {
            $t->id();
            $t->string('path')->unique();
            $t->string('referrer')->nullable();
            $t->unsignedInteger('hits')->default(1);
            $t->timestamp('last_seen_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('redirects');
        foreach (self::SEO_TABLES as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['seo_canonical', 'noindex', 'og_title', 'og_description']));
        }
    }
};
