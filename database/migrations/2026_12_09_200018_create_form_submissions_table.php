<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('form', 30)->index();
            $table->string('name', 150);
            $table->string('email', 255);
            $table->string('phone', 40);
            $table->string('company', 150)->nullable();
            $table->string('sector', 150)->nullable();
            $table->json('services')->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new')->index();
            $table->boolean('is_starred')->default(false)->index();
            $table->text('internal_note')->nullable();
            $table->string('locale', 2);
            $table->text('page_url')->nullable();
            $table->text('referrer')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('mail_status', 20)->default('pending')->index();
            $table->text('mail_error')->nullable();
            $table->timestamp('consent_at');
            $table->timestamp('read_at')->nullable();
            $table->foreignId('read_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['created_at', 'form']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
