<?php

namespace App\Models;

use App\Models\Concerns\CampusScoped;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Announcement extends Model
{
    use CampusScoped;

    public const AUDIENCES = [
        'all' => 'Everyone',
        'students' => 'Current students',
        'alumni' => 'Alumni',
    ];

    protected $fillable = [
        'title', 'body', 'audience', 'campus_id', 'status', 'published_at', 'created_by',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'campus_id' => 'integer',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /** A campus-less notice belongs to every campus. */
    public static function campusScopeIncludesNull(): bool
    {
        return true;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** Marks the switch to published and stamps the moment it went live. */
    public function publish(): void
    {
        $this->update([
            'status' => 'published',
            'published_at' => $this->published_at ?: Carbon::now(),
        ]);
    }

    /**
     * What the shared portal login may read: published notices written for everyone or for
     * students. It has no stage and no campus of its own, so alumni-targeted notices stay out.
     */
    public static function forBroadcast(): Builder
    {
        return static::query()
            ->where('status', 'published')
            ->whereIn('audience', ['all', 'students'])
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * The announcements one portal account may read: published only, matching its stage, and
     * either centre-wide or pointing at one of the campuses that account belongs to.
     */
    public static function forStudent(Student $student, array $campusIds = []): Builder
    {
        $stageAudience = match ($student->student_stage) {
            'alumni' => 'alumni',
            'current_student' => 'students',
            default => null,
        };

        $campusIds = array_values(array_filter(array_map('intval', $campusIds)));

        return static::query()
            ->where('status', 'published')
            ->where(function (Builder $query) use ($stageAudience) {
                $query->where('audience', 'all');
                if ($stageAudience) {
                    $query->orWhere('audience', $stageAudience);
                }
            })
            ->where(function (Builder $query) use ($campusIds) {
                $query->whereNull('campus_id');
                if ($campusIds !== []) {
                    $query->orWhereIn('campus_id', $campusIds);
                }
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }
}
