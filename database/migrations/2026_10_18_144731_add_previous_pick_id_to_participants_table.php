<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the organizer gives someone a 2nd chance, the name they had drawn
     * is remembered here so the re-spin can land on someone else.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('previous_pick_id')->nullable()->after('group')
                ->constrained('participants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_pick_id');
        });
    }
};
