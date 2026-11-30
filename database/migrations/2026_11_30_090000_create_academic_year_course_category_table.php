<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_year_course_category', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('course_category_id')->constrained('course_categories')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['academic_year_id', 'course_category_id']);
        });

        // Carry every existing year↔category link into the pivot so no year loses a category:
        // the categories that point at the year, the single category stored on the year, and the
        // categories of the courses already ticked in academic_year_course. A course without a
        // category owns nothing, which is why its row is simply skipped.
        $yearIds = DB::table('academic_years')->pluck('id');
        $pairs = collect();

        foreach (DB::table('course_categories')->get(['id', 'academic_year_id']) as $category) {
            $pairs->push([(int) $category->academic_year_id, (int) $category->id]);
        }

        foreach (DB::table('academic_years')->get(['id', 'course_category_id']) as $year) {
            $pairs->push([(int) $year->id, (int) $year->course_category_id]);
        }

        $courseCategories = DB::table('courses')->whereNotNull('category_id')->pluck('category_id', 'id');

        foreach (DB::table('academic_year_course')->get(['academic_year_id', 'course_id']) as $row) {
            $pairs->push([(int) $row->academic_year_id, (int) ($courseCategories[$row->course_id] ?? 0)]);
        }

        foreach ($pairs->filter(fn ($pair) => $pair[0] && $pair[1])->unique() as [$yearId, $categoryId]) {
            if (! $yearIds->contains($yearId)) {
                continue;
            }

            DB::table('academic_year_course_category')->insertOrIgnore([
                'academic_year_id' => $yearId,
                'course_category_id' => $categoryId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_year_course_category');
    }
};
