<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Export data peserta umum satu event (Participant Management), terpisah dari template Race Result.
 * Semua sel bertipe teks agar BIB/nomor telepon tidak diubah Excel dan isi sel tidak dibaca sebagai formula.
 * Data identitas sensitif (nomor identitas, kontak darurat) sengaja tidak diekspor.
 */
class ParticipantExport extends StringValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithHeadings, WithTitle
{
    public const HEADINGS = [
        'bib', 'nama', 'email', 'no_hp', 'gender', 'tanggal_lahir', 'kategori', 'status',
        'tanggal_daftar', 'check_in',
    ];

    /**
     * @param  array{category_id?: ?string, status?: ?string, search?: ?string}  $filters
     */
    public function __construct(private Event $event, private array $filters = []) {}

    /**
     * @return Collection<int, array<int, string|null>>
     */
    public function collection(): Collection
    {
        return Registration::query()
            ->where('event_id', $this->event->id)
            ->when($this->filters['category_id'] ?? null, fn (Builder $query, string $categoryId) => $query->where('category_id', $categoryId))
            ->when($this->filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($this->filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->whereLike('bib_number', "%{$search}%")
                    ->orWhereHas('runner', fn (Builder $runnerQuery) => $runnerQuery
                        ->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%"));
            }))
            ->with(['runner:id,name,email,phone_number', 'runner.runner:id,gender,date_of_birth', 'category.categoryType:id,name,distance_km', 'ticket:id,registration_id,checked_in'])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Registration $registration): array => [
                $registration->bib_number,
                $registration->runner?->name,
                $registration->runner?->email,
                $registration->runner?->phone_number,
                $registration->runner?->runner?->gender,
                $registration->runner?->runner?->date_of_birth,
                $registration->category?->categoryType?->name,
                $registration->status->value,
                $registration->created_at?->format('Y-m-d H:i'),
                $registration->ticket?->checked_in?->format('Y-m-d H:i'),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function title(): string
    {
        return 'Participants';
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getStyle('A1:J1')->getFont()->setBold(true);
            },
        ];
    }
}
