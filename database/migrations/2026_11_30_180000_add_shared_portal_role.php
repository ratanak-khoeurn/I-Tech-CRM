<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A second portal role: one login handed to the whole centre instead of one account per student.
 * It shares the /portal screens but has no student record, so it only ever reads published,
 * centre-wide content. Adding it changes nothing for the existing per-student portal accounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->updateOrInsert(
            ['name' => 'student_portal'],
            [
                'display_name' => 'Student Portal (shared)',
                'description' => 'One login for all students: centre announcements, events and course materials. No personal records.',
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );
    }

    public function down(): void
    {
        $portalId = DB::table('roles')->where('name', 'student_portal')->value('id');

        if ($portalId === null) {
            return;
        }

        DB::table('users')->where('role_id', $portalId)->update([
            'role_id' => DB::table('roles')->where('name', 'student')->value('id'),
        ]);

        DB::table('roles')->where('id', $portalId)->delete();
    }
};
