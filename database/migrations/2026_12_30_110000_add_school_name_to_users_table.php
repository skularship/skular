<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi 2026-12-11 (permintaan Farhan, profiling awal): the place step asks the school (SMP/SMA/SMK) the mentee is
 * at now, or the one they aim for when the scholarship is for the next school level. Universities stay in
 * `users.campus_name`. `users.campus_is_target` tells whether that school/campus is the current or the aimed one.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('school_name', 120)->nullable()->after('campus_name');
            // True when the campus/school is the one aimed for (scholarship for the next level), false when it is the
            // current one; null for profiles answered before the place step (their campus kept its old meaning).
            $table->boolean('campus_is_target')->nullable()->after('school_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['school_name', 'campus_is_target']);
        });
    }
};
