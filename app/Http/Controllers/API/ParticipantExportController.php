<?php

namespace App\Http\Controllers\API;

use App\Exports\ParticipantExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\ExportParticipantRequest;
use App\Models\Event;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ParticipantExportController extends Controller
{
    /**
     * Unduh data peserta umum satu event (.xlsx). Akses dijaga middleware EnsureEventAdminPermission pada route.
     */
    public function __invoke(ExportParticipantRequest $request, string $eventId): BinaryFileResponse
    {
        $event = Event::query()->findOrFail($eventId);

        return Excel::download(new ParticipantExport($event, $request->validated()), "participants-{$event->slug}.xlsx");
    }
}
