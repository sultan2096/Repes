<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const STATUS_RECORDED = 'recorded';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = ['activite_id', 'budget_line_id', 'label', 'amount', 'spent_at', 'created_by', 'status', 'receipt_path', 'validated_by', 'validated_at', 'cancel_reason'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'spent_at' => 'date', 'validated_at' => 'datetime'];
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function budgetLine(): BelongsTo
    {
        return $this->belongsTo(BudgetLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isValidated(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }


    public function hasReceipt(): bool
    {
        return filled($this->receipt_path);
    }
}
