<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('readings', function (Blueprint $t) {
            $t->unsignedInteger('count_motor')->default(0);
            $t->unsignedInteger('count_car')->default(0);
            $t->unsignedInteger('count_bus')->default(0);
            $t->unsignedInteger('count_truck')->default(0);
            $t->unsignedInteger('count_bicycle')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('readings', function (Blueprint $t) {
            $t->dropColumn(['count_motor', 'count_car', 'count_bus', 'count_truck', 'count_bicycle']);
        });
    }
};
