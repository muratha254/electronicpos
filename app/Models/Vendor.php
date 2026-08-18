<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'business_name',
        'business_registration',
        'logo',
        'status',
        'subscription_start',
        'subscription_end',
        'is_trial',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_trial' => 'boolean',
        'subscription_start' => 'date',
        'subscription_end' => 'date',
    ];

    /**
     * Get all users belonging to this vendor
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get all products for this vendor
     */
    public function products()
    {
        return $this->hasMany(Produk::class);
    }

    /**
     * Get all categories for this vendor
     */
    public function categories()
    {
        return $this->hasMany(Kategori::class);
    }

    /**
     * Get all suppliers for this vendor
     */
    public function suppliers()
    {
        return $this->hasMany(Supplier::class);
    }

    /**
     * Check if vendor subscription is active
     */
    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->is_trial) {
            return true;
        }

        if ($this->subscription_end && $this->subscription_end->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Generate unique slug from name
     */
    public static function generateSlug(string $name): string
    {
        $slug = \Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        while (self::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}













