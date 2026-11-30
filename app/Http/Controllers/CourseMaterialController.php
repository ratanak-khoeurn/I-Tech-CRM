<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\StudyGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CourseMaterialController extends Controller
{
    public function index(Request $request)
    {
        $materials = CourseMaterial::with(['course:id,name,code', 'studyGroup:id,name', 'uploader:id,name'])
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', (int) $request->string('course_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->string('q')->trim()->toString() . '%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('note', 'like', $term));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('materials.index', [
            'materials' => $materials,
            'courses' => Course::orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Request $request)
    {
        return view('materials.form', [
            'material' => new CourseMaterial(),
            'courses' => Course::orderBy('name')->get(['id', 'name', 'code']),
            'studyGroups' => StudyGroup::orderBy('name')->get(['id', 'name', 'course_category_id']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'study_group_id' => ['nullable', 'integer', 'exists:study_groups,id'],
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', ...$this->fileRules()],
        ]);

        $data['file_path'] = $request->file('file')->store('materials', 'public');
        $data['file_name'] = $request->file('file')->getClientOriginalName();
        $data['file_size'] = $request->file('file')->getSize();
        $data['uploaded_by'] = $request->user()->id;
        unset($data['file']);

        if (!$data['file_path']) {
            return back()->withInput()->with('error', 'Failed to store the file.');
        }

        $material = CourseMaterial::create($data);

        AuditLog::record('uploaded', 'course_material', $material->id, "Uploaded material '{$material->title}'");

        return redirect()->route('materials.index')->with('success', 'Material uploaded.');
    }

    public function edit(CourseMaterial $material)
    {
        return view('materials.form', [
            'material' => $material,
            'courses' => Course::orderBy('name')->get(['id', 'name', 'code']),
            'studyGroups' => StudyGroup::orderBy('name')->get(['id', 'name', 'course_category_id']),
        ]);
    }

    public function update(Request $request, CourseMaterial $material)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'study_group_id' => ['nullable', 'integer', 'exists:study_groups,id'],
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', ...$this->fileRules()],
        ]);

        $oldPath = $material->file_path;
        unset($data['file']);

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('materials', 'public');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
            $data['file_size'] = $request->file('file')->getSize();
            $data['uploaded_by'] = $request->user()->id;

            if (!$data['file_path']) {
                return back()->withInput()->with('error', 'Failed to store the file.');
            }
        }

        $material->update($data);

        AuditLog::record('updated', 'course_material', $material->id, "Updated material '{$material->title}'");

        if (isset($data['file_path']) && $oldPath && $oldPath !== $data['file_path']) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('materials.index')->with('success', 'Material updated.');
    }

    public function download(CourseMaterial $material)
    {
        if (!Storage::disk('public')->exists($material->file_path)) {
            abort(404, 'File not found on disk.');
        }

        return Storage::disk('public')->download($material->file_path, $material->file_name);
    }

    public function destroy(CourseMaterial $material)
    {
        $path = $material->file_path;
        $title = $material->title;
        $id = $material->id;
        $material->delete();

        Storage::disk('public')->delete($path);

        AuditLog::record('deleted', 'course_material', $id, "Deleted material '{$title}'");

        return redirect()->route('materials.index')->with('success', 'Material deleted.');
    }

    private function fileRules(): array
    {
        return [
            'file',
            'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,jpg,jpeg,png,webp',
            'max:20000',
        ];
    }
}
