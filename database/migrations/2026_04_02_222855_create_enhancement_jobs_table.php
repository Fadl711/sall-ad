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
        Schema::create('enhancement_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('merchant_id')->index();
            $table->string('product_id')->index();
            $table->string('job_id')->nullable()->index(); // Leonardo generation ID
            $table->string('style_id'); // e.g. marble, nature, studio, arabic
            $table->string('status')->default('pending'); // pending, completed, failed
            $table->text('error')->nullable();
            $table->text('original_image_url');
            $table->text('enhanced_image_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enhancement_jobs');
    }
};
