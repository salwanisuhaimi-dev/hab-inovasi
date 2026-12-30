<?php

namespace App\Imports;

use App\Models\Archive;
use App\Models\TeamMember;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TeamMemberImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;
    public int $projectsUpdated = 0;

    public function collection(Collection $rows): void
    {
        $validArchiveIds = Archive::pluck('id')->map(fn ($id) => (int) $id)->flip();
        $currentArchiveId = null;
        $grouped = [];

        foreach ($rows as $row) {
            $rawArchiveId = $row['archive_id'] ?? null;

            if ($rawArchiveId !== null && trim((string) $rawArchiveId) !== '') {
                $currentArchiveId = (int) $rawArchiveId;

                if (isset($validArchiveIds[$currentArchiveId]) && !isset($grouped[$currentArchiveId])) {
                    $grouped[$currentArchiveId] = [];
                }
            }

            if ($currentArchiveId === null || !isset($validArchiveIds[$currentArchiveId])) {
                continue;
            }

            $name = trim((string) ($row['nama_ahli'] ?? ''));
            if ($name === '') {
                continue;
            }

            $role = trim((string) ($row['peranan'] ?? '')) ?: 'Ahli';

            $grouped[$currentArchiveId][] = [
                'archive_id' => $currentArchiveId,
                'name'       => $name,
                'role'       => $role,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($grouped) {
            foreach ($grouped as $archiveId => $members) {
                TeamMember::where('archive_id', $archiveId)->delete();

                if (!empty($members)) {
                    TeamMember::insert($members);
                    $this->imported += count($members);
                }

                $this->projectsUpdated++;
            }
        });
    }
}
