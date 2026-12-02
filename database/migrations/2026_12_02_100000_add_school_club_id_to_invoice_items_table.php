<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            // A club fee is billed from a membership, not from a course fee structure, so the line
            // has to remember which club it came from. Without it, re-saving a student would stack a
            // second copy of the same price onto their invoice.
            $table->foreignId('school_club_id')->nullable()
                ->after('description')
                ->constrained('school_clubs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_club_id');
        });
    }
};
