<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $guarded = [];

    protected $fillable = [
        'title',
        'category_id',
        'description',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'location',
        'submission_start_date',
        'deadline',
        'status',
        'image_path',
        'publication_id',
        'form_publication_id',
        'time_limit',
        'created_by',
        'visibility_type',
        'target_program_ids',
        'target_submission_ids',
        'other_submission_format',
        'submission_external_link',
        'submission_pdf_form',
        'announcement_start_date',
        'announcement_end_date',
        'material_url',
    ];

    /**
     * Combine all casts inside the casts() method.
     */
    protected function casts(): array
    {
        return [
            'target_program_ids'      => 'array',
            'target_submission_ids'   => 'array',
            'announcement_start_date' => 'datetime',
            'announcement_end_date'   => 'datetime',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ProgramType::class, 'category_id');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    public function formPublication()
    {
        return $this->belongsTo(Publication::class, 'form_publication_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function hasSubmitted()
    {
        if (!auth()->check()) {
            return false;
        }

        return $this->submissions()
                    ->where('user_id', auth()->id())
                    ->exists();
    }

    public function quizSubmissions()
    {
        return $this->hasMany(QuizSubmission::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lastEditor()
    {
        return $this->morphOne(ActivityLog::class, 'loggable')
            ->where('action', 'updated')
            ->latestOfMany();
    }

    public function targetedSubmissions()
    {
        $ids = $this->target_submission_ids ?? [];
        return Submission::with('projectDetail')->whereIn('id', $ids)->get();
    }

    public function agendas()
    {
        return $this->hasMany(ProgramAgenda::class)->orderBy('order');
    }

    public function whitelists()
    {
        return $this->hasMany(ProgramWhitelist::class);
    }

}
