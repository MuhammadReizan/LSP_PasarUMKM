<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Use case admin: Mengelola pengumuman (menambah, mengubah, menghapus).
 */
class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $announcements = Announcement::with('author')
            ->when($request->q, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($request->jenis, fn ($q, $type) => $q->where('type', $type))
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        return view('admin.announcements.form', [
            'announcement' => new Announcement(['is_published' => true, 'type' => 'info']),
        ]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('announcements', 'public');
        }

        $announcement = Announcement::create($data);

        return redirect()->route('admin.announcements.index')->with('success', "Pengumuman \"{$announcement->title}\" diterbitkan.");
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', compact('announcement'));
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);

        // tanggal terbit dikosongkan saat edit = pertahankan tanggal lama
        if (blank($data['published_at'] ?? null)) {
            unset($data['published_at']);
        }

        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            $this->deleteFile($announcement->image);
            $data['image'] = null;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('announcements', 'public');
        }

        $announcement->update($data);

        return redirect()->route('admin.announcements.index')->with('success', "Pengumuman \"{$announcement->title}\" diperbarui.");
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->deleteFile($announcement->image);
        $announcement->delete();

        return back()->with('success', "Pengumuman \"{$announcement->title}\" dihapus.");
    }

    private function deleteFile(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}
