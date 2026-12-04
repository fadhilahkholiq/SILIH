<?php

namespace App\Actions\Borrowers;

use App\Models\Borrower;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteBorrower
{
    public function execute(Borrower $borrower): void
    {
        if ($borrower->loans()->exists() || $borrower->reservations()->exists()) {
            throw ValidationException::withMessages([
                'borrower' => [__('loans.borrower_has_transactions')],
            ]);
        }

        DB::transaction(function () use ($borrower): void {
            $borrower->delete();
        });
    }
}
