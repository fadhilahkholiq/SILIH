<?php

namespace App\Mail;

use App\Enums\ReminderType;
use App\Models\Loan;
use App\Services\OrganizationSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoanReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Loan $loan,
        public readonly ReminderType $reminderType,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __("reminders.subject_{$this->reminderType->value}", ['code' => $this->loan->loan_code]),
        );
    }

    public function content(): Content
    {
        $org = app(OrganizationSettingsService::class)->all();
        $timezone = $org['timezone'] ?? config('app.timezone', 'Asia/Jakarta');
        $dueFormatted = $this->loan->due_at?->copy()->setTimezone($timezone)->format('d/m/Y H:i') ?? '';

        return new Content(
            view: 'emails.loan-reminder',
            with: [
                'loan' => $this->loan,
                'orgName' => $org['name'] ?? 'SILIH',
                'dueFormatted' => $dueFormatted,
                'summaryLine' => __("reminders.body_{$this->reminderType->value}", [
                    'code' => $this->loan->loan_code,
                    'due' => $dueFormatted,
                ]),
            ],
        );
    }
}
