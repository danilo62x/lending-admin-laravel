<?php

namespace Database\Seeders;

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanProduct;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Produtos de crédito (usa o índice sequencial da factory para cobrir todos os tipos)
        $loanProducts = LoanProduct::factory()->count(6)->create();

        // Tomadores
        $borrowers = Borrower::factory()->count(30)->create();

        // Empréstimos
        $statuses = ['analise', 'aprovado', 'ativo', 'ativo', 'ativo', 'quitado', 'inadimplente'];

        Loan::factory()
            ->count(60)
            ->recycle($borrowers)
            ->recycle($loanProducts)
            ->create()
            ->each(function (Loan $loan): void {
                // Gera parcelas para empréstimos ativos, quitados ou inadimplentes
                if (in_array($loan->status, ['ativo', 'quitado', 'inadimplente'])) {
                    $loan->generateRepayments();

                    // Marca algumas parcelas como pagas de acordo com o status
                    $repayments = $loan->repayments()->orderBy('installment_number')->get();

                    if ($loan->status === 'quitado') {
                        // Todas pagas
                        $loan->repayments()->update([
                            'paid'    => true,
                            'paid_at' => now()->subDays(rand(1, 30)),
                        ]);
                    } elseif ($loan->status === 'inadimplente') {
                        // Primeiras pagas, últimas em aberto
                        $paidCount = (int) ceil($repayments->count() * 0.4);
                        foreach ($repayments->take($paidCount) as $r) {
                            $r->update(['paid' => true, 'paid_at' => Carbon::parse($r->due_at)->subDays(rand(0, 5))]);
                        }
                    } else {
                        // Ativo: paga parcelas passadas
                        foreach ($repayments as $r) {
                            if (Carbon::parse($r->due_at)->isPast()) {
                                $r->update(['paid' => true, 'paid_at' => Carbon::parse($r->due_at)->addDays(rand(0, 3))]);
                            }
                        }
                    }
                }
            });
    }
}
