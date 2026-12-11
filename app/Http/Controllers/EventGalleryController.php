<?php

namespace App\Http\Controllers;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventGalleryImage;
use App\Models\Gallery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventGalleryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($validated['search'] ?? '');
        $page = max((int) ($validated['page'] ?? 1), 1);

        $fetchGalleries = static function () use ($search) {
            return Gallery::query()
                ->whereHas('event', function (Builder $query) use ($search): void {
                    $query->where('status', 'completed')
                        ->when($search !== '', fn (Builder $eventQuery) => $eventQuery->whereLike('name', "%{$search}%"));
                })
                ->whereHas('images')
                ->with([
                    'event:id,name,slug',
                    'images' => fn (HasMany $query) => $query->oldest()->limit(1),
                ])
                ->withCount('images')
                ->latest()
                ->paginate(9)
                ->withQueryString();
        };

        $galleries = $search === ''
            ? Cache::remember("gallery:index:page:{$page}", now()->addMinutes(10), $fetchGalleries)
            : $fetchGalleries();
        $meta = [
            'current_page' => $galleries->currentPage(),
            'last_page' => $galleries->lastPage(),
            'total' => $galleries->total(),
        ];

        return view('gallery.index', compact('galleries', 'meta', 'search'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'completed', 404);

        $gallery = Cache::remember(
            "gallery:show:{$event->slug}",
            now()->addMinutes(10),
            fn (): Gallery => $event->gallery()->with('images')->firstOrFail()
        );
        $images = $gallery->images;

        return view('gallery.show', compact('event', 'gallery', 'images'));
    }

    public function manage(Request $request, Event $event): View
    {
        $this->authorizeManagement($request, $event);

        $gallery = $event->status === 'completed'
            ? $event->gallery()->firstOrCreate([])
            : null;
        $images = $gallery?->images()->latest()->get() ?? collect();
        $routePrefix = $request->user()->role === UserRole::SuperAdmin->value
            ? 'superadmin.events.gallery'
            : 'admin.events.gallery';
        $storeRoute = $routePrefix.'.store';

        return view('gallery.manage', compact('event', 'images', 'routePrefix', 'storeRoute'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeManagement($request, $event);

        if ($event->status !== 'completed') {
            return back()->withErrors([
                'event' => 'Foto hanya dapat ditambahkan setelah event berstatus selesai.',
            ]);
        }

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $gallery = $event->gallery()->firstOrCreate([]);
        $imagePath = $request->file('image')->store('event-gallery/'.$gallery->id, 'public');

        abort_if($imagePath === false, 500, 'Gambar gagal disimpan.');

        $gallery->images()->create([
            'uploaded_by' => $request->user()->id,
            'image_path' => $imagePath,
            'caption' => $validated['caption'] ?? null,
        ]);

        $this->forgetGalleryCache($event);

        $manageRoute = $request->user()->role === UserRole::SuperAdmin->value
            ? 'superadmin.events.gallery.manage'
            : 'admin.events.gallery.manage';

        return redirect()
            ->route($manageRoute, ['event' => $event->slug])
            ->with('status', 'Foto berhasil ditambahkan ke galeri.');
    }

    public function edit(Request $request, Event $event, EventGalleryImage $image): View
    {
        $this->authorizeManagement($request, $event);
        $image = $this->findGalleryImage($event, $image);
        $routePrefix = $request->user()->role === UserRole::SuperAdmin->value
            ? 'superadmin.events.gallery'
            : 'admin.events.gallery';

        return view('gallery.edit', compact('event', 'image', 'routePrefix'));
    }

    public function update(Request $request, Event $event, EventGalleryImage $image): RedirectResponse
    {
        $this->authorizeManagement($request, $event);
        $image = $this->findGalleryImage($event, $image);

        $validated = $request->validate([
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'caption' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        $disk = Storage::disk('public');
        $oldImagePath = $image->image_path;
        $newImagePath = $request->file('image')?->store('event-gallery/'.$image->gallery_id, 'public');

        abort_if($newImagePath === false, 500, 'Gambar gagal disimpan.');

        $attributes = ['caption' => $validated['caption']];

        if ($newImagePath !== null) {
            $attributes['image_path'] = $newImagePath;
        }

        $image->update($attributes);

        $this->forgetGalleryCache($event);

        $manageRoute = $request->user()->role === UserRole::SuperAdmin->value
            ? 'superadmin.events.gallery.manage'
            : 'admin.events.gallery.manage';

        $redirect = redirect()
            ->route($manageRoute, ['event' => $event->slug])
            ->with('status', 'Foto berhasil diperbarui.');

        if ($newImagePath !== null && $disk->exists($oldImagePath) && ! $disk->delete($oldImagePath)) {
            return $redirect->with('warning', 'Foto diperbarui, tetapi gambar lama gagal dihapus dari penyimpanan.');
        }

        return $redirect;
    }

    public function destroy(Request $request, Event $event, EventGalleryImage $image): RedirectResponse
    {
        $this->authorizeManagement($request, $event);
        $image = $this->findGalleryImage($event, $image);
        $imagePath = $image->image_path;
        $image->delete();

        $this->forgetGalleryCache($event);

        $manageRoute = $request->user()->role === UserRole::SuperAdmin->value
            ? 'superadmin.events.gallery.manage'
            : 'admin.events.gallery.manage';
        $redirect = redirect()
            ->route($manageRoute, ['event' => $event->slug])
            ->with('status', 'Foto berhasil dihapus dari galeri.');
        $disk = Storage::disk('public');

        if ($disk->exists($imagePath) && ! $disk->delete($imagePath)) {
            return $redirect->with('warning', 'Foto dihapus dari galeri, tetapi berkas gambar gagal dihapus dari penyimpanan.');
        }

        return $redirect;
    }

    private function forgetGalleryCache(Event $event): void
    {
        Cache::forget("gallery:show:{$event->slug}");

        $lastPage = max((int) ceil(Gallery::query()->count() / 9), 1);

        for ($page = 1; $page <= $lastPage + 1; $page++) {
            Cache::forget("gallery:index:page:{$page}");
        }
    }

    private function findGalleryImage(Event $event, EventGalleryImage $image): EventGalleryImage
    {
        return $event->gallery()->firstOrFail()->images()->findOrFail($image->getKey());
    }

    private function authorizeManagement(Request $request, Event $event): void
    {
        $user = $request->user();

        abort_unless(
            $user !== null && in_array($user->role, [UserRole::Admin->value, UserRole::SuperAdmin->value], true),
            403
        );

        if ($user->role === UserRole::SuperAdmin->value) {
            return;
        }

        abort_unless(
            $event->admins()
                ->where('admin_id', $user->id)
                ->whereIn('permission', [EventRole::Edit->value, EventRole::Leader->value])
                ->exists(),
            403
        );
    }
}
