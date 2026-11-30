<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\CourseCategory;
use App\Models\Program;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseCategoryController extends Controller
{
    /**
     * Display course categories.
     */
    public function index()
    {
        // Course categories
        $categories = CourseCategory::with([
            'program',
            'semester',
            'academicYear',
            'academicYears'
        ])
            ->latest()
            ->paginate(10);

        // Programs for dropdown
        $programs = Program::orderBy('name')->get();

        // Semesters for dropdown
        $semesters = Semester::orderBy('name')->get();

        // Academic years for dropdown
        $academicYears = AcademicYear::orderByDesc('from')->get();

        return view('academic.course_category', compact(
            'categories',
            'programs',
            'semesters',
            'academicYears'
        ));
    }

    /**
     * Store a course category.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:255|unique:course_categories,code',
            'name_en' => 'required|string|max:255',
            'name_kh' => 'nullable|string|max:255',
            'program_id' => 'nullable|exists:programs,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'sort_order' => 'nullable|integer|min:0',
            'name_import' => 'nullable|string|max:255',
            'extra_course' => 'nullable|boolean',
            'penalty' => 'nullable|boolean',
        ]);

        $category = CourseCategory::create([
            'code' => $validated['code'],
            'name_en' => $validated['name_en'],
            'name_kh' => $validated['name_kh'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'semester_id' => $validated['semester_id'] ?? null,
            'academic_year_id' => $validated['academic_year_id'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'name_import' => $validated['name_import'] ?? null,
            'extra_course' => $request->boolean('extra_course'),
            'penalty' => $request->boolean('penalty'),
        ]);

        $this->applyYearLink($category, (int) $validated['academic_year_id']);

        return back()->with(
            'success',
            'Course category created successfully.'
        );
    }

    /**
     * Update a course category.
     */
    public function update(Request $request, $id)
    {
        $category = CourseCategory::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:255|unique:course_categories,code,' . $category->id,
            'name_en' => 'required|string|max:255',
            'name_kh' => 'nullable|string|max:255',
            'program_id' => 'nullable|exists:programs,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'sort_order' => 'nullable|integer|min:0',
            'name_import' => 'nullable|string|max:255',
            'extra_course' => 'nullable|boolean',
            'penalty' => 'nullable|boolean',
        ]);

        $category->update([
            'code' => $validated['code'],
            'name_en' => $validated['name_en'],
            'name_kh' => $validated['name_kh'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'semester_id' => $validated['semester_id'] ?? null,
            'academic_year_id' => $validated['academic_year_id'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'name_import' => $validated['name_import'] ?? null,
            'extra_course' => $request->boolean('extra_course'),
            'penalty' => $request->boolean('penalty'),
        ]);

        $this->applyYearLink($category, (int) $validated['academic_year_id']);

        return back()->with(
            'success',
            'Course category updated successfully.'
        );
    }

    /**
     * Delete a course category.
     */
    public function destroy($id)
    {
        $category = CourseCategory::findOrFail($id);

        $category->delete();

        return back()->with(
            'success',
            'Course category deleted successfully.'
        );
    }

    /**
     * The category form picks one academic year while the Academic Years page ticks many, so
     * this writes the pick into the tick list too and both pages show the same assignment.
     * A year that already keeps its own course list also takes this category's courses, which
     * is what ticking a category does on the Academic Years page.
     */
    private function applyYearLink(CourseCategory $category, int $academicYearId): void
    {
        DB::transaction(function () use ($category, $academicYearId) {
            $category->academicYears()->syncWithoutDetaching([$academicYearId]);

            $year = AcademicYear::find($academicYearId);

            if ($year && $year->courses()->exists()) {
                $year->courses()->syncWithoutDetaching(
                    $category->courses()->pluck('courses.id')->all()
                );
            }
        });
    }
}
