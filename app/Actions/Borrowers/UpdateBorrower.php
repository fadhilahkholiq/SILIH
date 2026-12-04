<?php

namespace App\Actions\Borrowers;

use App\Models\Borrower;
use App\Services\PhoneNormalizer;
use Illuminate\Support\Facades\DB;

class UpdateBorrower
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Borrower $borrower, array $data): Borrower
    {
        return DB::transaction(function () use ($borrower, $data): Borrower {
            $borrower->update([
                'user_id' => $data['user_id'] ?? $borrower->user_id,
                'member_code' => isset($data['member_code']) && $data['member_code'] !== ''
                    ? strtoupper(trim((string) $data['member_code']))
                    : $borrower->member_code,
                'name' => $data['name'],
                'phone' => PhoneNormalizer::normalize((string) $data['phone']),
                'email' => $data['email'] ?? null,
                'organization_unit' => $data['organization_unit'] ?? null,
                'address' => $data['address'] ?? null,
                'identity_type' => $data['identity_type'] ?? null,
                'identity_number' => $data['identity_number'] ?? null,
                'is_suspended' => (bool) ($data['is_suspended'] ?? $borrower->is_suspended),
                'suspension_reason' => $data['suspension_reason'] ?? null,
            ]);

            return $borrower->fresh();
        });
    }
}
