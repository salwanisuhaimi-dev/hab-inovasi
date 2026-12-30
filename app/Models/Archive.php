<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Archive extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'project_name',
        'group_name',
        'track',
        'competition',
        'achievement',
        'thumbnail',
        'image_paths',
        'video_link',
        'description',
        'portfolio',
        'year'
    ];

    protected $casts = [
        'image_paths' => 'array'
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function competitions()
    {
        return $this->belongsToMany(Competition::class)
                ->withPivot('achievement', 'year')
                ->withTimestamps();
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }
}
