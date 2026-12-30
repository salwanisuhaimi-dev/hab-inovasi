<?php

use App\Models\Program;
use App\Models\ProgramAgenda;
use App\Models\ProgramWhitelist;
use App\Models\Speaker;
use App\Models\Submission;
use App\Models\ActivityLog;
use function Livewire\Volt\{layout, state, with, usesFileUploads, usesPagination};
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Exports\ProgramWhitelistTemplateExport;
use Maatwebsite\Excel\Facades\Excel;

layout('layouts.app');
usesFileUploads();
usesPagination();

state([
    'showModal' => false,
    'editing' => null,
    'search' => '',
    'title' => '',
    'category_id' => '',
    'publication_id' => '',
    'form_publication_id' => '',
    'start_date' => '',
    'end_date' => '',
    'start_time' => '',
    'end_time' => '',
    'time_limit' => '',
    'location' => '',
    'description' => '',
    'submission_start_date' => '',
    'deadline' => '',
    'image' => null,
    'currentImage' => '',
    'competition_id' => '',
    'created_by' => '',
    'date_from' => '',
    'date_to' => '',
    'other_submission_format' => 'notes',
    'submission_external_link' => '',
    'submission_pdf_form' => null,
    'existing_submission_pdf_form' => null,
    'showGlobalHistory' => false,

    // Sync Checkbox Toggles
    'same_as_start_date' => false,
    'same_as_end_date' => false,

    // Visibility Settings
    'visibility_type' => 'all', // 'all', 'program_participants', or 'whitelist'
    'target_program_id' => '',  // Bound to the single select dropdown in UI
    'whitelist_file' => null,
    'existing_whitelist_count' => 0,
    'whitelists' => [],

    'showAnnouncementModal' => false,
    'selected_program_id'   => null,
    'announcement_start_date' => '',
    'announcement_end_date'   => '',
    'material_url' => '',

    // Agenda & Speaker Tab State
    'activeTab' => 'details',
    'agendas'   => [],
    'speakers'  => [],

    // Quick-Add Speaker Modal State (flat properties)
    'showSpeakerModal'       => false,
    'targetAgendaIndex'      => null,
    'newSpeakerName'         => '',
    'newSpeakerPosition'     => '',
    'newSpeakerOrganization' => '',
    'newSpeakerBio'          => '',
    'newSpeakerPhoto'        => null,
]);

// Auto sync when "Sama seperti tarikh mula program" is toggled
$updatedSameAsStartDate = function ($value) {
    if ($value && $this->start_date) {
        $this->submission_start_date = $this->start_date;
    }
};

// Auto sync when "Sama seperti tarikh akhir program" is toggled
$updatedSameAsEndDate = function ($value) {
    if ($value && $this->end_date) {
        $this->deadline = $this->end_date;
    }
};

// Auto sync when program start_date is changed while checkbox is checked
$updatedStartDate = function ($value) {
    if ($this->same_as_start_date) {
        $this->submission_start_date = $value;
    }
};

// Auto sync when program end_date is changed while checkbox is checked
$updatedEndDate = function ($value) {
    if ($this->same_as_end_date) {
        $this->deadline = $value;
    }
};

$downloadWhitelistTemplate = function () {
    return Excel::download(
        new ProgramWhitelistTemplateExport(),
        'template-senarai-peserta.xlsx'
    );
};

$loadSpeakers = function () {
    $this->speakers = Speaker::orderBy('name')->get();
};

$loadWhitelists = function () {
    if (!$this->editing) {
        $this->whitelists = [];
        $this->existing_whitelist_count = 0;
        return;
    }

    $items = ProgramWhitelist::withTrashed()
        ->where('program_id', $this->editing)
        ->orderByRaw('deleted_at IS NOT NULL') // Active first, soft-deleted at bottom
        ->orderBy('name')
        ->orderBy('email')
        ->get();

    $this->whitelists = $items->map(fn ($w) => [
        'id'         => $w->id,
        'name'       => $w->name,
        'email'      => $w->email,
        'is_deleted' => $w->trashed(),
    ])->toArray();

    $this->existing_whitelist_count = $items->whereNull('deleted_at')->count();
};

$removeWhitelist = function ($id) {
    $item = ProgramWhitelist::where('program_id', $this->editing)->find($id);
    if ($item) {
        $item->delete(); // Soft delete
    }
    $this->loadWhitelists();
};

$restoreWhitelist = function ($id) {
    $item = ProgramWhitelist::withTrashed()->where('program_id', $this->editing)->find($id);
    if ($item) {
        $item->restore(); // Undo
    }
    $this->loadWhitelists();
};

$addAgenda = function () {
    $this->agendas[] = [
        'id'          => null,
        'title'       => '',
        'speaker_id'  => '',
        'description' => '',
        'start_time'  => '',
        'end_time'    => '',
        'order'       => count($this->agendas) + 1,
    ];
};

$removeAgenda = function ($index) {
    unset($this->agendas[$index]);
    $this->agendas = array_values($this->agendas);
};

$edit = function (Program $program) {
    $this->editing = $program->id;
    $this->title = $program->title;
    $this->category_id = $program->category_id;
    $this->publication_id = $program->publication_id;
    $this->form_publication_id = $program->form_publication_id;
    $this->start_date = $program->start_date;
    $this->end_date = $program->end_date;
    $this->start_time = $program->start_time;
    $this->end_time = $program->end_time;
    $this->time_limit = $program->time_limit;
    $this->location = $program->location;
    $this->description = $program->description;
    $this->submission_start_date = $program->submission_start_date;
    $this->deadline = $program->deadline;
    $this->currentImage = $program->image_path ?? '';
    $this->image = null;
    $this->competition_id = $program->competition_id;
    $this->created_by = $program->created_by;
    $this->material_url = $program->material_url ?? '';
    $this->loadWhitelists();
    $this->whitelist_file = null;

    // Check if dates match to auto-check checkboxes in edit mode
    $this->same_as_start_date = $program->start_date && $program->submission_start_date
        && ($program->start_date == $program->submission_start_date);

    $this->same_as_end_date = $program->end_date && $program->deadline
        && ($program->end_date == $program->deadline);

    // Visibility Hydration
    $this->visibility_type = $program->visibility_type ?? 'all';
    $this->target_program_id = is_array($program->target_program_ids) ? ($program->target_program_ids[0] ?? '') : '';
    $this->existing_whitelist_count = $program->whitelists()->count();
    $this->whitelist_file = null;

    if ((int) $program->category_id === 8) {
        $this->other_submission_format = $program->other_submission_format ?? 'notes';
        $this->submission_external_link = $program->submission_external_link ?? '';
        $this->existing_submission_pdf_form = $program->submission_pdf_form ?? null;
    } else {
        // Reset jika bertukar ke kategori biasa
        $this->other_submission_format = '';
        $this->submission_external_link = '';
        $this->existing_submission_pdf_form = null;
    }

    // Load speakers & existing agendas
    $this->activeTab = 'details';
    $this->loadSpeakers();
    $this->agendas = $program->agendas()
        ->orderBy('order')
        ->get()
        ->map(fn ($a) => [
            'id'          => $a->id,
            'title'       => $a->title,
            'speaker_id'  => $a->speaker_id ?? '',
            'description' => $a->description ?? '',
            'start_time'  => $a->start_time ? \Carbon\Carbon::parse($a->start_time)->format('H:i') : '',
            'end_time'    => $a->end_time ? \Carbon\Carbon::parse($a->end_time)->format('H:i') : '',
            'order'       => $a->order,
        ])
        ->toArray();

    $this->submission_pdf_form = null;
    $this->showModal = true;
};

