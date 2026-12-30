<?php

namespace App\Exports;

use App\Models\Archive;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class TeamMemberTemplateExport implements FromCollection, WithHeadings, WithStyles
{
    protected array $filters;
    protected Collection $archives;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
        $this->archives = Archive::query()
            ->with('teamMembers')
            ->when(!empty($this->filters['search']), function ($query) {
                $query->where('project_name', 'like', '%' . $this->filters['search'] . '%');
            })
            ->when(!empty($this->filters['selectedPortfolio']), function ($query) {
                $query->where('portfolio', $this->filters['selectedPortfolio']);
            })
            ->when(!empty($this->filters['selectedYear']), function ($query) {
                $query->where('year', $this->filters['selectedYear']);
            })
            ->when(!empty($this->filters['selectedCompetition']), function ($query) {
                $query->whereHas('competitions', function ($q) {
                    $q->where('archive_competition.competition_id', $this->filters['selectedCompetition']);
                });
            })
            ->orderBy('id')
            ->get();
    }

    public function collection(): Collection
    {
        $rows = collect();
        $num = 1;

        foreach ($this->archives as $archive) {
            $members = $archive->teamMembers->values();
            $rowCount = max(10, $members->count());

            for ($i = 0; $i < $rowCount; $i++) {
                $member = $members->get($i);

                $rows->push([
                    $i === 0 ? $archive->id : '',           // A (hidden)
                    $i === 0 ? $num : '',                   // B (no)
                    $i === 0 ? $archive->project_name : '', // C (project_name)
                    $i === 0 ? $archive->group_name : '',   // D (group_name)
                    $i + 1,                                 // E (member_no)
                    $member?->name ?? '',                   // F (name)
                    $member?->role ?? '',                   // G (role)
                ]);
            }

            $num++;
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'archive_id',
            'No.',
            'Nama Projek',
            'Nama Kumpulan',
            'No.',
            'Nama Ahli',
            'Peranan',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $totalDataRows = $this->archives->sum(fn ($a) => max(10, $a->teamMembers->count()));
        $lastRow = max(2, $totalDataRows + 1);

        // Dark slate header for reference columns (A-E)
        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E293B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Indigo header for editable columns (F-G)
        $sheet->getStyle('F1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF4F46E5']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Light gray tint on reference columns (A-E)
        $sheet->getStyle("A2:E{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']],
        ]);

        // Thin borders on all cells
        $sheet->getStyle("A1:G{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCBD5E1'],
                ],
            ],
        ]);

        // Merge A, B, C, D across each project's block
        $currentRow = 2;
        foreach ($this->archives as $archive) {
            $rowCount = max(10, $archive->teamMembers->count());
            $startRow = $currentRow;
            $endRow = $currentRow + $rowCount - 1;

            $sheet->mergeCells("A{$startRow}:A{$endRow}");
            $sheet->mergeCells("B{$startRow}:B{$endRow}");
            $sheet->mergeCells("C{$startRow}:C{$endRow}");
            $sheet->mergeCells("D{$startRow}:D{$endRow}");

            $sheet->getStyle("A{$startRow}:D{$endRow}")->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'font' => ['bold' => true],
            ]);

            // Center 'no' and 'member_no'
            $sheet->getStyle("B{$startRow}:B{$endRow}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("E{$startRow}:E{$endRow}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // Medium bottom border to separate projects
            $sheet->getStyle("A{$endRow}:G{$endRow}")->applyFromArray([
                'borders' => [
                    'bottom' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['argb' => 'FF475569'],
                    ],
                ],
            ]);

            $currentRow = $endRow + 1;
        }

        // Hide column A (archive_id) from users
        $sheet->getColumnDimension('A')->setVisible(false);

        // Set column widths for visible columns (B-G)
        $sheet->getColumnDimension('B')->setWidth(8);
        $sheet->getColumnDimension('C')->setWidth(35);
        $sheet->getColumnDimension('D')->setWidth(25);
        $sheet->getColumnDimension('E')->setWidth(12);
        $sheet->getColumnDimension('F')->setWidth(32);
        $sheet->getColumnDimension('G')->setWidth(22);

        $sheet->freezePane('B2');

        return [];
    }
}
