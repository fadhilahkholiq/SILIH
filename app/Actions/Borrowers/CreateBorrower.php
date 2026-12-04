<?php

namespace App\Actions\Borrowers;

use App\Models\Borrower;
use App\Models\Setting;
use App\Services\PhoneNormalizer;
use Illuminate\Support\Facades\DB;

class CreateBorrower
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Borrower
    {
        return DB::transaction(function () use ($data): Borrower {
            $memberCode = ! empty($data['member_code'])
                ? strtoupper(trim((string) $data['member_code']))
                : (! empty($data['user_id']) ? $this->generateMemberCode() : null);

            return Borrower::query()->create([
                'user_id' => $data['user_id'] ?? null,
                'member_code' => $memberCode,
                'name' => $data['name'],
                'phone' => PhoneNormalizer::normalize((string) $data['phone']),
                'email' => $data['email'] ?? null,
                'organization_unit' => $data['organization_unit'] ?? null,
                'address' => $data['address'] ?? null,
                'identity_type' => $data['identity_type'] ?? null,
                'identity_number' => $data['identity_number'] ?? null,
                'is_suspended' => (bool) ($data['is_suspended'] ?? false),
                'suspension_reason' => $data['suspension_reason'] ?? null,
            ]);
        });
    }

    private function generateMemberCode(): string
    {
        $prefix = (string) (Setting::query()->where('key', 'numbering.member_prefix')->value('value') ?? 'MBR');
        $year = now()->format('Y');
        $seq = Borrower::withTrashed()->count() + 1;

        do {
            $code = sprintf('%s-%s-%04d', strtoupper($prefix), $year, $seq);
            $seq++;
        } while (Borrower::withTrashed()->where('member_code', $code)->exists());

        return $code;
    }
}
