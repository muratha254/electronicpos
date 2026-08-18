<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportError extends Model
{
    protected $table = 'import_errors';

    protected $guarded = [];

    protected $casts = [
        'raw_row_json' => 'array',
    ];
}
