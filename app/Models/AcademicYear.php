<?php

namespace App\Models;

use App\Models\Concerns\CampusScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicYear extends Model
{
    use CampusScoped;
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'from',
        'to',
        'campus_id',
        'course_category_id',
        'academic_year',
        'current_year',
    ];

    protected $casts = [
        'from' => 'date',
        'to' => 'date',
        'campus_id' => 'integer',
        'course_category_id' => 'integer',
        'current_year' => 'boolean',
    ];

    /**
     * Academic Year belongs to a Campus.
     */
    public function campus()
    {
        return $this->belongsTo(
            Campus::class,
            'campus_id'
        );
    }

    /**
     * Academic Year belongs to a Course Category.
     */
    public function courseCategory()
    {
        return $this->belongsTo(
            CourseCategory::class,
            'course_category_id'
        );
    }

    /**
     * The courses this academic year runs. One year covers many courses, and a course can
     * repeat in later years, so the link lives in academic_year_course.
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'academic_year_course')
            ->withTimestamps();
    }

    /**
     * The course categories this academic year runs, alongside courses in its own pivot.
     * courseCategory() above stays as the single "primary" label other pages display.
     */
    public function courseCategories(): BelongsToMany
    {
        return $this->belongsToMany(CourseCategory::class, 'academic_year_course_category')
            ->withTimestamps();
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }
}
