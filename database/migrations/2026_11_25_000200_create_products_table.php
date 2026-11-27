<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('umkm_name', 120);           // nama pelaku UMKM / produsen
            $table->string('umkm_city', 80)->nullable();
            $table->text('description');
            $table->unsignedInteger('price');            // rupiah, tanpa desimal
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight')->default(0); // gram
            $table->string('unit', 30)->default('pcs');
            $table->string('image')->nullable();         // path storage atau URL
            $table->string('video_url')->nullable();     // tautan YouTube
            $table->string('video_path')->nullable();    // file video unggahan (mp4/webm)
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
