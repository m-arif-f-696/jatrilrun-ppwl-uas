<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventGalleryImage;
use App\Models\Gallery;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Illuminate\Database\Seeder;

class GallerySeeder extends Seeder
{
    use CreatesDemoAssets;

    private const COLORS = ['#d83d00', '#171717', '#3e7652'];

    public function run(): void
    {
        Event::query()
            ->where('status', 'completed')
            ->get(['id', 'name', 'slug'])
            ->each(function (Event $event): void {
                $gallery = Gallery::query()->firstOrCreate(['event_id' => $event->id]);

                foreach (self::COLORS as $index => $color) {
                    $moment = $index + 1;
                    $path = $this->asset(
                        "event-gallery/demo/{$event->slug}-moment-{$moment}.svg",
                        $color,
                        'MOMENT '.sprintf('%02d', $moment),
                        1200,
                        900
                    );

                    EventGalleryImage::query()->firstOrCreate(
                        ['gallery_id' => $gallery->id, 'image_path' => $path],
                        [
                            'uploaded_by' => null,
                            'caption' => $event->name.' — momen race day '.$moment,
                        ]
                    );
                }
            });
    }
}
