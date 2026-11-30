<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('student_id')
                ->nullable()
                ->unique()
                ->after('role_id')
                ->constrained('students')
                ->nullOnDelete();
        });

        // A portal account only works once it knows which student row it is, so link the ones
        // that can be matched with certainty: the email must match one student, or the digits of
        // the phone must. Anything ambiguous or missing is left null for an admin to pick in the
        // account form rather than guessed here.
        $studentRoleId = DB::table('roles')->where('name', 'student')->value('id');

        if (! $studentRoleId) {
            return;
        }

        $students = DB::table('students')->whereNull('deleted_at')->get(['id', 'email', 'phone']);

        $byEmail = $students
            ->filter(fn ($student) => trim((string) $student->email) !== '')
            ->groupBy(fn ($student) => strtolower(trim($student->email)))
            ->map(fn ($group) => $group->count() === 1 ? $group->first()->id : null);

        $byPhone = $students
            ->filter(fn ($student) => preg_replace('/\D+/', '', (string) $student->phone) !== '')
            ->groupBy(fn ($student) => preg_replace('/\D+/', '', (string) $student->phone))
            ->map(fn ($group) => $group->count() === 1 ? $group->first()->id : null);

        $claimed = DB::table('users')->whereNotNull('student_id')->pluck('student_id')->flip();

        foreach (DB::table('users')->where('role_id', $studentRoleId)->whereNull('student_id')->get(['id', 'email', 'phone']) as $account) {
            $emailId = $byEmail[strtolower(trim((string) $account->email))] ?? null;
            $phoneId = $byPhone[preg_replace('/\D+/', '', (string) $account->phone)] ?? null;

            // When both keys hit, they must agree, otherwise the account is ambiguous.
            if ($emailId && $phoneId && $emailId !== $phoneId) {
                continue;
            }

            $studentId = $emailId ?: $phoneId;

            if (! $studentId || $claimed->has($studentId)) {
                continue;
            }

            DB::table('users')->where('id', $account->id)->update(['student_id' => $studentId]);
            $claimed->put($studentId, true);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });
    }
};
