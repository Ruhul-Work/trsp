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
        Schema::create('information_form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('information_form_id')->constrained('information_forms')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('label', 191);
            $table->string('name', 191);
            $table->string('field_type', 50)->index();
            $table->string('placeholder', 191)->nullable();
            $table->text('help_text')->nullable();
            $table->text('default_value')->nullable();
            $table->json('options_json')->nullable();
            $table->text('validation_rules')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_list')->default(false);
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['information_form_id', 'name'], 'information_form_fields_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('information_form_fields');
    }
};
