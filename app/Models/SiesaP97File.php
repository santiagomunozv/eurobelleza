<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiesaP97File extends Model
{
    protected $fillable = [
        'file_name',
        'generated_at',
        'processed_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}
