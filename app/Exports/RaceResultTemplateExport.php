<?php

namespace App\Exports;

use App\Enums\RaceResultStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Template hasil lomba satu event. Kolom identitas (registration_id s/d kategori) hanya untuk dibaca;
 * panitia mengisi status dan finish_time. Peringkat tidak ada di template karena dihitung backend.
 * Semua sel dipaksa bertipe teks agar Excel tidak mengubah BIB berawalan nol atau waktu menjadi angka/tanggal.
 */
class RaceResultTemplateExport extends StringValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithEvents, WithHeadings, WithTitle
{
    public const HEADINGS = ['registration_id', 'bib', 'nama', 'kategori', 'status', 'finish_time'];

    public function __construct(private Event $event) {}

    /**
     * @return Collection<int, array<int, string|null>>
     */
    public function collection(): Collection
    {
        return Registration::query()
            ->where('event_id', $this->event->id)
            ->where('status', RegistrationStatus::VERIFIED->value)
            ->with(['runner:id,name', 'category.categoryType:id,name,distance_km', 'raceResult'])
            ->get()
            ->sort(fn (Registration $a, Registration $b): int => [
                (float) $a->category?->categoryType?->distance_km,
                (string) $a->category?->categoryType?->name,
            ] <=> [
                (float) $b->category?->categoryType?->distance_km,
                (string) $b->category?->categoryType?->name,
            ] ?: strnatcmp((string) $a->bib_number, (string) $b->bib_number))
            ->values()
            ->map(fn (Registration $registration): array => [
                $registration->id,
                $registration->bib_number,
                $registration->runner?->name,
                $registration->category?->categoryType?->name,
                $registration->raceResult?->status?->value,
                $registration->raceResult?->formatted_finish_time,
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
        return 'Race Results';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return array_fill_keys(['A', 'B', 'C', 'D', 'E', 'F'], NumberFormat::FORMAT_TEXT);
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max($sheet->getHighestRow(), 2);

                $sheet->freezePane('A2');
                $sheet->getStyle('A1:F1')->getFont()->setBold(true);
                $sheet->getStyle("A1:D{$lastRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFEFEFEF');

                $statusList = '"'.implode(',', array_column(RaceResultStatus::cases(), 'value')).'"';

                for ($row = 2; $row <= $lastRow; $row++) {
                    $validation = $sheet->getCell("E{$row}")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST)
                        ->setErrorStyle(DataValidation::STYLE_STOP)
                        ->setAllowBlank(true)
                        ->setShowDropDown(false)
                        ->setShowErrorMessage(true)
                        ->setErrorTitle('Status tidak valid')
                        ->setError('Pilih salah satu dari daftar status.')
                        ->setFormula1($statusList);
                }
            },
        ];
    }
}
