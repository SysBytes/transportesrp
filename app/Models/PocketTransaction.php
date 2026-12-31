<?php

namespace App\Models;

use App\Enums\PocketTransactionType;
use App\Exceptions\ImmutableLedgerException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PocketTransaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected static bool $allowControlledMutation = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'bank_account_id',
        'pocket_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'reference',
        'description',
        'attachment_path',
        'trip_id',
        'user_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PocketTransactionType::class,
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public static function allowControlledMutation(callable $callback): mixed
    {
        $previous = static::$allowControlledMutation;
        static::$allowControlledMutation = true;

        try {
            return $callback();
        } finally {
            static::$allowControlledMutation = $previous;
        }
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            if (! static::$allowControlledMutation) {
                throw ImmutableLedgerException::cannotModify();
            }
        });

        static::deleting(function (): void {
            if (! static::$allowControlledMutation) {
                throw ImmutableLedgerException::cannotDelete();
            }
        });
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function pocket(): BelongsTo
    {
        return $this->belongsTo(Pocket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }
}
