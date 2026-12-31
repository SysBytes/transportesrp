<?php

namespace App\Models;

use App\Enums\VehicleOwnershipType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'plate',
        'brand',
        'model',
        'owner_name',
        'owner_phone',
        'driver_name',
        'driver_document',
        'driver_phone',
        'ownership_type',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ownership_type' => VehicleOwnershipType::class,
            'is_active' => 'boolean',
        ];
    }

    protected function plate(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => mb_strtoupper(trim($value)),
        );
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    public function tripPayments(): HasMany
    {
        return $this->hasMany(TripPayment::class);
    }
}
