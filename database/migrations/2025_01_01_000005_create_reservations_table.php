<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('guest_id');
            $table->unsignedBigInteger('room_id');
            $table->timestamp('check_in');
            $table->timestamp('check_out');
            $table->enum('stay_type', ['NUIT', 'PASSAGE'])->default('NUIT');
            $table->integer('duration_hours')->nullable();
            $table->enum('status', ['CONFIRMEE', 'CHECKIN', 'CHECKOUT', 'NOSHOW', 'ANNULEE'])->default('CONFIRMEE');
            $table->decimal('total_amount', 10, 2);
            $table->enum('currency', ['EUR', 'FCFA', 'USD'])->default('FCFA');
            $table->boolean('is_walk_in')->default(false);
            $table->timestamps();

            $table->foreign('guest_id')->references('id')->on('guests')->cascadeOnDelete();
            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
