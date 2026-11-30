<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceRecorder
{
    /**
     * Record a single attendance punch for a student or employee, applying the
     * same toggle used by the on-screen scanner: first punch of the day is a
     * check-in, the next is a check-out, and later punches are ignored.
     *
     * @return array{action:string, message:string, name:string, remark?:string}
     */
    public function record(Student|Employee $person, Carbon $at, ?int $recorderId, ?int $campusId = null): array
    {
        $isStudent = $person instanceof Student;
        $identityColumn = $isStudent ? 'student_id' : 'employee_id';

        $name = $isStudent
            ? ($person->name_english ?: $person->name_khmer)
            : $person->fullName();

        $campusId = $campusId ?? $this->deriveCampus($person);

        return DB::transaction(function () use ($identityColumn, $person, $campusId, $at, $recorderId, $name) {
            $record = AttendanceRecord::query()
                ->where($identityColumn, $person->id)
                ->whereDate('attendance_date', $at->toDateString())
                ->lockForUpdate()
                ->first();

            if (!$record) {
                $lateness = $this->lateness($person, $at);
                $remark = $lateness['remark'];

                $record = AttendanceRecord::create([
                    $identityColumn => $person->id,
                    'campus_id' => $campusId,
                    'attendance_date' => $at->toDateString(),
                    'check_in_at' => $at,
                    'checked_in_by' => $recorderId,
                    'remark' => $remark,
                ]);

                AuditLog::record('checked_in', 'attendance', $record->id, "{$name} checked in");

                return [
                    'action' => 'checked_in',
                    'message' => "Checked in: {$name} at " . $at->format('g:i A')
                        . ($remark ? ' — ' . $remark . ($lateness['class_start'] ? ', class started ' . $lateness['class_start']->format('g:i A') : '') : ''),
                    'name' => $name,
                    'remark' => $remark,
                ];
            }

            if (!$record->check_out_at) {
                $record->update([
                    'check_out_at' => $at,
                    'checked_out_by' => $recorderId,
                    'campus_id' => $record->campus_id ?: $campusId,
                ]);

                AuditLog::record('checked_out', 'attendance', $record->id, "{$name} checked out");

                return [
                    'action' => 'checked_out',
                    'message' => "Checked out: {$name} at " . $at->format('g:i A'),
                    'name' => $name,
                ];
            }

            return [
                'action' => 'complete',
                'message' => "Attendance is already complete for {$name} today.",
                'name' => $name,
            ];
        });
    }

    private function deriveCampus(Student|Employee $person): ?int
    {
        if ($person instanceof Employee) {
            return $person->campus_id;
        }

        return $person->campus_id
            ?? $person->activeEnrollment()?->campus_id
            ?? $person->latestStudentCourse()?->campus_id;
    }

    /**
     * Who is late, and what the scanner can say about it.
     *
     * A student belongs to a class that starts at its own hour, so their check-in is judged against
     * that class (plus the grace period) rather than the centre workday an employee is held to.
     * Without a readable study time there is nothing to judge a student by, so they fall back to
     * the workday cutoff.
     *
     * @return array{remark: ?string, class_start: ?Carbon}
     */
    private function lateness(Student|Employee $person, Carbon $at): array
    {
        $classStart = $person instanceof Student ? $this->classStart($person, $at) : null;

        if ($classStart === null) {
            return ['remark' => $at->greaterThan($this->checkInCutoff($at)) ? 'Late' : null, 'class_start' => null];
        }

        $grace = max(0, (int) config('services.attendance_late.student_grace', 15));

        return [
            'remark' => $at->greaterThan($classStart->copy()->addMinutes($grace)) ? 'Late' : null,
            'class_start' => $classStart,
        ];
    }

    /**
     * The class start of the day, read out of the free-text study time the student's class carries.
     *
     * An enrollment names its group (or the batch it was made in), and a group may instead hold the
     * student directly, so all three are tried in that order.
     */
    private function classStart(Student $student, Carbon $at): ?Carbon
    {
        $enrollment = $student->activeEnrollment() ?? $student->latestStudentCourse();

        foreach ([
            $enrollment?->studyGroup?->study_time,
            $enrollment?->batch?->study_time,
            $student->studyGroups()->whereNotNull('study_time')->value('study_groups.study_time'),
        ] as $studyTime) {
            $start = $this->parseStartTime((string) $studyTime, $at);

            if ($start !== null) {
                return $start;
            }
        }

        return null;
    }

    /**
     * The opening hour of a study time written by hand, e.g. "6:00PM - 7:30PM" or "Morning 7:00–9:00".
     *
     * Only a token carrying minutes or an a.m./p.m. counts, so a code like "Batch 2026-A" is not read
     * as 20:00; an unmarked morning/afternoon word still decides which half of the day it is.
     */
    private function parseStartTime(string $studyTime, Carbon $day): ?Carbon
    {
        preg_match_all('~\b(\d{1,2})(?:\s*[:.]\s*(\d{2}))?\s*([ap]\.?m\.?)?~i', $studyTime, $tokens, PREG_SET_ORDER);

        foreach ($tokens as $token) {
            // A trailing unmatched group is dropped from the set, so read every part defensively.
            $hour = (int) ($token[1] ?? '');
            $minuteText = $token[2] ?? '';
            $minute = $minuteText === '' ? 0 : (int) $minuteText;

            if ($hour > 23 || $minute > 59 || ($minuteText === '' && empty($token[3]))) {
                continue;
            }

            $meridiem = strtolower(str_replace('.', '', (string) ($token[3] ?? '')));

            if ($meridiem === 'am') {
                $hour %= 12;
            } elseif ($meridiem === 'pm') {
                $hour += $hour < 12 ? 12 : 0;
            } elseif ($hour < 12 && preg_match('~\b(pm|p\.m\.?|afternoon|evening|night)\b~i', $studyTime)) {
                $hour += 12;
            }

            return $day->copy()->startOfDay()->setTime($hour, $minute);
        }

        return null;
    }

    /**
     * The centre workday cutoff (services.attendance_late.after, default 08:10) employees — and any
     * student with no class time to go by — are measured against. Times compare in the app timezone.
     */
    private function checkInCutoff(Carbon $at): Carbon
    {
        $cutoff = $at->copy()->startOfDay();
        $configured = trim((string) config('services.attendance_late.after', '08:10'));

        if (preg_match('/^(\d{1,2}):(\d{2})$/', $configured, $m)) {
            $cutoff = $cutoff->setTime((int) $m[1], (int) $m[2]);
        }

        return $cutoff;
    }
}
