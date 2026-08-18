<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToBranch;

class Member extends Model
{
    use HasFactory, BelongsToBranch;

    protected $table = 'member';
    protected $primaryKey = 'id_member';
    protected $guarded = [];
}
