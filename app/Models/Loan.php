<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number',
        'borrower_id',
        'loan_product_id',
        'principal',
        'interest_rate',
        'installments',
        'status',
        'disbursed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'principal'    => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'installments' => 'integer',
            'disbursed_at' => 'datetime',
        ];
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function loanProduct(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(Repayment::class);
    }

    /**
     * Valor mensal da parcela (PMT simples com juros compostos).
     */
    public function getInstallmentAmountAttribute(): float
    {
        $principal = (float) $this->principal;
        $rate      = (float) $this->interest_rate / 100;
        $n         = (int) $this->installments;

        if ($rate === 0.0 || $n === 0) {
            return $n > 0 ? $principal / $n : 0;
        }

        return $principal * ($rate * pow(1 + $rate, $n)) / (pow(1 + $rate, $n) - 1);
    }

    /**
     * Gera as parcelas do empréstimo a partir da data de desembolso.
     */
    public function generateRepayments(): void
    {
        $this->repayments()->delete();

        $amount  = $this->installment_amount;
        $baseDate = $this->disbursed_at ?? now();

        for ($i = 1; $i <= $this->installments; $i++) {
            $this->repayments()->create([
                'installment_number' => $i,
                'due_at'             => $baseDate->copy()->addMonths($i),
                'amount'             => round($amount, 2),
                'paid'               => false,
            ]);
        }
    }
}
