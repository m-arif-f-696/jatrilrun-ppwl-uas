<?php

namespace App\Services\Registration;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

class BibNumberService
{
    public function assign(Registration $registration): string
    {
        if ($registration->bib_number !== null) {
            return $registration->bib_number;
        }

        return DB::transaction(function () use ($registration): string {
            $event = Event::query()->lockForUpdate()->findOrFail($registration->event_id);

            $registration->refresh();
            if ($registration->bib_number !== null) {
                return $registration->bib_number;
            }

            $event->increment('bib_last_number');
            $bibNumber = (string) $event->fresh()->bib_last_number;
            $registration->update(['bib_number' => $bibNumber]);

            return $bibNumber;
        });
    }
}
