<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FileProcessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'file_name',
        'file_type',
        'original_path',
        'staging_path',
        'parquet_path',
        'status',
        'row_count',
        'error_message',
        'metadata'
    ];

    protected $casts = [
        'metadata' => 'array',
    ];
}
