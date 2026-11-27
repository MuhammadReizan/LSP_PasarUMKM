<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $announcements = Announcement::published()
            ->when($request->jenis, fn ($q, $type) => $q->where('type', $type))
            ->ordered()
            ->paginate(9)
            ->withQueryString();

        return view('announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement): View
    {
        abort_unless($announcement->is_published && (! $announcement->published_at || $announcement->published_at->isPast()), 404);

        return view('announcements.show', [
            'announcement' => $announcement->load('author'),
            'others' => Announcement::published()->whereKeyNot($announcement->id)->ordered()->take(3)->get(),
        ]);
    }
}
