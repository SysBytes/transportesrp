<?php

namespace App\Models;

use App\Enums\TripPaymentType;
use App\Exceptions\ImmutableLedgerException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripPayment extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trip_id',
        'vehicle_id',
        'bank_account_id',
        'pocket_id',
        'pocket_transaction_id',
        'payment_type',
        'amount',
        'payment_date',
        'reference',
        'receipt_path',
        'notes',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_type' => TripPaymentType::class,
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw ImmutableLedgerException::cannotModify();
        });

        static::deleting(function (): void {
            throw ImmutableLedgerException::cannotDelete();
        });
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function pocket(): BelongsTo
    {
        return $this->belongsTo(Pocket::class);
    }

    public function pocketTransaction(): BelongsTo
    {
        return $this->belongsTo(PocketTransaction::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
