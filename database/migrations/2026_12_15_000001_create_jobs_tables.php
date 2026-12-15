<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jobs (careers) module: open positions shown on /jobs and the applications sent from the site.
 * The model is "Vacancy" because Laravel's queue already uses the "jobs" table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacancies', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->json('title');
            $t->json('summary')->nullable();          // one or two lines, on the list and in search results
            $t->json('description')->nullable();      // HTML from the editor, per language
            $t->json('responsibilities')->nullable(); // one item per line, per language
            $t->json('requirements')->nullable();
            $t->json('benefits')->nullable();
            $t->json('department')->nullable();
            $t->json('location')->nullable();         // city shown on the site, e.g. "Cairo"
            $t->string('country', 2)->nullable();     // EG | SA, for Google's job listing
            $t->string('employment_type', 20)->default('full_time')->index();
            $t->string('work_mode', 20)->default('onsite')->index();
            $t->unsignedTinyInteger('experience_years')->nullable();
            $t->json('salary')->nullable();           // free text, shown only when filled
            $t->date('closes_at')->nullable()->index();
            $t->json('seo_title')->nullable();
            $t->json('seo_description')->nullable();
            $t->string('seo_canonical')->nullable();
            $t->boolean('noindex')->default(false);
            $t->json('og_title')->nullable();
            $t->json('og_description')->nullable();
            $t->text('marketing_head_script')->nullable();
            $t->text('marketing_body_script')->nullable();
            $t->string('status', 20)->default('published')->index();
            $t->timestamp('published_at')->nullable()->index();
            $t->boolean('is_active')->default(true)->index();
            $t->boolean('is_featured')->default(false)->index();
            $t->unsignedInteger('sort_order')->default(0)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vacancy_id')->nullable()->constrained()->nullOnDelete(); // null = open application
            $t->string('vacancy_title')->nullable(); // the title when the application was sent
            $t->string('name', 150);
            $t->string('email', 255);
            $t->string('phone', 40);
            $t->string('city', 150)->nullable();
            $t->unsignedTinyInteger('experience_years')->nullable();
            $t->string('linkedin_url', 500)->nullable();
            $t->string('portfolio_url', 500)->nullable();
            $t->string('expected_salary', 150)->nullable();
            $t->text('message')->nullable();
            $t->string('cv_path');       // private disk, never public
            $t->string('cv_name');
            $t->unsignedInteger('cv_size')->default(0);
            $t->string('status', 20)->default('new')->index();
            $t->boolean('is_starred')->default(false)->index();
            $t->text('internal_note')->nullable();
            $t->string('locale', 2);
            $t->text('page_url')->nullable();
            $t->text('referrer')->nullable();
            $t->string('utm_source')->nullable();
            $t->string('utm_medium')->nullable();
            $t->string('utm_campaign')->nullable();
            $t->string('ip', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->string('mail_status', 20)->default('pending')->index();
            $t->text('mail_error')->nullable();
            $t->timestamp('consent_at');
            $t->timestamp('read_at')->nullable();
            $t->foreignId('read_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['created_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('vacancies');
    }
};
