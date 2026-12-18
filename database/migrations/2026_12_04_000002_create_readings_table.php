<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('camera_id')->constrained()->cascadeOnDelete();
            $t->float('occupancy');
            $t->unsignedInteger('vehicle_count')->default(0);
            $t->string('level', 20);
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
