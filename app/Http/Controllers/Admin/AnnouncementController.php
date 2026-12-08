<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

/** Module 2 - Company announcements shown on employee dashboard */
class AnnouncementController extends Controller {
    public function index() {
        return view('admin.master.announcements', ['announcements' => Announcement::latest()->get()]);
    }

    public function store(Request $request) {
        $request->validate(['title' => 'required|string|max:255', 'body' => 'required|string']);
        Announcement::create([
            'company_id'   => auth()->user()->employee?->company_id ?? 1,
            'title'        => $request->title,
            'body'         => $request->body,
            'is_active'    => true,
            'published_at' => now(),
            'expires_at'   => $request->expires_at,
            'created_by'   => auth()->id(),
        ]);
        return back()->with('success', 'Announcement published.');
    }

    public function destroy(Announcement $announcement) {
        $announcement->delete();
        return back()->with('success', 'Announcement removed.');
    }
}
