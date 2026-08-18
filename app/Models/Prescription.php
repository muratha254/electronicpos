<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToBranch;

class Prescription extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'shop_id',
        'rx_number',
        'patient_name',
        'patient_phone',
        'doctor_name',
        'diagnosis_notes',
        'status',
        'created_by',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    public function items()
    {
        return $this->hasMany(PrescriptionItem::class, 'prescription_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
