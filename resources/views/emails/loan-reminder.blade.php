<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="font-family: sans-serif; color: #0e0f0c; line-height: 1.5;">
    <h2 style="margin-bottom: 8px;">{{ $orgName }}</h2>
    <p>{{ __('reminders.greeting', ['name' => $loan->borrower?->name ?? '']) }}</p>
    <p>{{ $summaryLine }}</p>
    <p>
        <strong>{{ __('loans.loan_code') }}:</strong> {{ $loan->loan_code }}<br>
        <strong>{{ __('loans.due_at') }}:</strong> {{ $dueFormatted }}
    </p>
</body>
</html>
