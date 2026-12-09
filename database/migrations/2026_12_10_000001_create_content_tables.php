<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Content tables (spec 3.2). Text fields are JSON with ar/en (spatie/laravel-translatable). */
return new class extends Migration
{
    /** Columns every content model shares (spec 3: is_active, sort_order, status, published_at, soft deletes). */
    private function common(Blueprint $t, bool $publishable = true, bool $featured = true): void
    {
        if ($publishable) {
            $t->string('status', 20)->default('published')->index(); // draft | scheduled | published
            $t->timestamp('published_at')->nullable()->index();
        }
        $t->boolean('is_active')->default(true)->index();
        if ($featured) {
            $t->boolean('is_featured')->default(false)->index();
        }
        $t->unsignedInteger('sort_order')->default(0)->index();
        $t->timestamps();
        $t->softDeletes();
    }

    private function seo(Blueprint $t): void
    {
        $t->json('seo_title')->nullable();
        $t->json('seo_description')->nullable();
    }

    public function up(): void
    {
        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('name');
            $t->json('short')->nullable();
            $t->json('intro')->nullable();
            $t->json('body')->nullable();
            $t->json('items')->nullable();   // "what's included" list, per language
            $t->json('cta')->nullable();     // button text
            $t->json('method')->nullable();  // [{t, d}] per language
            $t->string('work_category', 30)->default('other'); // filter group on the work page
            $this->seo($t);
            $this->common($t);
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('client_name')->nullable();
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('type', 20)->default('design'); // website | app | video | design | branding | campaign
            $t->json('summary')->nullable();
            $t->string('website_url')->nullable();
            $t->string('app_store_url')->nullable();
            $t->string('play_store_url')->nullable();
            $t->string('brand_color', 9)->nullable();
            $t->string('cover_mode', 20)->nullable(); // website | video_crop | video_blur | image | brand_logo
            $t->unsignedTinyInteger('cover_focus')->default(50);
            $t->json('media_items')->nullable();
            $t->json('extra_blocks')->nullable();
            $t->boolean('needs_review')->default(false); // imported content waiting for a human check
            $this->seo($t);
            $this->common($t);
        });

        Schema::create('project_service', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->primary(['project_id', 'service_id']);
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('name');
            $t->json('description')->nullable();
            $this->seo($t);
            $this->common($t, featured: false);
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('excerpt')->nullable();
            $t->json('body')->nullable(); // HTML from the rich editor, per language
            $t->unsignedSmallInteger('reading_minutes')->default(1);
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $this->seo($t);
            $this->common($t);
        });

        Schema::create('post_service', function (Blueprint $t) {
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->primary(['post_id', 'service_id']);
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->json('question');
            $t->json('answer')->nullable();
            $t->boolean('show_on_home')->default(true)->index();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $this->common($t, featured: false);
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->json('client_name');
            $t->json('role')->nullable();
            $t->json('quote')->nullable();
            $t->json('work_tags')->nullable(); // list per language
            $t->boolean('keep_color')->default(false); // show the logo in its colors (not white)
            $this->common($t);
        });

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('url')->nullable();
            $t->string('marquee_row', 5)->default('both'); // both | 1 | 2
            $t->boolean('keep_color')->default(false);
            $this->common($t, publishable: false);
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('key', 20)->unique();
            $t->json('name');
            $t->json('address')->nullable();
            $t->json('phones')->nullable(); // ["+20 106 100 1368", ...]
            $t->string('email')->nullable();
            $t->string('whatsapp')->nullable(); // number, digits only
            $t->string('map_url')->nullable();
            $t->json('opening_hours')->nullable();
            $this->common($t, publishable: false, featured: false);
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('key', 30)->unique(); // about | services | work | blog | contact | start | privacy | terms
            $t->json('title');
            $t->json('intro')->nullable();
            $t->json('body')->nullable();
            $t->json('sections')->nullable(); // page-specific texts, per language
            $this->seo($t);
            $this->common($t, featured: false);
        });
    }

    public function down(): void
    {
        foreach (['pages', 'branches', 'partners', 'testimonials', 'faqs', 'post_service', 'posts', 'categories', 'project_service', 'projects', 'services'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
