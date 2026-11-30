<?php

namespace App\Http\Controllers;

use App\Models\AlumniEvent;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * The student portal, in two shapes. A student-role account reads the one student record linked
 * to it, so every query is pinned to that row. The shared portal login has no linked record and
 * sees only what the centre publishes for everyone: announcements, events and the handouts.
 */
class StudentPortalController extends Controller
{
    public function dashboard(): View
    {
        $student = $this->viewer();

        return view('portal.dashboard', [
            'student' => $student,
            'enrollments' => $student ? $this->enrollments($student)->take(3) : new Collection(),
            'announcements' => $this->announcementsQuery($student)->take(4)->get(),
            'events' => $this->eventsQuery($student?->id, 3),
            'materials' => $this->materialsQuery($student)->take(4)->get(),
        ]);
    }

    public function courses(): View
    {
        $student = $this->student();

        return view('portal.courses', [
            'student' => $student,
            'enrollments' => $this->enrollments($student),
        ]);
    }

    public function events(): View
    {
        $student = $this->viewer();

        return view('portal.events', [
            'student' => $student,
            'events' => $this->eventsQuery($student?->id),
        ]);
    }

    public function announcements(): View
    {
        $student = $this->viewer();

        return view('portal.announcements', [
            'student' => $student,
            'announcements' => $this->announcementsQuery($student)->paginate(15),
        ]);
    }

    public function announcement(Request $request, Announcement $announcement): View
    {
        $student = $this->viewer();

        abort_unless($this->announcementsQuery($student)->whereKey($announcement->id)->exists(), 404);

        return view('portal.announcement', [
            'student' => $student,
            'announcement' => $announcement->load(['campus:id,name', 'author:id,name']),
        ]);
    }

    public function materials(Request $request): View
    {
        $student = $this->viewer();
        $courses = $this->courseChoices($student);
        $filter = (int) $request->input('course_id');

        $materials = $this->materialsQuery($student)
            ->when(in_array($filter, $courses->pluck('id')->map(fn ($id) => (int) $id)->all(), true),
                fn ($query) => $query->where('course_id', $filter))
            ->paginate(20)
            ->withQueryString();

        return view('portal.materials', [
            'student' => $student,
            'materials' => $materials,
            'courses' => $courses,
        ]);
    }

    public function download(CourseMaterial $material)
    {
        $student = $this->viewer();

        abort_unless($this->materialsQuery($student)->whereKey($material->id)->exists(), 404);

        if (!Storage::disk('public')->exists($material->file_path)) {
            abort(404, 'File not found on disk.');
        }

        return Storage::disk('public')->download($material->file_path, $material->file_name);
    }

    public function profile(): View
    {
        $student = $this->student();

        return view('portal.profile', [
            'student' => $student->load([
                'studentCourses.course:id,name,code',
                'educationHistories',
                'employmentHistories',
                'schoolClubs',
            ]),
        ]);
    }

    /** The student row this account is allowed to see. Only reachable for a personal account. */
    private function student(): Student
    {
        $student = Auth::user()->portalStudent();

        abort_if($student === null, 403, 'This account is not linked to a student record yet. Contact the centre administrator.');

        return $student;
    }

    /** The signed-in student, or null when the shared portal login is in use. */
    private function viewer(): ?Student
    {
        return Auth::user()->isSharedPortal() ? null : $this->student();
    }

    private function enrollments(Student $student): Collection
    {
        return $student->studentCourses()
            ->with([
                'course:id,name,code,description',
                'batch:id,name',
                'intake:id,name',
                'semester:id,name',
                'studyGroup:id,name,study_time,teacher_id',
                'campus:id,name',
            ])
            ->latest('id')
            ->get();
    }

    private function announcementsQuery(?Student $student)
    {
        return $student === null
            ? Announcement::forBroadcast()
            : Announcement::forStudent($student, $this->campusIds($student));
    }

    private function materialsQuery(?Student $student)
    {
        if ($student === null) {
            return CourseMaterial::with(['course:id,name,code', 'studyGroup:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        }

        $courseIds = $student->studentCourses()->pluck('course_id')->all();
        $groupIds = $student->studyGroups()->pluck('study_groups.id')->all();

        return CourseMaterial::with(['course:id,name,code', 'studyGroup:id,name'])
            ->forEnrollments($courseIds, $groupIds);
    }

    /**
     * Courses the material list may be narrowed to. The shared login browses every course, so a
     * handout uploaded for any class is reachable from it.
     *
     * @return SupportCollection<int, Course>
     */
    private function courseChoices(?Student $student): SupportCollection
    {
        if ($student === null) {
            return Course::orderBy('name')->get(['id', 'name']);
        }

        return $student->studentCourses()
            ->with('course:id,name')
            ->get()
            ->pluck('course')
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Events this account may see: anything staff has put in front of students or alumni.
     * Upcoming ones come first in date order, finished ones last in reverse order. The shared
     * login passes no student id, so no registration badge is loaded.
     */
    private function eventsQuery(?int $studentId, ?int $limit = null)
    {
        $events = AlumniEvent::query()
            ->whereIn('status', ['published', 'ongoing', 'completed'])
            ->with(['registrations' => fn ($query) => $query->select('id', 'alumni_event_id', 'student_id', 'status')
                ->where('student_id', $studentId ?? 0)])
            ->get();

        $upcoming = $events->filter(fn (AlumniEvent $event) => $event->start_datetime >= now())
            ->sortBy('start_datetime');
        $past = $events->filter(fn (AlumniEvent $event) => $event->start_datetime < now())
            ->sortByDesc('start_datetime');

        $ordered = $upcoming->concat($past)->values();

        return $limit ? $ordered->take($limit) : $ordered;
    }

    /** Home campus plus every campus the student has ever enrolled in. */
    private function campusIds(Student $student): array
    {
        $ids = array_filter([
            $student->campus_id,
            ...$student->studentCourses()->pluck('campus_id')->all(),
        ]);

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
