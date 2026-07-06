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
            $table->string('number')->unique();
            $table->integer('floor');
            $table->enum('type', ['SINGLE', 'DOUBLE', 'SUITE']);
            $table->enum('status', ['LIBRE', 'OCCUPEE', 'TRAVAUX', 'NETTOYAGE'])->default('LIBRE');
            $table->decimal('price', 10, 2);
            $table->enum('currency', ['EUR', 'FCFA', 'USD'])->default('FCFA');
            $table->uuid('guest_id')->nullable()->unique();
            $table->foreign('guest_id')->references('id')->on('guests')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
