<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Enums\ReminderChannel;
use App\Enums\ReminderStatus;
use App\Enums\ReminderType;
use App\Mail\LoanReminderMail;
use App\Models\Loan;
use App\Models\ReminderLog;
use App\Models\Setting;
use App\Services\FeatureToggleService;
use App\Services\OrganizationSettingsService;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendDueReminders extends Command
{
    protected $signature = 'silih:send-due-reminders';

    protected $description = 'Mark overdue loans and dispatch deduplicated H-1, due-today, and overdue reminders.';

    public function handle(
        OrganizationSettingsService $orgSettings,
        FeatureToggleService $featureToggles,
    ): int {
        $org = $orgSettings->all();
        $timezone = $org['timezone'] ?: config('app.timezone', 'Asia/Jakarta');
        $now = now($timezone);
        $todayStr = $now->toDateString();
        $tomorrowStr = $now->copy()->addDay()->toDateString();

        $settings = Setting::query()
            ->where('group', 'notifications')
            ->pluck('value', 'key');

        $emailEnabled = (bool) ($settings->get('notifications.email_enabled') ?? true);
        $hMinus1Enabled = (bool) ($settings->get('notifications.h_minus_1_enabled') ?? true);
        $dueTodayEnabled = (bool) ($settings->get('notifications.due_today_enabled') ?? true);
        $overdueEnabled = (bool) ($settings->get('notifications.overdue_enabled') ?? true);
        $webhookUrl = $settings->get('notifications.webhook_url');
        $webhookSecret = $settings->get('notifications.webhook_secret');
        $webhooksEnabled = $featureToggles->isEnabled('webhooks') && is_string($webhookUrl) && trim($webhookUrl) !== '';

        $loans = Loan::query()
            ->with('borrower')
            ->whereIn('status', [
                LoanStatus::Active->value,
                LoanStatus::PartiallyReturned->value,
                LoanStatus::Overdue->value,
            ])
            ->get();

        $sentCount = 0;

        foreach ($loans as $loan) {
            if ($loan->due_at === null) {
                continue;
            }

            $dueLocal = $loan->due_at->copy()->setTimezone($timezone);

            if ($dueLocal->lessThan($now)) {
                if ($loan->status !== LoanStatus::Overdue) {
                    $loan->update(['status' => LoanStatus::Overdue->value]);
                }
                if (! $overdueEnabled) {
                    continue;
                }
                $type = ReminderType::Overdue;
            } elseif ($dueLocal->toDateString() === $todayStr) {
                if (! $dueTodayEnabled) {
                    continue;
                }
                $type = ReminderType::DueToday;
            } elseif ($dueLocal->toDateString() === $tomorrowStr) {
                if (! $hMinus1Enabled) {
                    continue;
                }
                $type = ReminderType::HMinus1;
            } else {
                continue;
            }

            if ($emailEnabled && ! empty($loan->borrower?->email)) {
                if ($this->dispatchChannel($loan, ReminderChannel::Email, $type, $todayStr, function () use ($loan, $type): string {
                    Mail::to($loan->borrower->email)->send(new LoanReminderMail($loan, $type));

                    return 'sent';
                })) {
                    $sentCount++;
                }
            }

            if ($webhooksEnabled) {
                if ($this->dispatchChannel($loan, ReminderChannel::Webhook, $type, $todayStr, function () use ($loan, $type, $webhookUrl, $webhookSecret): string {
                    $payload = [
                        'event' => 'loan.reminder',
                        'reminder_type' => $type->value,
                        'loan_code' => $loan->loan_code,
                        'borrower_name' => $loan->borrower?->name,
                        'borrower_phone' => $loan->borrower?->phone,
                        'due_at' => $loan->due_at?->toIso8601String(),
                    ];

                    $request = Http::timeout(5);
                    if (is_string($webhookSecret) && $webhookSecret !== '') {
                        $signature = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), $webhookSecret);
                        $request = $request->withHeaders(['X-Silih-Signature' => $signature]);
                    }

                    $response = $request->post($webhookUrl, $payload);
                    if (! $response->successful()) {
                        throw new \RuntimeException("HTTP {$response->status()}");
                    }

                    return substr($response->body(), 0, 200);
                })) {
                    $sentCount++;
                }
            }
        }

        $this->info("Dispatched {$sentCount} reminders.");

        return self::SUCCESS;
    }

    private function dispatchChannel(
        Loan $loan,
        ReminderChannel $channel,
        ReminderType $type,
        string $dateStr,
        callable $sender,
    ): bool {
        $alreadyLogged = ReminderLog::query()
            ->where('loan_id', $loan->id)
            ->where('channel', $channel->value)
            ->where('reminder_type', $type->value)
            ->whereDate('reminder_date', $dateStr)
            ->exists();

        if ($alreadyLogged) {
            return false;
        }

        $status = ReminderStatus::Sent;
        $excerpt = null;

        try {
            $excerpt = (string) $sender();
        } catch (Throwable $exception) {
            $status = ReminderStatus::Failed;
            $excerpt = substr($exception->getMessage(), 0, 255);
        }

        try {
            ReminderLog::query()->create([
                'loan_id' => $loan->id,
                'channel' => $channel->value,
                'reminder_type' => $type->value,
                'reminder_date' => $dateStr,
                'status' => $status->value,
                'response_excerpt' => $excerpt ?: null,
                'sent_at' => now(),
            ]);

            return $status === ReminderStatus::Sent;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
