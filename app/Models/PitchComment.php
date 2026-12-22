<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PitchComment extends Model
{
    protected $fillable = ['pitch_id', 'user_id', 'body'];

    public function pitch()
    {
        return $this->belongsTo(Pitch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
