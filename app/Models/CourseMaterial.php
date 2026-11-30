<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseMaterial extends Model
{
    protected $fillable = [
        'course_id', 'study_group_id', 'title', 'note',
        'file_path', 'file_name', 'file_size', 'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function sizeLabel(): string
    {
        $bytes = (int) $this->file_size;

        return match (true) {
            $bytes >= 1048576 => number_format($bytes / 1048576, 1) . ' MB',
            $bytes >= 1024 => number_format($bytes / 1024) . ' KB',
            $bytes > 0 => $bytes . ' B',
            default => '—',
        };
    }

    /**
     * Materials a portal account may read: the course must be one of the student's own
     * enrollments, and a material tied to a study group is only for members of that group.
     *
     * @param  list<int>  $courseIds
     * @param  list<int>  $studyGroupIds
     */
    public function scopeForEnrollments(Builder $query, array $courseIds, array $studyGroupIds = []): Builder
    {
        $courseIds = array_values(array_filter(array_map('intval', $courseIds)));

        if ($courseIds === []) {
            return $query->whereRaw('1 = 0');
        }

        $groupIds = array_values(array_filter(array_map('intval', $studyGroupIds)));

        return $query
            ->whereIn('course_id', $courseIds)
            ->where(function ($query) use ($groupIds) {
                $query->whereNull('study_group_id');
                if ($groupIds !== []) {
                    $query->orWhereIn('study_group_id', $groupIds);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
