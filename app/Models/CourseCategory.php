<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class CourseCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name_en',
        'name_kh',
        'program_id',
        'sort_order',
        'name_import',
        'semester_id',
        'academic_year_id',
        'extra_course',
        'penalty',
    ];

    protected $casts = [
        'program_id' => 'integer',
        'semester_id' => 'integer',
        'academic_year_id' => 'integer',
        'sort_order' => 'integer',
        'extra_course' => 'boolean',
        'penalty' => 'boolean',
    ];

    /**
     * Course Category has many Courses.
     */
    public function courses()
    {
        return $this->hasMany(
            Course::class,
            'category_id'
        );
    }

    /**
     * Course Category belongs to a Program.
     */
    public function program()
    {
        return $this->belongsTo(
            Program::class,
            'program_id'
        );
    }

    /**
     * Course Category belongs to a Semester.
     */
    public function semester()
    {
        return $this->belongsTo(
            Semester::class,
            'semester_id'
        );
    }

    /**
     * Course Category belongs to an Academic Year.
     *
     * course_categories.academic_year_id
     * references
     * academic_years.id
     */
    public function academicYear()
    {
        return $this->belongsTo(
            AcademicYear::class,
            'academic_year_id'
        );
    }

    /**
     * The academic years that run this category, from the yearly tick list.
     *
     * academic_year_course_category joins
     * course_categories.id to academic_years.id
     */
    public function academicYears(): BelongsToMany
    {
        return $this->belongsToMany(AcademicYear::class, 'academic_year_course_category')->withTimestamps();
    }

    /**
     * Every year this category shows up in: the tick list plus the single
     * course_categories.academic_year_id column the category form still writes.
     */
    public function allAcademicYears(): Collection
    {
        return $this->academicYears
            ->concat($this->academicYear ? [$this->academicYear] : [])
            ->unique('id')
            ->sortByDesc('from')
            ->values();
    }
}
