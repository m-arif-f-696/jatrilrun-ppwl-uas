<?php

namespace App\Http\Controllers\API;

use App\Exports\RaceResultTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\RaceResult\ImportRaceResultRequest;
use App\Http\Resources\RaceResultRowResource;
use App\Models\Event;
use App\Services\RaceResult\RaceResultImportService;
use App\Services\RaceResult\RaceResultService;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RaceResultController extends Controller
{
    public function __construct(
        private RaceResultImportService $importService,
        private RaceResultService $resultService,
    ) {}

    /**
     * Hasil lomba publik (tanpa login) untuk event yang sudah selesai.
     */
    public function index(string $slug): JsonResponse
    {
        $payload = $this->resultService->getPublicResults($slug);

        return RaceResultRowResource::collection($payload['results'])->additional([
            'message' => 'Hasil lomba berhasil diambil',
            'event' => [
                'id' => $payload['event']->id,
                'slug' => $payload['event']->slug,
                'name' => $payload['event']->name,
                'start_date' => $payload['event']->start_date,
                'end_date' => $payload['event']->end_date,
            ],
            'categories' => $payload['categories'],
        ])->response();
    }

    /**
     * Unduh template hasil lomba (.xlsx) berisi peserta terverifikasi event ini.
     * Akses dijaga middleware EnsureEventAdminPermission pada route.
     */
    public function export(string $eventId): BinaryFileResponse
    {
        $event = Event::query()->findOrFail($eventId);

        return Excel::download(new RaceResultTemplateExport($event), "race-results-{$event->slug}.xlsx");
    }

    /**
     * Periksa file hasil lomba tanpa menyimpan apa pun.
     */
    public function preview(ImportRaceResultRequest $request, string $eventId): JsonResponse
    {
        $event = Event::query()->findOrFail($eventId);

        return response()->json([
            'message' => 'File race result diperiksa',
            'data' => $this->importService->preview($event, $request->file('file')),
        ]);
    }

    /**
     * Simpan hasil lomba (menimpa hasil lama) dan tandai event selesai.
     */
    public function store(ImportRaceResultRequest $request, string $eventId): JsonResponse
    {
        $event = Event::query()->findOrFail($eventId);
        $result = $this->importService->import($event, $request->file('file'));

        return response()->json([
            'message' => 'Race result tersimpan dan event ditandai selesai',
            'data' => $result,
            'event_status' => $event->status,
        ]);
    }
}
