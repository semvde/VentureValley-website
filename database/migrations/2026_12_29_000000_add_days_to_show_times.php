<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('show_times', function (Blueprint $table) {
            $table->json('days')->nullable()->after('show_id');
        });

        // Bestaande showtijden golden voor elke dag
        DB::table('show_times')->update(['days' => json_encode([1, 2, 3, 4, 5, 6, 7])]);

        Schema::table('show_times', function (Blueprint $table) {
            $table->json('days')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('show_times', function (Blueprint $table) {
            $table->dropColumn('days');
        });
    }
};
