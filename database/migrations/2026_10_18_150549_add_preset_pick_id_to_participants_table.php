<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A name the organizer has set for someone to draw. Only the organizer
     * page shows it; players just see a normal spin.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('preset_pick_id')->nullable()->after('previous_pick_id')
                ->constrained('participants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preset_pick_id');
        });
    }
};
