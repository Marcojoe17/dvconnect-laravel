<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type'); // single, shared, family
            $table->unsignedInteger('price'); // pesos per month
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->unsignedSmallInteger('size_sqm')->nullable();
            $table->string('status')->default('available'); // available, occupied
            $table->json('amenities')->nullable();
            $table->text('description')->nullable();
            $table->string('photo')->nullable(); // path under /public
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
