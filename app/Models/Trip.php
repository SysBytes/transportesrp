<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trip_code',
        'vehicle_id',
        'client_id',
        'origin',
        'destination',
        'cargo_description',
        'trip_date',
        'freight_value',
        'client_charge_value',
        'total_paid',
        'balance_due',
        'status',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trip_date' => 'date',
            'freight_value' => 'decimal:2',
            'client_charge_value' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'status' => TripStatus::class,
        ];
    }

    protected function tripCode(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => mb_strtoupper(trim($value)),
        );
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TripPayment::class);
    }

    public function pocketTransactions(): HasMany
    {
        return $this->hasMany(PocketTransaction::class, 'trip_id');
    }
}
