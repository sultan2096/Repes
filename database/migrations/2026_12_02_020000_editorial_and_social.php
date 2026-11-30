<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('id');
            $table->string('category')->nullable()->after('image');
            $table->string('author_name')->nullable()->after('author_id');
        });

        Schema::create('social_links', function (Blueprint $table) {
            $table->id();
            $table->string('network');
            $table->string('url');
            $table->unsignedTinyInteger('position')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_links');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['slug', 'category', 'author_name']);
        });
    }
};
