<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\EventGalleryImage;
use App\Models\Gallery;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_gallery_only_shows_images_for_completed_events(): void
    {
        Storage::fake('public');
        $completedEvent = $this->createEvent('completed');
        $publishedEvent = $this->createEvent('published');
        $completedGallery = $this->createGallery($completedEvent);
        $publishedGallery = $this->createGallery($publishedEvent);
        $this->createImage($completedGallery, 'event-gallery/completed.svg', 'Finish line');
        $this->createImage($publishedGallery, 'event-gallery/published.svg', 'Not public yet');
        $this->createImage($completedGallery, 'event-gallery/completed-second.svg', 'Podium');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee($completedEvent->name)
            ->assertSee('Finish line')
            ->assertSee('2 foto dalam galeri')
            ->assertDontSee($publishedEvent->name);

        $this->get(route('gallery.show', ['event' => $completedEvent->slug]))
            ->assertOk()
            ->assertSee('Finish line')
            ->assertSee('Podium');

        $this->get(route('gallery.show', ['event' => $publishedEvent->slug]))
            ->assertNotFound();
    }

    public function test_public_gallery_search_and_pagination_operate_on_one_gallery_per_event(): void
    {
        Storage::fake('public');
        $events = [];

        for ($index = 1; $index <= 10; $index++) {
            $event = $this->createEvent('completed', 'Searchable Event '.$index);
            $gallery = $this->createGallery($event);
            $this->createImage($gallery, "event-gallery/{$index}-first.svg", 'First photo');
            $this->createImage($gallery, "event-gallery/{$index}-second.svg", 'Second photo');
            $events[] = $event;
        }

        $firstPage = $this->get(route('gallery.index', ['search' => 'Searchable']))
            ->assertOk()
            ->assertSee('Cari galeri event')
            ->assertSee('Sebelumnya');

        $firstPage->assertViewHas('galleries', function ($galleries): bool {
            return $galleries->count() === 9
                && $galleries->total() === 10
                && $galleries->every(fn (Gallery $gallery): bool => $gallery->images_count === 2);
        });

        $this->get(route('gallery.index', ['search' => 'Searchable', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('galleries', fn ($galleries): bool => $galleries->count() === 1 && $galleries->total() === 10);

        $this->get(route('gallery.index', ['search' => 'Searchable Event 10']))
            ->assertOk()
            ->assertSee($events[9]->name)
            ->assertViewHas('galleries', fn ($galleries): bool => $galleries->count() === 1 && $galleries->total() === 1);
    }

    public function test_public_gallery_escapes_caption_content(): void
    {
        Storage::fake('public');
        $event = $this->createEvent('completed');
        $gallery = $this->createGallery($event);
        $caption = "<script>alert('x')</script>";
        $this->createImage($gallery, 'event-gallery/caption.svg', $caption);

        $this->get(route('gallery.show', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee($caption, false);
    }

    public function test_edit_scoped_event_admin_can_upload_to_a_completed_event(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $this->assignAdmin($event, $admin, EventRole::Edit);

        $this->actingAs($admin)
            ->get(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('Tambah foto')
            ->assertSee(route('admin.events.gallery.store', ['event' => $event->slug]));

        $this->actingAs($admin)
            ->from(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), [
                'image' => UploadedFile::fake()->image('finish.jpg'),
                'caption' => 'Momen garis finis',
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertSessionHas('status', 'Foto berhasil ditambahkan ke galeri.');

        $this->actingAs($admin)
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), [
                'image' => UploadedFile::fake()->image('podium.jpg'),
                'caption' => 'Momen podium',
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]));

        $gallery = Gallery::query()->sole();
        $this->assertSame($event->id, $gallery->event_id);
        $this->assertSame(2, $gallery->images()->count());
        $uploadedImage = $gallery->images()->where('caption', 'Momen podium')->sole();
        $this->assertSame($admin->id, $uploadedImage->uploaded_by);
        $this->assertSame('Momen podium', $uploadedImage->caption);
        $gallery->images->each(fn (EventGalleryImage $image) => Storage::disk('public')->assertExists($image->image_path));
    }

    public function test_event_admin_can_edit_caption_and_replace_gallery_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $this->assignAdmin($event, $admin, EventRole::Edit);
        $gallery = $this->createGallery($event);
        $image = $this->createImage($gallery, 'event-gallery/original.svg', 'Caption lama');

        $this->actingAs($admin)
            ->get(route('admin.events.gallery.edit', ['event' => $event->slug, 'image' => $image->id]))
            ->assertOk()
            ->assertSee('Edit foto galeri')
            ->assertSee(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $image->id]));

        $this->actingAs($admin)
            ->put(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $image->id]), [
                'caption' => 'Caption diperbarui',
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]));

        $this->assertSame('Caption diperbarui', $image->fresh()->caption);
        $this->assertSame('event-gallery/original.svg', $image->fresh()->image_path);
        Storage::disk('public')->assertExists('event-gallery/original.svg');

        $this->actingAs($admin)
            ->put(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $image->id]), [
                'image' => UploadedFile::fake()->image('replacement.jpg'),
                'caption' => 'Caption foto baru',
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertSessionHas('status', 'Foto berhasil diperbarui.');

        $image->refresh();
        $this->assertSame('Caption foto baru', $image->caption);
        $this->assertNotSame('event-gallery/original.svg', $image->image_path);
        Storage::disk('public')->assertMissing('event-gallery/original.svg');
        Storage::disk('public')->assertExists($image->image_path);
    }

    public function test_event_admin_can_delete_gallery_image_and_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $this->assignAdmin($event, $admin, EventRole::Edit);
        $image = $this->createImage($this->createGallery($event), 'event-gallery/delete.svg', 'Hapus saya');

        $this->actingAs($admin)
            ->get(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee(route('admin.events.gallery.edit', ['event' => $event->slug, 'image' => $image->id]))
            ->assertSee(route('admin.events.gallery.destroy', ['event' => $event->slug, 'image' => $image->id]));

        $this->actingAs($admin)
            ->delete(route('admin.events.gallery.destroy', ['event' => $event->slug, 'image' => $image->id]))
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertSessionHas('status', 'Foto berhasil dihapus dari galeri.');

        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing('event-gallery/delete.svg');
    }

    public function test_gallery_image_actions_require_permission_and_match_the_event(): void
    {
        Storage::fake('public');
        $viewer = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $foreignEvent = $this->createEvent('completed');
        $this->assignAdmin($event, $viewer, EventRole::View);
        $this->assignAdmin($event, $otherAdmin, EventRole::Edit);
        $image = $this->createImage($this->createGallery($event), 'event-gallery/protected.svg', 'Protected');
        $foreignImage = $this->createImage($this->createGallery($foreignEvent), 'event-gallery/foreign.svg', 'Foreign');
        $updatePayload = ['caption' => 'Tidak boleh diubah'];

        $this->actingAs($viewer)
            ->put(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $image->id]), $updatePayload)
            ->assertForbidden();

        $this->actingAs($viewer)
            ->delete(route('admin.events.gallery.destroy', ['event' => $event->slug, 'image' => $image->id]))
            ->assertForbidden();

        $this->actingAs($otherAdmin)
            ->put(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $foreignImage->id]), $updatePayload)
            ->assertNotFound();

        $this->actingAs($otherAdmin)
            ->delete(route('admin.events.gallery.destroy', ['event' => $event->slug, 'image' => $foreignImage->id]))
            ->assertNotFound();

        $this->assertSame('Protected', $image->fresh()->caption);
        $this->assertSame('Foreign', $foreignImage->fresh()->caption);
        $this->assertDatabaseCount('gallery_images', 2);
        Storage::disk('public')->assertExists('event-gallery/protected.svg');
        Storage::disk('public')->assertExists('event-gallery/foreign.svg');
    }

    public function test_super_admin_can_delete_gallery_image(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $event = $this->createEvent('completed');
        $image = $this->createImage($this->createGallery($event), 'event-gallery/super-admin-delete.svg', 'Superadmin');

        $this->actingAs($superAdmin)
            ->delete(route('superadmin.events.gallery.destroy', ['event' => $event->slug, 'image' => $image->id]))
            ->assertRedirect(route('superadmin.events.gallery.manage', ['event' => $event->slug]))
            ->assertSessionHas('status', 'Foto berhasil dihapus dari galeri.');

        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing('event-gallery/super-admin-delete.svg');
    }

    public function test_super_admin_can_upload_to_any_completed_event(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $event = $this->createEvent('completed');

        $this->actingAs($superAdmin)
            ->get(route('superadmin.events.gallery.manage', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('Tambah foto');

        $this->actingAs($superAdmin)
            ->post(route('superadmin.events.gallery.store', ['event' => $event->slug]), [
                'image' => UploadedFile::fake()->image('finish.png'),
            ])
            ->assertRedirect(route('superadmin.events.gallery.manage', ['event' => $event->slug]));

        $gallery = Gallery::query()->sole();
        $this->assertSame($event->id, $gallery->event_id);
        $this->assertSame($superAdmin->id, $gallery->images()->sole()->uploaded_by);
        Storage::disk('public')->assertExists($gallery->images()->sole()->image_path);
    }

    public function test_view_only_and_unassigned_event_admin_cannot_upload_images(): void
    {
        Storage::fake('public');
        $event = $this->createEvent('completed');
        $viewer = User::factory()->create(['role' => UserRole::Admin->value]);
        $unassignedAdmin = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherEvent = $this->createEvent('completed');
        $this->assignAdmin($event, $viewer, EventRole::View);
        $this->assignAdmin($otherEvent, $unassignedAdmin, EventRole::Edit);
        $payload = ['image' => UploadedFile::fake()->image('finish.jpg')];

        $this->actingAs($viewer)
            ->get(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), $payload)
            ->assertForbidden();

        $this->actingAs($unassignedAdmin)
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('galleries', 0);
        $this->assertDatabaseCount('gallery_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_cannot_add_images_until_event_is_completed(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('published');
        $this->assignAdmin($event, $admin, EventRole::Leader);

        $this->actingAs($admin)
            ->get(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('Galeri dibuka setelah event selesai.')
            ->assertDontSee('name="image"', false);

        $this->actingAs($admin)
            ->from(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), [
                'image' => UploadedFile::fake()->image('finish.jpg'),
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertSessionHasErrors('event');

        $this->assertDatabaseCount('galleries', 0);
        $this->assertDatabaseCount('gallery_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $this->assignAdmin($event, $admin, EventRole::Edit);

        $this->actingAs($admin)
            ->post(route('admin.events.gallery.store', ['event' => $event->slug]), [
                'image' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('galleries', 0);
        $this->assertDatabaseCount('gallery_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_gallery_management_redirects_guests_to_login(): void
    {
        $event = $this->createEvent('completed');

        $this->get(route('admin.events.gallery.manage', ['event' => $event->slug]))
            ->assertRedirect(route('login'));
    }

    public function test_public_gallery_cache_is_populated_and_invalidated_on_admin_changes(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent('completed');
        $this->assignAdmin($event, $admin, EventRole::Edit);
        $gallery = $this->createGallery($event);
        $image = $this->createImage($gallery, 'event-gallery/cached.svg', 'Caption awal');

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Caption awal');

        $this->get(route('gallery.show', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('Caption awal');

        $this->assertTrue(Cache::has('gallery:index:page:1'));
        $this->assertTrue(Cache::has("gallery:show:{$event->slug}"));

        $this->actingAs($admin)
            ->put(route('admin.events.gallery.update', ['event' => $event->slug, 'image' => $image->id]), [
                'caption' => 'Caption baru setelah edit',
            ])
            ->assertRedirect(route('admin.events.gallery.manage', ['event' => $event->slug]));

        $this->assertFalse(Cache::has('gallery:index:page:1'));
        $this->assertFalse(Cache::has("gallery:show:{$event->slug}"));

        $this->get(route('gallery.index'))
            ->assertOk()
            ->assertSee('Caption baru setelah edit')
            ->assertDontSee('Caption awal');

        $this->get(route('gallery.show', ['event' => $event->slug]))
            ->assertOk()
            ->assertSee('Caption baru setelah edit')
            ->assertDontSee('Caption awal');
    }

    private function createEvent(string $status, ?string $name = null): Event
    {
        return Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => $name ?? 'Gallery Event '.uniqid(),
            'slug' => Str::slug(($name ?? 'gallery-event').'-'.uniqid()),
            'type' => 'run',
            'start_date' => now()->subDays(3),
            'end_date' => now()->subDay(),
            'status' => $status,
        ]);
    }

    private function assignAdmin(Event $event, User $admin, EventRole $permission): void
    {
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => $permission->value,
        ]);
    }

    private function createGallery(Event $event): Gallery
    {
        return Gallery::query()->create(['event_id' => $event->id]);
    }

    private function createImage(Gallery $gallery, string $path, string $caption): EventGalleryImage
    {
        Storage::disk('public')->put($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        return $gallery->images()->create([
            'image_path' => $path,
            'caption' => $caption,
        ]);
    }
}
