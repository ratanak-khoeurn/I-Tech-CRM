<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_year_course', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['academic_year_id', 'course_id']);
        });

        // Carry the old one-category-per-year links into the pivot so every year keeps
        // offering the courses it already covered: both the category stored on the year
        // and any category that points back at the year.
        $years = DB::table('academic_years')->get(['id', 'course_category_id']);
        $categoryOfYear = DB::table('course_categories')->get(['id', 'academic_year_id'])
            ->groupBy(fn ($category) => (int) $category->academic_year_id);

        foreach ($years as $year) {
            $categoryIds = collect($categoryOfYear->get($year->id, collect())->pluck('id'))
                ->push($year->course_category_id)
                ->filter()
                ->unique();

            if ($categoryIds->isEmpty()) {
                continue;
            }

            $courseIds = DB::table('courses')
                ->whereIn('category_id', $categoryIds->all())
                ->whereNull('deleted_at')
                ->pluck('id');

            foreach ($courseIds as $courseId) {
                DB::table('academic_year_course')->insertOrIgnore([
                    'academic_year_id' => $year->id,
                    'course_id' => $courseId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_year_course');
    }
};
