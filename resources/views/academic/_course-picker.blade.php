{{-- Category + course tick-list shared by the add modal and every edit modal.
     $pickerId identifies the form so a failed submit only re-ticks the boxes of the modal that was used.
     A course may only be ticked when its own category is ticked, which the page script enforces
     in the browser and AcademicYearController::rules() enforces again on save. --}}
@php
    $selectedCourses = collect($selectedIds ?? [])->map(fn ($id) => (string) $id)->all();
    $selectedCategories = collect($selectedCategoryIds ?? [])->map(fn ($id) => (string) $id)->all();
    $grouped = $courses
        ->sortBy(fn ($course) => [$course->category?->name_en ?: 'zzz', $course->name])
        ->groupBy(fn ($course) => $course->category_id ? (string) $course->category_id : '');
@endphp

<label class="form-label">
    Course categories &amp; courses
    <span class="text-muted small">(tick the categories this year runs, and the courses inside them)</span>
</label>

@if($courses->isEmpty() && $categories->isEmpty())
    <div class="alert alert-light border small mb-0">
        No course categories or courses exist yet. Add them under <strong>Course Categories</strong> and
        <strong>Courses</strong> first.
    </div>
@else
    <div class="border rounded p-2 bg-body-tertiary" style="max-height: 17rem; overflow-y: auto;">

        @foreach($categories as $category)
            @php $group = $grouped->get((string) $category->id, collect()); @endphp

            <div class="form-check mb-1">
                <input type="checkbox"
                       name="course_category_ids[]"
                       value="{{ $category->id }}"
                       class="form-check-input category-tick"
                       data-category="{{ $category->id }}"
                       id="category-{{ $pickerId }}-{{ $category->id }}"
                       @checked(in_array((string) $category->id, $selectedCategories, true))>

                <label class="form-check-label fw-semibold" for="category-{{ $pickerId }}-{{ $category->id }}">
                    {{ $category->name_en }}
                    <span class="text-muted small">({{ $group->count() }} course{{ $group->count() === 1 ? '' : 's' }})</span>
                </label>
            </div>

            @foreach($group as $course)
                <div class="form-check ms-4">
                    <input type="checkbox"
                           name="course_ids[]"
                           value="{{ $course->id }}"
                           class="form-check-input course-tick"
                           data-category="{{ $category->id }}"
                           id="course-{{ $pickerId }}-{{ $course->id }}"
                           @checked(in_array((string) $course->id, $selectedCourses, true))>

                    <label class="form-check-label" for="course-{{ $pickerId }}-{{ $course->id }}">
                        {{ $course->name }}
                        @if($course->code)<span class="text-muted small">({{ $course->code }})</span>@endif
                    </label>
                </div>
            @endforeach
        @endforeach

        @if($grouped->has(''))
            <div class="small text-muted fw-semibold text-uppercase mt-2 mb-1">No category yet</div>

            @foreach($grouped->get('') as $course)
                <div class="form-check ms-4">
                    <input type="checkbox"
                           name="course_ids[]"
                           value="{{ $course->id }}"
                           class="form-check-input course-tick"
                           data-category=""
                           id="course-{{ $pickerId }}-{{ $course->id }}"
                           @checked(in_array((string) $course->id, $selectedCourses, true))>

                    <label class="form-check-label" for="course-{{ $pickerId }}-{{ $course->id }}">
                        {{ $course->name }}
                        @if($course->code)<span class="text-muted small">({{ $course->code }})</span>@endif
                    </label>
                </div>
            @endforeach
        @endif

    </div>

    <div class="form-text">
        <span class="picker-count" data-picker="{{ $pickerId }}"></span>
    </div>
@endif

@error('course_category_ids')
    <div class="text-danger small mt-1">{{ $message }}</div>
@enderror

@error('course_ids')
    <div class="text-danger small mt-1">{{ $message }}</div>
@enderror
