<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->string('imagekit_file_id');                 // عشان المسح من ImageKit
            $table->string('url', 500);
            $table->string('thumbnail_url', 500)->nullable();
            $table->boolean('is_cover')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['field_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_photos');
    }
};
