<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Support\CampusContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $announcements = Announcement::with(['campus:id,name', 'author:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('audience'), fn ($q) => $q->where('audience', $request->string('audience')))
            ->orderByRaw("COALESCE(published_at, created_at) DESC")
            ->paginate(20)
            ->withQueryString();

        return view('announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('announcements.form', [
            'announcement' => new Announcement(['status' => 'draft', 'audience' => 'all']),
            'campuses' => CampusContext::manageableCampuses(request()->user()),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->rules($request);
        $data['created_by'] = $request->user()->id;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;

        $announcement = Announcement::create($data);

        AuditLog::record('created', 'announcement', $announcement->id, "Created announcement '{$announcement->title}'");

        return redirect()->route('announcements.index')->with('success', 'Announcement created.');
    }

    public function edit(Announcement $announcement)
    {
        return view('announcements.form', [
            'announcement' => $announcement,
            'campuses' => CampusContext::manageableCampuses(request()->user()),
        ]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $this->rules($request);

        // Publishing for the first time stamps the moment it went live; un-publishing keeps
        // the original date so re-publishing does not push the notice back to the top.
        $data['published_at'] = $announcement->published_at
            ?: ($data['status'] === 'published' ? now() : null);

        $announcement->update($data);

        AuditLog::record('updated', 'announcement', $announcement->id, "Updated announcement '{$announcement->title}'");

        return redirect()->route('announcements.index')->with('success', 'Announcement updated.');
    }

    public function toggle(Request $request, Announcement $announcement)
    {
        $status = $announcement->isPublished() ? 'draft' : 'published';

        $announcement->update([
            'status' => $status,
            'published_at' => $announcement->published_at ?: ($status === 'published' ? now() : null),
        ]);

        AuditLog::record($status === 'published' ? 'published' : 'unpublished', 'announcement', $announcement->id,
            ($status === 'published' ? 'Published' : 'Moved to draft') . " announcement '{$announcement->title}'");

        return back()->with('success', $status === 'published'
            ? 'Announcement is visible on the student portal.'
            : 'Announcement moved back to draft.');
    }

    public function destroy(Announcement $announcement)
    {
        $title = $announcement->title;
        $announcement->delete();

        AuditLog::record('deleted', 'announcement', $announcement->id, "Deleted announcement '{$title}'");

        return redirect()->route('announcements.index')->with('success', 'Announcement deleted.');
    }

    /**
     * A campus admin may only point a notice at their own campuses; null means centre-wide,
     * which everyone may publish.
     */
    private function rules(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'campus_id' => CampusContext::campusRules(false),
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);
    }
}
