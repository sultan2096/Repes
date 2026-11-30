<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->string('alt_fr')->nullable();
            $table->string('alt_en')->nullable();
            $table->string('caption_fr')->nullable();
            $table->string('caption_en')->nullable();
            $table->unsignedTinyInteger('position')->default(1);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('duration')->default(6000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
