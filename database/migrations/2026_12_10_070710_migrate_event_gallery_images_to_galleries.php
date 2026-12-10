<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $galleryIdsByEvent = [];
        $eventIds = DB::table('event_gallery_images')
            ->distinct()
            ->pluck('event_id')
            ->merge(DB::table('events')->where('status', 'completed')->pluck('id'))
            ->unique()
            ->values();

        foreach ($eventIds as $eventId) {
            $galleryId = (string) Str::uuid();
            $galleryIdsByEvent[$eventId] = $galleryId;

            DB::table('galleries')->insert([
                'id' => $galleryId,
                'event_id' => $eventId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('gallery_id')->constrained('galleries')->cascadeOnDelete();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->timestamps();
            $table->index(['gallery_id', 'created_at']);
        });

        DB::table('event_gallery_images')->orderBy('id')->chunk(500, function ($images) use ($galleryIdsByEvent): void {
            DB::table('gallery_images')->insert($images->map(fn (object $image): array => [
                'id' => $image->id,
                'gallery_id' => $galleryIdsByEvent[$image->event_id],
                'uploaded_by' => $image->uploaded_by,
                'image_path' => $image->image_path,
                'caption' => $image->caption,
                'created_at' => $image->created_at,
                'updated_at' => $image->updated_at,
            ])->all());
        });

        Schema::drop('event_gallery_images');
    }

    public function down(): void
    {
        Schema::create('event_gallery_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->timestamps();
            $table->index(['event_id', 'created_at']);
        });

        DB::table('gallery_images')
            ->join('galleries', 'gallery_images.gallery_id', '=', 'galleries.id')
            ->select([
                'gallery_images.id',
                'galleries.event_id',
                'gallery_images.uploaded_by',
                'gallery_images.image_path',
                'gallery_images.caption',
                'gallery_images.created_at',
                'gallery_images.updated_at',
            ])
            ->orderBy('gallery_images.id')
            ->chunk(500, function ($images): void {
                DB::table('event_gallery_images')->insert($images->map(fn (object $image): array => [
                    'id' => $image->id,
                    'event_id' => $image->event_id,
                    'uploaded_by' => $image->uploaded_by,
                    'image_path' => $image->image_path,
                    'caption' => $image->caption,
                    'created_at' => $image->created_at,
                    'updated_at' => $image->updated_at,
                ])->all());
            });

        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('galleries');
    }
};
