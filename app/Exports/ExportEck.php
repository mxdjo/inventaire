<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as DateExcel;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Présentation commune des exports : en-têtes en gras, filtre automatique,
 * première ligne figée, largeurs automatiques et vraies dates Excel.
 */
abstract class ExportEck implements ShouldAutoSize, WithColumnFormatting, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /** @var array<int, string> Lettres des colonnes de type date (jj/mm/aaaa). */
    protected array $colonnesDate = [];

    /** @var array<int, string> Lettres des colonnes de type date et heure. */
    protected array $colonnesDateHeure = [];

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->colonnesDate as $col) {
            $formats[$col] = 'dd/mm/yyyy';
        }
        foreach ($this->colonnesDateHeure as $col) {
            $formats[$col] = 'dd/mm/yyyy hh:mm';
        }

        return $formats ?: ['A' => NumberFormat::FORMAT_GENERAL];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $feuille = $event->sheet->getDelegate();
                $feuille->setAutoFilter($feuille->calculateWorksheetDimension());
            },
        ];
    }

    /** Date au fuseau de l'application, convertie en date Excel (ou cellule vide). */
    protected function date(mixed $valeur): float|string
    {
        if (! $valeur) {
            return '';
        }
        $date = Carbon::parse($valeur)->timezone(config('app.timezone'));

        return DateExcel::dateTimeToExcel($date->toDateTime());
    }
}
