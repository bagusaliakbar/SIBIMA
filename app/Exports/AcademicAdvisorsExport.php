<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AcademicAdvisorsExport extends SafeExcelValueBinder implements
    FromCollection,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithCustomValueBinder
{
    public function __construct(
        protected ?string $search = null,
        protected ?string $studyProgram = null,
        protected ?string $entryYear = null,
        protected ?string $assignmentStatus = null,
    ) {
    }

    public function collection(): Collection
    {
        $query = User::where('role', 'mahasiswa')
            ->where('is_active', true)
            ->with('academicAdvisorAssignment.advisor:id,name,identifier');

        if (! empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('identifier', 'like', "%{$search}%");
            });
        }

        if (! empty($this->studyProgram)) {
            $query->where('study_program', $this->studyProgram);
        }

        if (! empty($this->entryYear)) {
            $query->where('entry_year', $this->entryYear);
        }

        if ($this->assignmentStatus === 'assigned') {
            $query->whereHas('academicAdvisorAssignment');
        } elseif ($this->assignmentStatus === 'unassigned') {
            $query->whereDoesntHave('academicAdvisorAssignment');
        }

        return $query->orderBy('name')->get();
    }

    public function headings(): array
    {
        return [
            'npm',
            'nama_mahasiswa',
            'program_studi',
            'angkatan',
            'nidn_atau_nama_dosen_pa',
            'nidn_dosen_pa',
            'status_pa',
            'catatan',
        ];
    }

    /**
     * @param  User  $student
     */
    public function map($student): array
    {
        $assignment = $student->academicAdvisorAssignment;
        $advisor = $assignment?->advisor;

        return [
            $student->identifier ?? '',
            $student->name ?? '',
            $student->study_program ?? '',
            $student->entry_year ?? '',
            $advisor?->name ?? '',
            $advisor?->identifier ?? '',
            $advisor ? 'Sudah Ada PA' : 'Belum Ada PA',
            $assignment?->notes ?? '',
        ];
    }
}
