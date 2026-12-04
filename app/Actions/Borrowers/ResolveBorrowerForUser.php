<?php

namespace App\Actions\Borrowers;

use App\Models\Borrower;
use App\Models\User;

class ResolveBorrowerForUser
{
    public function __construct(
        private readonly CreateBorrower $createBorrower,
    ) {}

    public function execute(User $user): Borrower
    {
        $existing = Borrower::query()->where('user_id', $user->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        return $this->createBorrower->execute([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone ?: '62000000000',
            'email' => $user->email,
        ]);
    }
}
