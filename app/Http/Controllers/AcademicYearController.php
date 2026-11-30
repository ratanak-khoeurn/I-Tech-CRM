<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Support\CampusContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    /**
     * Display a listing of academic years.
     */
    public function index(Request $request)
    {
        $query = AcademicYear::with(['campus', 'courseCategory', 'courses', 'courseCategories']);

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('academic_year', 'like', "%$q%")
                    ->orWhereHas('campus', fn ($c) => $c->where('name', 'like', "%$q%"))
                    ->orWhereHas('courseCategories', fn ($c) => $c->where('name_en', 'like', "%$q%"));
            });
        }
        if ($request->filled('campus_id')) {
            $query->where('campus_id', $request->integer('campus_id'));
        }
        if ($request->filled('course_category_id')) {
            $categoryId = $request->integer('course_category_id');
            // A year can hold many categories now, but the legacy single link still counts.
            $query->where(function ($w) use ($categoryId) {
                $w->where('course_category_id', $categoryId)
                    ->orWhereHas('courseCategories', fn ($c) => $c->where('course_categories.id', $categoryId));
            });
        }
        if ($request->filled('current_year')) {
            $query->where('current_year', $request->boolean('current_year'));
        }

        $academicYears = $query->orderByDesc('from')->paginate(10)->withQueryString();

        // Get campuses
        $campuses = Campus::orderBy('name')->get();

        // Get course categories
        $categories = CourseCategory::orderBy('name_en')->get();

        // Courses are ticked per year, so both the table and the modals need the full list.
        $courses = Course::with('category:id,name_en')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'category_id', 'program_id']);

        return view('academic.academic_year', compact(
            'academicYears',
            'campuses',
            'categories',
            'courses'
        ));
    }

    /**
     * Store a new academic year.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules($request));

        DB::transaction(function () use ($validated) {

            if (!empty($validated['current_year'])) {
                AcademicYear::where(
                    'campus_id',
                    $validated['campus_id']
                )->update([
                            'current_year' => false
                        ]);
            }

            $academicYear = AcademicYear::create([
                'from' => $validated['from'],
                'to' => $validated['to'],
                'campus_id' => $validated['campus_id'],
                'academic_year' => $validated['academic_year'],
                'current_year' => !empty($validated['current_year']),
            ]);

            $this->applySelections($academicYear, $validated);
        });

        return back()->with(
            'success',
            'Academic year created successfully.'
        );
    }

    /**
     * Update an academic year.
     */
    public function update(Request $request, $id)
    {
        $academicYear = AcademicYear::findOrFail($id);

        $validated = $request->validate($this->rules($request));

        DB::transaction(function () use ($validated, $academicYear) {

            if (!empty($validated['current_year'])) {
                AcademicYear::where(
                    'campus_id',
                    $validated['campus_id']
                )
                    ->where('id', '!=', $academicYear->id)
                    ->update([
                        'current_year' => false
                    ]);
            }

            $academicYear->update([
                'from' => $validated['from'],
                'to' => $validated['to'],
                'campus_id' => $validated['campus_id'],
                'academic_year' => $validated['academic_year'],
                'current_year' => !empty($validated['current_year']),
            ]);

            $this->applySelections($academicYear, $validated);
        });

        return back()->with(
            'success',
            'Academic year updated successfully.'
        );
    }

    /**
     * Delete an academic year for good.
     *
     * The model carries SoftDeletes, so a plain delete() only stamps deleted_at and the row
     * stays in the database. That is not what this page means by delete, so the row is removed
     * outright - but only while nothing else still points at it, because MySQL would answer a
     * blocked link by silently nulling the semester or study group instead of warning anyone.
     */
    public function destroy($id)
    {
        $academicYear = AcademicYear::withTrashed()->findOrFail($id);

        $inUse = [
            'semester' => DB::table('semesters')->where('academic_year_id', $academicYear->id)->pluck('name')->all(),
            'study group' => DB::table('study_groups')->where('academic_year_id', $academicYear->id)->pluck('name')->all(),
            'course category' => DB::table('course_categories')->where('academic_year_id', $academicYear->id)->pluck('name_en')->all(),
        ];

        $blockers = collect($inUse)
            ->filter(fn (array $names) => $names !== [])
            ->map(fn (array $names, string $kind) => count($names) . ' '
                . Str::plural($kind, count($names))
                . ' (' . implode(', ', array_slice($names, 0, 3)) . (count($names) > 3 ? ', ...' : '') . ')')
            ->values()
            ->all();

        if ($blockers) {
            return back()->with(
                'error',
                'Academic year "' . $academicYear->academic_year . '" is still used by '
                    . implode(', ', $blockers) . '. Re-point them to another academic year first.'
            );
        }

        $label = $academicYear->academic_year;

        DB::transaction(function () use ($academicYear) {
            $academicYear->courses()->detach();
            $academicYear->courseCategories()->detach();
            $academicYear->forceDelete();
        });

        return back()->with(
            'success',
            'Academic year "' . $label . '" deleted.'
        );
    }

    /**
     * Shared by store() and update(). A year keeps many categories and many courses, and
     * unticking every box is allowed: it means the year simply has no list yet.
     */
    private function rules(Request $request): array
    {
        return [
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
            'campus_id' => CampusContext::campusRules(),
            'academic_year' => 'required|string|max:50',
            'current_year' => 'nullable|boolean',
            'course_category_ids' => ['nullable', 'array'],
            'course_category_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('course_categories', 'id'),
            ],
            'course_ids' => [
                'nullable',
                'array',
                function ($attribute, $value, $fail) use ($request) {
                    $courseIds = collect($value ?? [])->map(fn ($id) => (int) $id)->filter()->all();

                    if (! $courseIds) {
                        return;
                    }

                    $tickedCategories = collect($request->input('course_category_ids', []))
                        ->map(fn ($id) => (int) $id)
                        ->all();

                    $orphans = DB::table('courses')
                        ->whereIn('id', $courseIds)
                        ->whereNotNull('category_id')
                        ->get(['name', 'category_id'])
                        ->reject(fn ($course) => in_array((int) $course->category_id, $tickedCategories, true))
                        ->pluck('name')
                        ->all();

                    if ($orphans) {
                        $fail('Tick the course category of every selected course: ' . implode(', ', $orphans) . '.');
                    }
                },
            ],
            'course_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('courses', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Writes both tick lists, then keeps academic_years.course_category_id pointing at one of
     * them because the semester and student pages still render that single label.
     */
    private function applySelections(AcademicYear $academicYear, array $validated): void
    {
        $categoryIds = CourseCategory::whereIn('id', $validated['course_category_ids'] ?? [])
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $academicYear->courseCategories()->sync($categoryIds);
        $academicYear->courses()->sync($validated['course_ids'] ?? []);

        $label = (int) $academicYear->course_category_id;

        if (! in_array($label, $categoryIds, true)) {
            $academicYear->forceFill(['course_category_id' => $categoryIds[0] ?? null])->save();
        }

        $this->adoptHomelessCategories($academicYear, $categoryIds);
    }

    /**
     * A ticked category whose own academic_year_id is empty, or points at a deleted year, would
     * still read as unassigned on the Course Categories page, so this year takes it over.
     * Categories that already belong to another live year are left alone: a year can run many
     * categories and the category form owns that single link.
     */
    private function adoptHomelessCategories(AcademicYear $academicYear, array $categoryIds): void
    {
        if (! $categoryIds) {
            return;
        }

        $claimedYears = DB::table('course_categories')
            ->whereIn('id', $categoryIds)
            ->whereNotNull('academic_year_id')
            ->pluck('academic_year_id')
            ->all();

        $liveYears = AcademicYear::whereIn('id', $claimedYears ?: [0])->pluck('id')->all();

        CourseCategory::whereIn('id', $categoryIds)
            ->where(function ($query) use ($liveYears) {
                $query->whereNull('academic_year_id')
                    ->orWhereNotIn('academic_year_id', $liveYears ?: [0]);
            })
            ->update(['academic_year_id' => $academicYear->id]);
    }
}
