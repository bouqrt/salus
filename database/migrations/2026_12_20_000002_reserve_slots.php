<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('active_slot')->nullable();
            $table->unique(['doctor_id', 'active_slot']);
            $table->unique(['user_id', 'active_slot']);
        });
        DB::table('appointments')->where('status', '!=', 'cancelled')->update(['active_slot' => DB::raw('appointment_date')]);
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['doctor_id', 'active_slot']);
            $table->dropUnique(['user_id', 'active_slot']);
            $table->dropColumn('active_slot');
        });
    }
};
