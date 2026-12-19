<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('career_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('career_id')->constrained('careers')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('full_name', 191);
            $table->string('email', 191)->nullable()->index();
            $table->string('phone', 30)->index();
            $table->string('alternate_phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('current_organization', 191)->nullable();
            $table->string('current_designation', 191)->nullable();
            $table->decimal('experience_years', 5, 2)->nullable();
            $table->string('expected_salary', 191)->nullable();
            $table->longText('cover_letter')->nullable();
            $table->string('resume_file')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->timestamp('applied_at')->nullable()->index();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('career_applications');
    }
};
