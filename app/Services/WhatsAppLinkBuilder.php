<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Setting;

class WhatsAppLinkBuilder
{
    public function forLoan(Loan $loan): ?string
    {
        $loan->loadMissing('borrower');
        $phone = PhoneNormalizer::normalize((string) ($loan->borrower?->phone ?? ''));

        if ($phone === '') {
            return null;
        }

        $template = Setting::query()->where('key', 'notifications.whatsapp_template')->value('value');
        if (! is_string($template) || trim($template) === '') {
            $template = __('loans.whatsapp_default_template');
        }

        $timezone = (string) (Setting::query()->where('key', 'org.timezone')->value('value') ?? config('app.timezone', 'Asia/Jakarta'));
        $dueFormatted = $loan->due_at?->copy()->setTimezone($timezone)->format('d/m/Y H:i') ?? '';

        $message = str_replace(
            ['{name}', '{loan_code}', '{due_at}'],
            [(string) ($loan->borrower?->name ?? ''), $loan->loan_code, $dueFormatted],
            $template,
        );

        return "https://wa.me/{$phone}?text=".rawurlencode($message);
    }
}
