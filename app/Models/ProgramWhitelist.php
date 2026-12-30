<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgramWhitelist extends Model
{
    use SoftDeletes;

    protected $fillable = ['program_id', 'name', 'email'];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }
}
