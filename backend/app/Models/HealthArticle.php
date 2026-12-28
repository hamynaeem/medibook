<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthArticle extends Model
{
    protected $fillable = [
        'title',
        'category',
        'summary',
        'read_time',
        'published_date',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'published_date' => 'date',
            'is_published' => 'boolean',
        ];
    }
}
