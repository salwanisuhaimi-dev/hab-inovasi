<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getFormattedAnswerAttribute(): string
    {
        $text = preg_replace_callback('/\(route:([a-zA-Z0-9._-]+)\)/', function ($matches) {
            $routeName = $matches[1];
            return Route::has($routeName) ? '(' . route($routeName) . ')' : '(#)';
        }, $this->answer);

        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
