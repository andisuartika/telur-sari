<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Expense;
use Illuminate\Support\Facades\DB;

/** Pengeluaran operasional. Tidak dihapus, tetapi dibatalkan dengan alasan. */
class ExpenseService
{
    /** @param  array{spent_at:string, category:string, amount:int, method:PaymentMethod, note?:?string}  $data */
    public function record(array $data): Expense
    {
        $this->check($data);

        return Expense::create($this->attributes($data));
    }

    public function update(Expense $expense, array $data): Expense
    {
        $this->check($data);

        return DB::transaction(function () use ($expense, $data) {
            $expense = Expense::lockForUpdate()->findOrFail($expense->id);

            if ($expense->voided_at) {
                throw new BusinessRuleException('Pengeluaran yang sudah dibatalkan tidak bisa diubah.');
            }

            $expense->update($this->attributes($data));

            return $expense;
        });
    }

    public function void(Expense $expense, string $reason): void
    {
        DB::transaction(function () use ($expense, $reason) {
            $expense = Expense::lockForUpdate()->findOrFail($expense->id);

            if ($expense->voided_at) {
                throw new BusinessRuleException('Pengeluaran ini sudah dibatalkan.');
            }

            $expense->update(['voided_at' => now(), 'void_reason' => $reason]);
        });
    }

    private function check(array $data): void
    {
        if ($data['amount'] <= 0) {
            throw new BusinessRuleException('Jumlah pengeluaran harus lebih dari nol.');
        }
    }

    private function attributes(array $data): array
    {
        return [
            'spent_at' => $data['spent_at'],
            'category' => trim($data['category']),
            'amount' => $data['amount'],
            'method' => $data['method'],
            'note' => $data['note'] ?? null,
        ];
    }
}
