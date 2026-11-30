<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Links a portal account to the CRM record it belongs to.
 *
 * Only one student row may claim an account's email or phone, so an ambiguous match returns
 * null and an admin picks the record on the account form instead of the app guessing.
 */
class StudentAccountMatcher
{
    public static function match(?string $email, ?string $phone): ?int
    {
        $emailKey = strtolower(trim((string) $email));
        $phoneKey = preg_replace('/\D+/', '', (string) $phone);

        if ($emailKey === '' && $phoneKey === '') {
            return null;
        }

        $hits = DB::table('students')
            ->whereNull('deleted_at')
            ->get(['id', 'email', 'phone'])
            ->filter(function (object $student) use ($emailKey, $phoneKey) {
                $emailHit = $emailKey !== '' && strtolower(trim((string) $student->email)) === $emailKey;
                $phoneHit = $phoneKey !== '' && preg_replace('/\D+/', '', (string) $student->phone) === $phoneKey;

                return $emailHit || $phoneHit;
            });

        return $hits->count() === 1 ? (int) $hits->first()->id : null;
    }
}
