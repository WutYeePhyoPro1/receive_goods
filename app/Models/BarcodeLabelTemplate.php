<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarcodeLabelTemplate extends Model
{
    public const FONT_FAMILIES = [
        'Arial' => 'Arial, Helvetica, sans-serif',
        'Helvetica' => 'Helvetica, Arial, sans-serif',
        'Verdana' => 'Verdana, Geneva, sans-serif',
        'Tahoma' => 'Tahoma, Arial, sans-serif',
        'Georgia' => 'Georgia, serif',
        'Times New Roman' => '"Times New Roman", Times, serif',
        'Courier New' => '"Courier New", Courier, monospace',
    ];

    protected $fillable = [
        'name',
        'layout',
    ];

    protected $casts = [
        'layout' => 'array',
    ];
}