with([
   'programs' => fn() => Program::latest()
          ->when($this->search, function ($query) {
              $query->where('title', 'like', '%' . $this->search . '%');
            })
          ->when($this->date_from, function ($query) {
              $query->whereDate('start_date', '>=', $this->date_from);
            })
          ->when($this->date_to, function ($query) {
              $query->whereDate('start_date', '<=', $this->date_to);
            })
          ->paginate(12, ['*'], 'page'),
    'categories' => fn() => \App\Models\ProgramType::where('is_active', '1')->orderBy('name')->get(),
    'competitions' => fn() => \App\Models\Competition::latest()->get(),
    'globalActivities' => fn() => $this->showGlobalHistory
            ? ActivityLog::with(['causer', 'loggable' => function ($query) {
                    $query->withTrashed();
                }])
                ->where('loggable_type', Program::class)
                ->latest()
                ->paginate(15, ['*'], 'history_page')
            : [],
]);

$save = function () {
    $data = $this->validate([
        'title' => 'required',
        'category_id' => 'required',
        'publication_id' => 'nullable',
        'form_publication_id' => 'nullable',
        'description' => 'nullable',
        'start_date' => 'nullable|date',
        'submission_start_date' => 'nullable|date',
        'deadline' => 'required|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'image' => 'nullable|image|max:10420',
        'competition_id' => 'nullable',
        'created_by' => 'required',
        'visibility_type' => 'required|in:all,program_participants,whitelist',
        'target_program_id' => 'required_if:visibility_type,program_participants|nullable|exists:programs,id',
        'whitelist_file' => ($this->visibility_type === 'whitelist' && !$this->existing_whitelist_count)
            ? 'required|file|mimes:xlsx,xls,csv,txt|max:2048'
            : 'nullable|file|mimes:xlsx,xls,csv,txt|max:2048',
        'material_url' => 'nullable|url',
    ]);

    // Compute target arrays on backend automatically
    $targetProgramIds = null;
    $targetSubmissionIds = null;

    if ($this->visibility_type === 'program_participants' && $this->target_program_id) {
        $targetProgramIds = [(int) $this->target_program_id];

        // Auto pull all unique submission_ids who submitted to the selected target program
        $targetSubmissionIds = Submission::where('program_id', $this->target_program_id)
            ->pluck('id')
            ->unique()
            ->map(fn($id) => (int) $id)
            ->values()
            ->toArray();
    }

    if ((int) $this->category_id === 8) {
        $rules['other_submission_format'] = 'required|in:notes,external_link,upload_form';

        if ($this->other_submission_format === 'external_link') {
            $rules['submission_external_link'] = 'required|url';
        }

        if ($this->other_submission_format === 'upload_form') {
            // Hanya wajib jika baru dimuat naik (elak ralat bila edit)
            $rules['submission_pdf_form'] = ($this->submission_pdf_form || !$this->existing_submission_pdf_form)
                        ? 'required|file|mimes:pdf,doc,docx|max:10240'
                        : 'nullable';
        }

        $this->validate($rules);
    }

    // Pengendalian Muat Naik Fail PDF (Kategori 8)
    $pdfPath = $this->existing_submission_pdf_form;

    if ((int) $this->category_id === 8 && $this->other_submission_format === 'upload_form') {
        if ($this->submission_pdf_form instanceof \Illuminate\Http\UploadedFile) {
            if ($this->existing_submission_pdf_form && Storage::disk('public')->exists($this->existing_submission_pdf_form)) {
                Storage::disk('public')->delete($this->existing_submission_pdf_form);
            }
            $pdfPath = $this->submission_pdf_form->store('program_forms', 'public');
        }
    } else {
        $pdfPath = null;
    }

    $payload = [
        'title' => $this->title,
        'start_date' => $this->start_date ?: null,
        'end_date' => $this->end_date ?: null,
        'start_time' => $this->start_time ?: null,
        'end_time' => $this->end_time ?: null,
        'time_limit' => $this->time_limit ?: null,
        'location' => $this->location ?: null,
        'description' => $this->description ?: null,
        'submission_start_date' => $this->submission_start_date ?: null,
        'deadline' => $this->deadline,
        'publication_id' => $this->publication_id ?: null,
        'form_publication_id' => $this->form_publication_id ?: null,
        'category_id' => $this->category_id ?: null,
        'competition_id' => $this->competition_id ?: null,
        'created_by' => $this->created_by,
        'visibility_type' => $this->visibility_type,
        'target_program_ids' => $targetProgramIds,
        'target_submission_ids' => $targetSubmissionIds,
        'other_submission_format' => ((int) $this->category_id === 8) ? $this->other_submission_format : null,
        'submission_external_link' => ((int) $this->category_id === 8 && $this->other_submission_format === 'external_link') ? $this->submission_external_link : null,
        'submission_pdf_form' => $pdfPath,
        'material_url' => $this->material_url ?: null,
    ];

    if ($this->image) {
        $temporaryPath = $this->image->getRealPath();
        $extension = strtolower($this->image->getClientOriginalExtension());

        $filename = 'programs/' . Str::random(40) . '.jpg';
        $absoluteStoragePath = storage_path('app/public/' . $filename);

        if (!file_exists(dirname($absoluteStoragePath))) {
            mkdir(dirname($absoluteStoragePath), 0755, true);
        }

        switch ($extension) {
            case 'jpeg':
            case 'jpg':
                $sourceImage = @imagecreatefromjpeg($temporaryPath);
                break;
            case 'png':
                $sourceImage = @imagecreatefrompng($temporaryPath);
                break;
            case 'webp':
                $sourceImage = @imagecreatefromwebp($temporaryPath);
                break;
            default:
                $sourceImage = false;
        }

        if ($sourceImage) {
            imagejpeg($sourceImage, $absoluteStoragePath, 70);
            imagedestroy($sourceImage);
            $payload['image_path'] = $filename;
        } else {
            $path = $this->image->store('programs', 'public');
            $payload['image_path'] = $path;
        }
    }

    if ($this->editing) {
        $program = Program::findOrFail($this->editing);
        $program->update($payload);
        session()->flash('message', 'Program berjaya dikemaskini!');
    } else {
        $program = Program::create($payload);
        session()->flash('message', 'Program berjaya disimpan!');
    }

    // Sync Email Whitelist (Option B)
    if ($this->visibility_type === 'whitelist' && $this->whitelist_file) {
    $sheets = Excel::toArray([], $this->whitelist_file);
    $sheetRows = $sheets[0] ?? [];
    $rows = [];

    foreach ($sheetRows as $index => $line) {
        if ($index === 0) {
            continue; // Skip header row (Nama, Emel)
        }

        $name  = trim((string) ($line[0] ?? ''));
        $email = strtolower(trim((string) ($line[1] ?? '')));

        if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $rows[$email] = [
                'program_id' => $program->id,
                'name'       => $name ?: null,
                'email'      => $email,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
    }

    if (!empty($rows)) {
        $program->whitelists()->delete();
        ProgramWhitelist::insert(array_values($rows));
    }
} elseif ($this->visibility_type !== 'whitelist') {
    $program->whitelists()->delete();
}


    // Sync Program Agendas
    $keptIds = [];
    foreach ($this->agendas as $index => $row) {
        if (empty(trim($row['title'] ?? ''))) {
            continue;
        }

        $agenda = $program->agendas()->updateOrCreate(
            ['id' => $row['id'] ?? null],
            [
                'title'       => $row['title'],
                'speaker_id'  => !empty($row['speaker_id']) ? $row['speaker_id'] : null,
                'description' => $row['description'] ?: null,
                'start_time'  => !empty($row['start_time']) ? $row['start_time'] : null,
                'end_time'    => !empty($row['end_time']) ? $row['end_time'] : null,
                'order'       => $index + 1,
            ]
        );

        $keptIds[] = $agenda->id;
    }

    $program->agendas()->whereNotIn('id', $keptIds)->delete();

    $this->reset();
    $this->showModal = false;
};

$delete = function ($id) {
    $program = Program::findOrFail($id);

    if ($program->submissions()->exists()) {
        $program->submissions()->delete();
    }

    $program->delete();
    session()->flash('message', 'Program dan semua penyertaan di bawahnya berjaya dipadam!');
};

$openCreateModal = function() {
    $this->reset([
        'editing', 'title', 'start_date', 'end_date', 'start_time', 'end_time',
        'time_limit', 'location', 'description', 'submission_start_date', 'deadline', 'image', 'currentImage',
        'category_id', 'publication_id', 'form_publication_id', 'competition_id',
        'created_by', 'visibility_type', 'target_program_id', 'whitelist_file', 'existing_whitelist_count',
        'same_as_start_date', 'same_as_end_date', 'material_url',
        'newSpeakerName', 'newSpeakerPosition', 'newSpeakerOrganization', 'newSpeakerBio', 'newSpeakerPhoto',
    ]);
    $this->agendas = [];
    $this->activeTab = 'details';
    $this->loadSpeakers();
    $this->created_by = auth()->user()->id;
    $this->showModal = true;
};

$resetFilters = function () {
    $this->reset(['search', 'date_from', 'date_to']);
};

$restoreFromLog = function ($programId) {
    $program = Program::withTrashed()->find($programId);
    if ($program) {
        $program->restore();
    }
};

$openGlobalHistoryModal = function () {
    $this->showGlobalHistory = true;
};

$closeGlobalHistoryModal = function () {
    $this->showGlobalHistory = false;
};

$openAnnouncementModal = function ($programId) {
    $this->resetValidation();
    $program = Program::findOrFail($programId);

    $this->selected_program_id = $program->id;
    $this->announcement_start_date = $program->announcement_start_date
        ? \Illuminate\Support\Carbon::parse($program->announcement_start_date)->format('Y-m-d\TH:i')
        : '';
    $this->announcement_end_date = $program->announcement_end_date
        ? \Illuminate\Support\Carbon::parse($program->announcement_end_date)->format('Y-m-d\TH:i')
        : '';

    $this->showAnnouncementModal = true;
};

$saveAnnouncementDates = function () {
    $this->validate([
        'announcement_start_date' => 'required|date',
        'announcement_end_date'   => 'nullable|date|after_or_equal:announcement_start_date',
    ]);

    $program = Program::findOrFail($this->selected_program_id);

    $program->update([
        'announcement_start_date' => \Illuminate\Support\Carbon::parse($this->announcement_start_date),
        'announcement_end_date'   => $this->announcement_end_date
            ? \Illuminate\Support\Carbon::parse($this->announcement_end_date)
            : null,
    ]);

    $this->showAnnouncementModal = false;
    session()->flash('success', 'Tarikh pengumuman berjaya dikemaskini.');
};

$openSpeakerModal = function ($index = null) {
    $this->targetAgendaIndex = $index;
    $this->reset([
        'newSpeakerName',
        'newSpeakerPosition',
        'newSpeakerOrganization',
        'newSpeakerBio',
        'newSpeakerPhoto',
    ]);
    $this->resetValidation([
        'newSpeakerName',
        'newSpeakerPosition',
        'newSpeakerOrganization',
        'newSpeakerBio',
        'newSpeakerPhoto',
    ]);
    $this->showSpeakerModal = true;
};

$closeSpeakerModal = function () {
    $this->showSpeakerModal = false;
    $this->targetAgendaIndex = null;
};

$saveNewSpeaker = function () {
    $validated = $this->validate([
        'newSpeakerName'         => ['required', 'string', 'max:255'],
        'newSpeakerPosition'     => ['nullable', 'string', 'max:255'],
        'newSpeakerOrganization' => ['nullable', 'string', 'max:255'],
        'newSpeakerBio'          => ['nullable', 'string'],
        'newSpeakerPhoto'        => ['nullable', 'image', 'max:2048'],
    ], [
        'newSpeakerName.required' => 'Nama penceramah wajib diisi.',
        'newSpeakerPhoto.image'   => 'Fail mestilah dalam format gambar (JPG/PNG/WEBP).',
        'newSpeakerPhoto.max'     => 'Saiz gambar maksimum ialah 2MB.',
    ]);

    $photoPath = $this->newSpeakerPhoto
        ? $this->newSpeakerPhoto->store('speakers', 'public')
        : null;

    $speaker = Speaker::create([
        'name'         => $validated['newSpeakerName'],
        'position'     => $validated['newSpeakerPosition'] ?: null,
        'organization' => $validated['newSpeakerOrganization'] ?: null,
        'bio'          => $validated['newSpeakerBio'] ?: null,
        'photo_path'   => $photoPath,
    ]);

    // Refresh speaker list so the new speaker appears in the dropdown immediately
    $this->loadSpeakers();

    if ($this->targetAgendaIndex !== null && isset($this->agendas[$this->targetAgendaIndex])) {
        $this->agendas[$this->targetAgendaIndex]['speaker_id'] = $speaker->id;
    }

    $this->showSpeakerModal = false;
    $this->targetAgendaIndex = null;
    $this->reset([
        'newSpeakerName',
        'newSpeakerPosition',
        'newSpeakerOrganization',
        'newSpeakerBio',
        'newSpeakerPhoto',
    ]);
};

?>

<div class="p-6">
    <div class="flex justify-between items-center mb-8">
        <div>
            <h2 class="text-2xl font-black text-gray-900">Senarai Program</h2>
            <p class="text-sm text-gray-500">Urus dan pantau semua program inovasi anda di sini.</p>
        </div>
        <button wire:click="openCreateModal" class="flex items-center px-5 py-2.5 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-100">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Tambah Program
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-3 mb-8">
        <!-- 1. Search Input -->
        <div class="relative group w-80">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari..."
                class="w-full pl-4 pr-10 py-2.5 bg-white border border-slate-200 rounded-xl shadow-sm outline-none transition-all duration-300 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 placeholder:text-slate-300 text-sm"
            >
            <div class="absolute right-3 top-2.5 text-slate-300 group-focus-within:text-indigo-500 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"></path>
                </svg>
            </div>
        </div>

        <!-- 2. Date From Input -->
        <div class="flex items-center gap-1.5 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm">
            <span class="text-xs font-medium text-slate-400">Dari:</span>
            <input
                type="date"
                wire:model.live="date_from"
                class="text-sm text-slate-700 bg-transparent border-none outline-none focus:ring-0 p-0 cursor-pointer"
            >
        </div>

        <!-- 3. Date To Input -->
        <div class="flex items-center gap-1.5 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm">
            <span class="text-xs font-medium text-slate-400">Hingga:</span>
            <input
                type="date"
                wire:model.live="date_to"
                class="text-sm text-slate-700 bg-transparent border-none outline-none focus:ring-0 p-0 cursor-pointer"
            >
        </div>

        <!-- 4. Reset Filters Button -->
        @if ($search || $date_from || $date_to)
            <button
                wire:click="resetFilters"
                type="button"
                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl shadow-sm hover:bg-rose-100 hover:border-rose-300 focus:outline-none focus:ring-2 focus:ring-rose-500/20 active:scale-95 transition-all duration-200 cursor-pointer"
            >
                <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Reset Semula
            </button>
        @endif

        <button
            wire:click="openGlobalHistoryModal"
            type="button"
            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl shadow-sm hover:bg-slate-50 transition-all duration-200 cursor-pointer ml-auto"
        >
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Sejarah Aktiviti
        </button>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-green-50 text-green-700 rounded-xl border border-green-100 font-bold">
            {{ session('message') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Program</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Kategori</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Tarikh</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest">Masa</th>
                    <th class="px-6 py-4 text-xs font-black text-gray-400 uppercase tracking-widest text-right">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse($programs as $program)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900">{{ $program->title }}</div>
                            <div class="flex items-center gap-1.5 text-sm text-gray-500 mt-1">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-gray-400 shrink-0">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>

                                <div class="text-xs text-slate-500">
                                    @if ($program->lastEditor && $program->lastEditor->user_id)
                                    <div>
                                         <span>Dikemaskini oleh:</span>
                                         @if ($program->lastEditor->user_id === auth()->id())
                                              <strong class="text-emerald-600 font-semibold">Anda</strong>
                                         @else
                                              <span class="font-medium text-slate-700">{{ $program->lastEditor->causer->name ?? 'Kosong' }}</span>
                                         @endif
                                         <span class="text-[10px] text-slate-400">({{ $program->lastEditor->created_at->diffForHumans() }})</span>
                                    </div>
                                    @else
                                    <div>
                                        <span>Disediakan oleh:</span>
                                        @if ($program->created_by === auth()->id())
                                              <strong class="text-blue-600 font-semibold">Anda</strong>
                                        @else
                                              <span class="font-medium text-slate-700">{{ $program->author->name ?? 'Kosong' }}</span>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900 text-base">
                                {{ $program->category->name ?? 'Tiada Kategori' }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-700 font-medium">
                                {{ $program->start_date ? \Carbon\Carbon::parse($program->start_date)->format('d M Y') : 'Tiada Tarikh Mula' }}
                            </div>
                            <div class="text-xs text-gray-400">
                                @if($program->start_date && $program->end_date)
                                    {{ \Carbon\Carbon::parse($program->start_date)->format('d M') }} - {{ \Carbon\Carbon::parse($program->end_date)->format('d M Y') }}
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-xs text-gray-500 mt-1 flex items-center">
                                @if($program->start_time)
                                    {{ \Carbon\Carbon::parse($program->start_time)->format('h:i A') }}
                                    @if($program->end_time)
- {{ \Carbon\Carbon::parse($program->end_time)->format('h:i A') }}
                                    @endif
                                @else
                                    -
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <div class="flex justify-end gap-3">
                              {{-- Show Announcement Button only if program type supports it --}}
                              @if($program->category?->has_winner_announcement)
                                    <button wire:click="openAnnouncementModal({{ $program->id }})"
                                          class="p-2 text-gray-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors group relative"
                                          title="Tetapan Pengumuman Pemenang">
                                          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
                                          </svg>

                                          {{-- Active Indicator Dot if announcement dates are set --}}
                                          @if($program->announcement_start_date)
                                              <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-amber-500 rounded-full ring-2 ring-white"></span>
                                          @endif
                                    </button>
                                @endif
                                <button wire:click="edit({{ $program->id }})" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors group" title="Edit Program">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </button>
                                <button wire:click="delete({{ $program->id }})" wire:confirm="Adakah anda pasti mahu memadam program ini?" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Padam Program">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400 italic">Tiada program ditemui. Sila tambah program baru.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-10">
        {{ $programs->links() }}
    </div>

    @if($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="$set('showModal', false)"></div>

                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full p-8">
                    <h3 class="text-xl font-black text-gray-900 mb-4">
                        {{ $editing ? 'Kemaskini Program' : 'Tambah Program Baru' }}
                    </h3>

                    {{-- Tab Navigation --}}
                    <div class="flex items-center gap-2 mb-6 border-b border-gray-100">
                        <button type="button"
                                wire:click="$set('activeTab', 'details')"
                                class="px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 transition
                                       {{ $activeTab === 'details' ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                            Maklumat Program
                        </button>
                        <button type="button"
                                wire:click="$set('activeTab', 'agenda')"
                                class="px-4 py-2.5 text-xs font-bold rounded-t-xl border-b-2 transition flex items-center gap-1.5
                                       {{ $activeTab === 'agenda' ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                            Penceramah & Agenda
                            @if(count($agendas ?? []) > 0)
                                <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-blue-100 text-blue-700">
                                    {{ count($agendas ?? []) }}
                                </span>
                            @endif
                        </button>
                    </div>

                    <form wire:submit.prevent="save">
                        {{-- TAB 1: MAKLUMAT PROGRAM --}}
                        @if($activeTab === 'details')
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                {{-- 1. Tajuk Program (Full Width) --}}
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Tajuk Program</label>
                                    <input type="text" wire:model="title" class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500">
                                    @error('title') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 2. Kategori --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Kategori</label>
                                    <select wire:model.live="category_id" class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-blue-500 focus:ring-blue-500 p-3 text-sm">
                                        <option value="">Pilih Kategori</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('category_id') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                @php
                                    $isEnabled = (int) $category_id === 8;
                                @endphp

                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Format Penyertaan</label>
                                    {{-- 1. PILIHAN FORMAT PENYERTAAN --}}
                                    <div>
                                        <select
                                            wire:model.live="other_submission_format"
                                            @disabled(!$isEnabled)
                                            class="w-full rounded-xl border-gray-200 p-3 text-sm font-bold {{ $isEnabled ? 'bg-white text-gray-700 focus:border-blue-500 focus:ring-blue-500' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                                            <option value="notes">Teks Sahaja</option>
                                            <option value="external_link">Pautan Luar / Google Forms</option>
                                            <option value="upload_form">Muat Naik Borang</option>
                                        </select>
                                        @error('other_submission_format') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                                    </div>

                                    {{-- 2. INPUT PAUTAN URL --}}
                                    @if($other_submission_format === 'external_link')
                                    <div class="pt-2">
                                        <label class="block text-xs font-black uppercase mb-1 {{ $isEnabled ? 'text-gray-700' : 'text-gray-400' }}">
                                            Pautan URL Borang Luar <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            type="url"
                                            wire:model="submission_external_link"
                                            @disabled(!$isEnabled)
                                            placeholder="https://forms.google.com/..."
                                            class="w-full rounded-xl border-gray-200 p-3 text-sm {{ $isEnabled ? 'bg-white focus:border-blue-500 focus:ring-blue-500' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                                        <p class="text-[10px] text-gray-400 mt-1">Sediakan pautan Google Form, Drive, atau laman web luar untuk diakses peserta.</p>
                                        @error('submission_external_link') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    @endif

                                    {{-- 3. INPUT MUAT NAIK BORANG --}}
                                    @if($other_submission_format === 'upload_form')
                                    <div class="pt-2">
                                        <label class="block text-xs font-black uppercase mb-1 {{ $isEnabled ? 'text-gray-700' : 'text-gray-400' }}">
                                            Muat Naik Borang Templat (PDF / Word) <span class="text-red-500">*</span>
                                        </label>

                                        @if($existing_submission_pdf_form)
                                        <div class="mb-3 p-3 bg-white rounded-xl border border-blue-200 flex items-center justify-between shadow-sm">
                                            <div class="flex items-center gap-2">
                                                <div>
                                                    <span class="text-xs font-bold text-gray-800 block">Fail Sedia Ada</span>
                                                    <span class="text-[10px] text-gray-400">Muat naik fail baharu di bawah jika mahu menggantikannya.</span>
                                                </div>
                                            </div>
                                            <a href="{{ Storage::url($existing_submission_pdf_form) }}" target="_blank" class="px-3 py-1 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-xs font-bold transition">
                                                Lihat Fail
                                            </a>
                                        </div>
                                        @endif

                                        <input
                                            type="file"
                                            wire:model="submission_pdf_form"
                                            @disabled(!$isEnabled)
                                            accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                            class="w-full text-sm border border-gray-200 rounded-xl p-2.5 {{ $isEnabled ? 'text-gray-500 bg-white focus:border-blue-500' : 'text-gray-400 bg-gray-100 cursor-not-allowed' }}">
                                        <p class="text-[10px] text-gray-400 mt-1">Maksimum saiz fail: 10MB (Format PDF, DOC, atau DOCX)</p>
                                        @error('submission_pdf_form') <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span> @enderror
                                    </div>
                                    @endif
                                </div>

                                {{-- 4. Tarikh Mula Program --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Tarikh Mula Program</label>
                                    <input type="date" wire:model.live="start_date" class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                                    @error('start_date') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 5. Tarikh Tamat Program --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Tarikh Tamat Program</label>
                                    <input type="date" wire:model.live="end_date" class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                                    @error('end_date') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 6. Masa Mula --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Masa Mula</label>
                                    <input type="time" wire:model="start_time" class="w-full rounded-xl border-gray-200 text-sm">
                                </div>

                                {{-- 7. Masa Akhir --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Masa Akhir</label>
                                    <input type="time" wire:model="end_time" class="w-full rounded-xl border-gray-200 text-sm">
                                </div>

                                {{-- 8. Had Masa Kuiz --}}
                                @if($category_id == 3)
                                    <div class="md:col-span-2" x-data="{ show: false }"
                                         x-init="setTimeout(() => show = true, 50)"
                                         x-show="show"
                                         x-transition:enter="transition ease-out duration-300"
                                         x-transition:enter-start="opacity-0 transform -translate-y-2"
                                         x-transition:enter-end="opacity-100 transform translate-y-0">
                                        <div class="flex justify-between items-center mb-1">
                                            <label class="block text-xs font-black text-gray-400 uppercase">Had Masa Kuiz</label>
                                            <span class="text-xs text-gray-400 font-semibold bg-gray-100 px-2 py-0.5 rounded-full">Pilihan (Optional)</span>
                                        </div>
                                        <div class="relative flex items-center shadow-sm rounded-xl">
                                            <input type="number"
                                                   wire:model="time_limit"
                                                   placeholder="Tiada had masa (Sila isi jika ada)"
                                                   min="1"
                                                   class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-blue-500 focus:ring-blue-500 p-3 pr-20 text-sm text-gray-900 font-medium">
                                            <div class="absolute right-4 flex items-center pointer-events-none border-l border-gray-200 pl-3">
                                                <span class="font-bold text-xs text-gray-400">Minit</span>
                                            </div>
                                        </div>
                                        @error('time_limit')
                                            <span class="text-red-500 text-xs font-semibold mt-1 flex items-center">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                                </svg>
                                                {{ $message }}
                                            </span>
                                        @enderror
                                    </div>
                                @endif

                                {{-- 9. Tarikh Mula Penyertaan --}}
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-xs font-black text-gray-400 uppercase">Tarikh Mula Penyertaan</label>
                                    </div>
                                    <input type="date"
                                           wire:model="submission_start_date"
                                           @if($same_as_start_date) disabled @endif
                                           class="w-full rounded-xl border-gray-200 text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                                    <label class="flex items-center gap-1.5 cursor-pointer mt-1">
                                        <input type="checkbox"
                                               wire:model.live="same_as_start_date"
                                               class="w-3.5 h-3.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="text-[11px] text-gray-500 font-semibold">Sama seperti tarikh mula program</span>
                                    </label>
                                    @error('submission_start_date') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 10. Tarikh Tutup Penyertaan (Deadline) --}}
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-xs font-black text-gray-400 uppercase">Tarikh Tutup Penyertaan</label>
                                    </div>
                                    <input type="date"
                                           wire:model="deadline"
                                           @if($same_as_end_date) disabled @endif
                                           class="w-full rounded-xl border-gray-200 text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                                    <label class="flex items-center gap-1.5 cursor-pointer mt-1">
                                        <input type="checkbox"
                                               wire:model.live="same_as_end_date"
                                               class="w-3.5 h-3.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span class="text-[11px] text-gray-500 font-semibold">Sama seperti tarikh akhir program</span>
                                    </label>
                                    @error('deadline') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 11. Lokasi --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Lokasi</label>
                                    <input type="text" wire:model="location" placeholder="Contoh: Dewan Mezzanine" class="w-full rounded-xl border-gray-200 text-sm">
                                </div>

                                {{-- 11b. Bahan Rujukan (Google Drive URL) --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Bahan Rujukan (Pautan Google Drive)</label>
                                    <input type="url" wire:model="material_url" placeholder="https://drive.google.com/..." class="w-full rounded-xl border-gray-200 text-sm">
                                    @error('material_url') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                                </div>

                                {{-- 12. Penerangan (Full Width) --}}
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Penerangan</label>
                                    <textarea wire:model="description" rows="5" placeholder="Berikan sedikit ringkasan tentang program ini..." class="w-full bg-slate-50 border-gray-200 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 transition-all"></textarea>
                                    @error('description') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                {{-- 13. Dokumen Garis Panduan --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Pilih Dokumen Garis Panduan</label>
                                    <select wire:model="publication_id" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500 text-sm p-2.5">
                                        <option value="">-- Tiada Garis Panduan --</option>
                                        @foreach(\App\Models\Publication::latest()->get() as $pub)
                                            <option value="{{ $pub->id }}">{{ $pub->title }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- 14. Dokumen Borang Permohonan --}}
                                <div>
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Pilih Borang Permohonan</label>
                                    <select wire:model="form_publication_id" class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500 text-sm p-2.5">
                                        <option value="">-- Tiada Borang Manual --</option>
                                        @foreach(\App\Models\Publication::latest()->get() as $pub)
                                            <option value="{{ $pub->id }}">{{ $pub->title }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- 15. HAD AKSES / VISIBILITY SECTION (Full Width) --}}
                                <div class="md:col-span-2 border-t pt-4">
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-1">Had Akses (Visibility)</label>
                                    <p class="text-xs text-gray-500 mb-3">Tentukan siapa yang dibenarkan untuk melihat dan menghantar permohonan.</p>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        {{-- Option 1: Open to All --}}
                                        <label class="flex items-start p-3 border rounded-xl cursor-pointer transition hover:bg-gray-50 {{ $visibility_type === 'all' ? 'border-indigo-600 ring-1 ring-indigo-600 bg-indigo-50/20' : 'border-gray-200' }}">
                                            <input type="radio" wire:model.live="visibility_type" value="all" class="mt-1 text-indigo-600 focus:ring-indigo-500">
                                            <div class="ms-3">
                                                <span class="block text-sm font-medium text-gray-900">Terbuka Kepada Semua</span>
                                                <span class="block text-xs text-gray-500">Sesiapa sahaja boleh melihat dan mendaftar program ini.</span>
                                            </div>
                                        </label>

                                        {{-- Option 2: Program Participants --}}
                                        <label class="flex items-start p-3 border rounded-xl cursor-pointer transition hover:bg-gray-50 {{ $visibility_type === 'program_participants' ? 'border-indigo-600 ring-1 ring-indigo-600 bg-indigo-50/20' : 'border-gray-200' }}">
                                            <input type="radio" wire:model.live="visibility_type" value="program_participants" class="mt-1 text-indigo-600 focus:ring-indigo-500">
                                            <div class="ms-3">
                                                <span class="block text-sm font-medium text-gray-900">Peserta Program Fungsian</span>
                                                <span class="block text-xs text-gray-500">Hanya peserta program terpilih dibenarkan.</span>
                                            </div>
                                        </label>

                                        {{-- Option 3: CSV Whitelist --}}
                                        <label class="flex items-start p-3 border rounded-xl cursor-pointer transition hover:bg-gray-50 {{ $visibility_type === 'whitelist' ? 'border-indigo-600 ring-1 ring-indigo-600 bg-indigo-50/20' : 'border-gray-200' }}">
                                            <input type="radio" wire:model.live="visibility_type" value="whitelist" class="mt-1 text-indigo-600 focus:ring-indigo-500">
                                            <div class="ms-3">
                                                <span class="block text-sm font-medium text-gray-900">Senarai Peserta (CSV)</span>
                                                <span class="block text-xs text-gray-500">Hanya nama & emel dalam fail CSV dibenarkan.</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                {{-- PREREQUISITE PROGRAM SELECTION (Full Width) --}}
                                @if($visibility_type === 'program_participants')
                                    <div class="md:col-span-2 p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-2">
                                        <label class="block text-xs font-bold text-gray-700 uppercase">Pilih Program Fungsian:</label>
                                        <select wire:model="target_program_id" class="w-full rounded-xl border-gray-200 text-sm focus:border-blue-500 focus:ring-blue-500 p-3">
                                            <option value="">-- Pilih Program --</option>
                                            @foreach(App\Models\Program::when($editing, fn($q) => $q->where('id', '!=', $editing))->latest()->get() as $p)
                                                <option value="{{ $p->id }}">{{ $p->title }} ({{ $p->submissions()->count() }} Penyertaan)</option>
                                            @endforeach
                                        </select>
                                        <p class="text-[11px] text-gray-500 mt-1">
                                            - Semua peserta yang pernah hantar penyertaan untuk program ini akan auto-dibenarkan akses.
                                        </p>
                                        @error('target_program_id') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
                                    </div>
                                @endif

                                {{-- EXCEL / CSV WHITELIST UPLOAD (Full Width) --}}
@if($visibility_type === 'whitelist')
    <div class="md:col-span-2 p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase">Muat Naik Senarai Emel Peserta</label>
                <p class="text-[11px] text-gray-500">Hanya pengguna dengan emel ini sahaja boleh melihat & mendaftar program ini.</p>
            </div>
            <button type="button"
                    wire:click="downloadWhitelistTemplate"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-50 rounded-lg text-xs font-bold transition shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Muat Turun Templat Excel
            </button>
        </div>

        @if(count($whitelists) > 0)
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="px-3 py-2 bg-gray-100/70 border-b border-gray-200 flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-700">
                        Senarai Peserta
                    </span>
                    <span class="text-[10px] text-gray-400">Tatal untuk lihat semua</span>
                </div>

                {{-- Max ~5 rows visible, then scroll --}}
                <div class="max-h-56 overflow-y-auto divide-y divide-gray-100">
                    @foreach($whitelists as $wl)
                        <div wire:key="wl-{{ $wl['id'] }}"
                             class="px-3 py-2 flex items-center justify-between gap-3 text-xs {{ $wl['is_deleted'] ? 'bg-rose-50/40' : 'hover:bg-gray-50' }}">
                            <div class="min-w-0">
                                <div class="font-semibold truncate {{ $wl['is_deleted'] ? 'line-through text-gray-400' : 'text-gray-800' }}">
                                    {{ $wl['name'] ?: '-' }}
                                </div>
                                <div class="text-[11px] truncate {{ $wl['is_deleted'] ? 'line-through text-gray-400' : 'text-gray-500' }}">
                                    {{ $wl['email'] }}
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if($wl['is_deleted'])
                                    <button type="button"
                                            wire:click="restoreWhitelist({{ $wl['id'] }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition">
                                        Pulihkan
                                    </button>
                                @else
                                    <button type="button"
                                            wire:click="removeWhitelist({{ $wl['id'] }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition">
                                        Padam
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <input type="file"
               wire:model="whitelist_file"
               accept=".xlsx,.xls,.csv"
               class="w-full text-xs border border-gray-200 rounded-xl p-2.5 bg-white text-gray-600 focus:border-blue-500">
        <div wire:loading wire:target="whitelist_file" class="text-[10px] text-indigo-600 font-bold italic">
            Sedang memuat naik fail...
        </div>
        @error('whitelist_file') <span class="text-xs text-red-500 block">{{ $message }}</span> @enderror
    </div>
@endif

                                {{-- 16. POSTER / GAMBAR PERTANDINGAN (Centered Compact) --}}
                                <div class="md:col-span-2 border-t pt-4 text-center">
                                    <label class="block text-xs font-black text-gray-400 uppercase mb-3">Poster / Gambar Pertandingan</label>

                                    <div class="flex flex-col items-center justify-center gap-2">
                                        {{-- Thumbnail Box --}}
                                        <div class="relative">
                                            @if ($image)
                                                <img src="{{ $image->temporaryUrl() }}" class="w-20 h-20 object-cover rounded-2xl shadow-sm border border-gray-200">
                                                <span class="absolute -top-1.5 -right-1.5 flex h-3.5 w-3.5">
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                                    <span class="relative inline-flex rounded-full h-3.5 w-3.5 bg-amber-500"></span>
                                                </span>
                                            @elseif ($currentImage)
                                                <img src="{{ asset('storage/' . $currentImage) }}" class="w-20 h-20 object-cover rounded-2xl shadow-sm border border-gray-200">
                                            @else
                                                <div class="w-20 h-20 bg-gray-100 rounded-2xl flex items-center justify-center text-gray-400 border border-dashed border-gray-300">
                                                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                    </svg>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Status Badge --}}
                                        @if ($image)
                                            <span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">Previu Gambar Baru</span>
                                        @elseif ($currentImage)
                                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">Gambar Semasa</span>
                                        @else
                                            <span class="text-[10px] font-medium text-gray-400">Tiada gambar muat naik</span>
                                        @endif

                                        {{-- Upload Action Button --}}
                                        <div class="mt-1">
                                            <input type="file" wire:model="image" id="comp_image_field" class="hidden" accept="image/*">
                                            <label for="comp_image_field" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl cursor-pointer transition border border-slate-200 shadow-sm">
                                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                                </svg>
                                                {{ $image || $currentImage ? 'Tukar Gambar' : 'Pilih Fail Gambar' }}
                                            </label>
                                        </div>

                                        {{-- Loading Indicator & Errors --}}
                                        <div wire:loading wire:target="image" class="text-[10px] text-orange-600 font-bold italic animate-pulse">
                                            Sedang memproses gambar sementara... ⏳
                                        </div>

                                        @error('image') <span class="text-xs text-red-600 font-bold block">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- TAB 2: PENCERAMAH & AGENDA --}}
                        @if($activeTab === 'agenda')
                            <div class="space-y-4">
                                {{-- Top Bar (Title only) --}}
                                <div class="bg-gray-50 border border-gray-200 rounded-2xl p-4">
                                    <h4 class="text-xs font-bold text-gray-800">Jadual Sesi & Penceramah</h4>
                                    <p class="text-[11px] text-gray-500">Tetapkan sesi harian, masa, penceramah, dan nota agenda.</p>
                                </div>

                                {{-- Dynamic Agenda Rows --}}
                                <div class="space-y-4">
                                    @forelse($agendas as $index => $agenda)
                                        <div wire:key="agenda-row-{{ $index }}"
                                             class="bg-white border border-gray-200 rounded-2xl p-4 shadow-sm space-y-3">

                                            {{-- Row Header --}}
                                            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                                <span class="text-[11px] font-extrabold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-lg">
                                                    Sesi {{ $index + 1 }}
                                                </span>
                                                <button type="button"
                                                        wire:click="removeAgenda({{ $index }})"
                                                        class="text-red-500 hover:text-red-700 hover:bg-red-50 px-2 py-1 rounded-lg text-[11px] font-bold transition">
                                                    Buang Sesi
                                                </button>
                                            </div>

                                            {{-- Title & Time --}}
                                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                                <div class="sm:col-span-6">
                                                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">
                                                        Tajuk Perkara<span class="text-red-500">*</span>
                                                    </label>
                                                    <input type="text"
                                                           wire:model="agendas.{{ $index }}.title"
                                                           placeholder="Contoh: Ucapan Perasmian / Sesi Taklimat"
                                                           class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                                                </div>

                                                <div class="sm:col-span-3">
                                                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Masa Mula</label>
                                                    <input type="time"
                                                           wire:model="agendas.{{ $index }}.start_time"
                                                           class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                                                </div>

                                                <div class="sm:col-span-3">
                                                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Masa Tamat</label>
                                                    <input type="time"
                                                           wire:model="agendas.{{ $index }}.end_time"
                                                           class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                                                </div>
                                            </div>

                                            {{-- Speaker Dropdown + Quick Add Modal Button --}}
                                            <div>
                                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">
                                                    Penceramah <span class="font-normal text-gray-400 normal-case">(Pilihan)</span>
                                                </label>
                                                <div class="flex items-center gap-2">
                                                    <select wire:model="agendas.{{ $index }}.speaker_id"
                                                            class="flex-1 text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                                                        <option value="">-- Tiada / Pilih Penceramah --</option>
                                                        @foreach($speakers as $spk)
                                                            <option value="{{ $spk->id }}">
                                                                {{ $spk->name }}@if($spk->organization) ({{ $spk->organization }})@endif
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <button type="button"
                                                            wire:click="openSpeakerModal({{ $index }})"
                                                            class="px-3 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-[11px] font-bold transition shrink-0">
                                                        + Baru
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Multi-line Description / Notes --}}
                                            <div>
                                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">
                                                    Perincian / Nota Sesi <span class="font-normal text-gray-400 normal-case">(Pilihan)</span>
                                                </label>
                                                <textarea rows="3"
                                                          wire:model="agendas.{{ $index }}.description"
                                                          placeholder="Tulis penerangan sesi atau senarai perkara (tekan Enter untuk baris baru)..."
                                                          class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500"></textarea>
                                            </div>

                                        </div>
                                    @empty
                                        <div class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-2xl p-8 text-center">
                                            <p class="text-xs font-bold text-gray-600">Tiada sesi agenda ditambah lagi.</p>
                                            <p class="text-[11px] text-gray-400 mt-1">Klik butang <strong>Tambah Sesi Agenda</strong> di bawah untuk mula menambah.</p>
                                        </div>
                                    @endforelse
                                </div>

                                {{-- Add Agenda Button at the bottom (right under the last session) --}}
                                <button type="button"
                                        wire:click="addAgenda"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-3 bg-blue-50 hover:bg-blue-100 text-blue-700 border-2 border-dashed border-blue-200 hover:border-blue-300 text-xs font-bold rounded-2xl transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Tambah Agenda
                                </button>
                            </div>
                        @endif

                        {{-- Form Submit Buttons --}}
                        <div class="pt-6 mt-4 border-t flex gap-3">
                            <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-xl font-bold hover:bg-blue-700 transition">
                                {{ $editing ? 'Simpan Perubahan' : 'Simpan Program' }}
                            </button>
                            <button type="button" wire:click="$set('showModal', false)" class="flex-1 bg-gray-100 text-gray-600 py-3 rounded-xl font-bold hover:bg-gray-200 transition">Batal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: TAMBAH PENCERAMAH BARU (Sibling of outer modal, z-[60]) --}}
    @if($showSpeakerModal ?? false)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white w-full max-w-md max-h-[90vh] flex flex-col rounded-2xl shadow-xl overflow-hidden border border-gray-100">

                {{-- Modal Header (fixed) --}}
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 bg-gray-50 shrink-0">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800">Tambah Penceramah Baru</h3>
                        <p class="text-[11px] text-gray-500">Rekod ini akan disimpan dalam senarai penceramah.</p>
                    </div>
                    <button type="button"
                            wire:click="closeSpeakerModal"
                            class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-200 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Modal Body (scrollable) --}}
                <div class="p-5 space-y-4 overflow-y-auto">
                    {{-- Nama Penuh --}}
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">
                            Nama Penuh <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               wire:model="newSpeakerName"
                               placeholder="Contoh: Puan Rozita binti Ahmad"
                               class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                        @error('newSpeakerName')
                            <span class="text-red-500 text-[10px] block mt-0.5">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Jawatan --}}
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Jawatan</label>
                        <input type="text"
                               wire:model="newSpeakerPosition"
                               placeholder="Contoh: Ketua Penolong Pengarah"
                               class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                        @error('newSpeakerPosition')
                            <span class="text-red-500 text-[10px] block mt-0.5">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Agensi / Organisasi --}}
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Agensi / Organisasi</label>
                        <input type="text"
                               wire:model="newSpeakerOrganization"
                               placeholder="Contoh: Jabatan Perkhidmatan Awam (JPA)"
                               class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500">
                        @error('newSpeakerOrganization')
                            <span class="text-red-500 text-[10px] block mt-0.5">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Bio Ringkas --}}
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">
                            Bio Ringkas <span class="font-normal text-gray-400 normal-case">(Pilihan)</span>
                        </label>
                        <textarea rows="2"
                                  wire:model="newSpeakerBio"
                                  placeholder="Ringkasan latar belakang atau kepakaran penceramah..."
                                  class="w-full text-xs rounded-xl border-gray-200 p-2.5 focus:border-blue-500 focus:ring-blue-500"></textarea>
                    </div>

                    {{-- Gambar Penceramah (Optional) --}}
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">
                            Gambar Penceramah <span class="font-normal text-gray-400 normal-case">(Pilihan)</span>
                        </label>
                        <div class="flex items-center gap-3">
                            @if($newSpeakerPhoto)
                                <img src="{{ $newSpeakerPhoto->temporaryUrl() }}"
                                     alt="Preview"
                                     class="w-12 h-12 rounded-full object-cover border border-gray-200 shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-full bg-gray-100 border border-dashed border-gray-300 flex items-center justify-center text-gray-400 shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                            @endif

                            <div class="flex-1">
                                <input type="file"
                                       wire:model="newSpeakerPhoto"
                                       accept="image/*"
                                       class="block w-full text-[11px] text-gray-500
                                              file:mr-3 file:py-1.5 file:px-3
                                              file:rounded-lg file:border-0
                                              file:text-[11px] file:font-bold
                                              file:bg-blue-50 file:text-blue-700
                                              hover:file:bg-blue-100 cursor-pointer">
                                <div wire:loading wire:target="newSpeakerPhoto" class="text-[10px] text-blue-600 mt-1">
                                    Memuat naik pratonton...
                                </div>
                            </div>
                        </div>
                        @error('newSpeakerPhoto')
                            <span class="text-red-500 text-[10px] block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                {{-- Modal Footer (fixed) --}}
                <div class="flex items-center justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-100 shrink-0">
                    <button type="button"
                            wire:click="closeSpeakerModal"
                            class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl hover:bg-gray-100 transition">
                        Batal
                    </button>
                    <button type="button"
                            wire:click="saveNewSpeaker"
                            class="px-4 py-2 text-xs font-bold text-white bg-blue-600 rounded-xl hover:bg-blue-700 transition shadow-sm">
                        Simpan & Pilih
                    </button>
                </div>

            </div>
        </div>
    @endif

    <!-- Announcement Modal -->
    <div x-data="{ open: @entangle('showAnnouncementModal') }"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;">

        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div class="fixed inset-0 transition-opacity bg-gray-900/75 backdrop-blur-sm" x-on:click="open = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">​</span>

            <!-- Modal Content Container -->
            <div class="inline-block px-4 pt-5 pb-4 overflow-hidden text-left align-bottom transition-all transform bg-white rounded-[2.5rem] shadow-xl sm:my-8 sm:align-middle sm:max-w-md sm:w-full sm:p-8">

                <!-- Header Icon & Title -->
                <div class="text-center mb-6">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-3 shadow-inner">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-black text-gray-900">Tetapan Jadual Pengumuman</h3>
                    <p class="text-xs text-gray-500 font-medium mt-1">Tentukan tempoh pengumuman pemenang dipaparkan di portal.</p>
                </div>

                <!-- Input Fields -->
                <div class="space-y-4">
                    <!-- Start Date Field -->
                    <div>
                        <label class="block text-xs font-black text-gray-700 uppercase tracking-widest mb-1.5">
                            Mula Tarikh Pengumuman <span class="text-red-500">*</span>
                        </label>
                        <input type="datetime-local"
                               wire:model="announcement_start_date"
                               class="w-full rounded-2xl border-gray-200 text-xs font-bold text-gray-800 focus:ring-amber-500 focus:border-amber-500 p-3 bg-gray-50/50">
                        @error('announcement_start_date')
                            <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- End Date Field -->
                    <div>
                        <label class="block text-xs font-black text-gray-700 uppercase tracking-widest mb-1.5">
                            Tamat Tarikh Pengumuman <span class="text-gray-400 font-normal">(Pilihan)</span>
                        </label>
                        <input type="datetime-local"
                               wire:model="announcement_end_date"
                               class="w-full rounded-2xl border-gray-200 text-xs font-bold text-gray-800 focus:ring-amber-500 focus:border-amber-500 p-3 bg-gray-50/50">
                        <p class="text-[10px] text-gray-400 mt-1">Biarkan kosong jika pengumuman ini tiada had tarikh tamat.</p>
                        @error('announcement_end_date')
                            <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-8 flex gap-3">
                    <button wire:click="saveAnnouncementDates"
                            class="flex-1 py-3.5 bg-amber-500 hover:bg-amber-600 text-white rounded-2xl font-bold text-sm shadow-md shadow-amber-100 transition-all">
                        Simpan Jadual
                    </button>
                    <button x-on:click="open = false"
                            class="py-3.5 px-5 bg-gray-100 text-gray-600 hover:bg-gray-200 rounded-2xl font-bold text-sm transition-all">
                        Batal
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Global Activity Log Modal -->
    @if ($showGlobalHistory)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" wire:click="closeGlobalHistoryModal"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">

                    <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Sejarah Aktiviti Keseluruhan</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Log rekod pembinaan, pengemaskinian, dan pemadaman program.</p>
                        </div>
                        <button wire:click="closeGlobalHistoryModal" class="text-slate-400 hover:text-slate-600 p-1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div class="px-6 py-6 max-h-[65vh] overflow-y-auto">
                        @if ($globalActivities->isEmpty())
                            <div class="text-center py-8 text-slate-400 text-sm">
                                Tiada rekod aktiviti ditemui.
                            </div>
                        @else
                            <div class="divide-y divide-slate-100">
                                @foreach ($globalActivities as $activity)
                                    <div class="py-3 flex items-start justify-between gap-4">
                                        <div class="flex items-start gap-3">
                                            <span class="mt-0.5 px-2 py-0.5 text-[10px] font-bold uppercase rounded-md shrink-0
                                                {{ $activity->action === 'created' ? 'bg-emerald-100 text-emerald-700' : '' }}
                                                {{ $activity->action === 'updated' ? 'bg-blue-100 text-blue-700' : '' }}
                                                {{ $activity->action === 'deleted' ? 'bg-rose-100 text-rose-700' : '' }}">
                                                {{ $activity->action }}
                                            </span>

                                            <div>
                                                <p class="text-sm font-medium text-slate-800">
                                                    <strong class="text-slate-900">{{ $activity->causer->name ?? 'Sistem' }}</strong>
                                                    <span class="text-slate-500">
                                                        @if($activity->action === 'created') membina @elseif($activity->action === 'updated') mengemaskini @else memadam @endif
                                                    </span>
                                                    <span class="font-bold text-indigo-600">
                                                        "{{ $activity->loggable->title ?? 'Program' }}"
                                                    </span>
                                                </p>

                                                @if ($activity->action === 'updated' && !empty($activity->changes['new']))
                                                    <div class="mt-1 text-xs text-slate-500">
                                                        @foreach ($activity->changes['new'] as $field => $newValue)
                                                            @if ($field !== 'updated_at')
                                                                <span class="text-emerald-600 font-semibold">{{ $newValue }}</span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($activity->action === 'deleted' && $activity->loggable?->trashed())
                                                    <button
                                                        wire:click="restoreFromLog({{ $activity->loggable->id }})"
                                                        type="button"
                                                        class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2 py-0.5 rounded transition cursor-pointer"
                                                    >
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                        </svg>
                                                        Pulihkan Program Ini
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <span class="text-[11px] text-slate-400 whitespace-nowrap shrink-0">
                                            {{ $activity->created_at->diffForHumans() }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4">
                                {{ $globalActivities->links() }}
                            </div>
                        @endif
                    </div>

                    <div class="bg-slate-50 px-6 py-3 border-t border-slate-100 text-right">
                        <button wire:click="closeGlobalHistoryModal" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-200/60 rounded-xl transition">
                            Tutup
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endif
</div>
