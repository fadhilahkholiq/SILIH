<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>BAST - {{ $loan->loan_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0e0f0c; line-height: 1.45; }
        .header { border-bottom: 2px solid #0e0f0c; padding-bottom: 10px; margin-bottom: 16px; }
        .org-name { font-size: 16px; font-weight: bold; color: #0e0f0c; margin: 0; }
        .org-meta { font-size: 10px; color: #454745; margin-top: 2px; }
        .doc-title { font-size: 13px; font-weight: bold; text-align: center; text-transform: uppercase; margin: 12px 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 3px 6px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items-table th, .items-table td { border: 1px solid #868685; padding: 6px; text-align: left; }
        .items-table th { background-color: #e8ebe6; font-weight: bold; font-size: 10px; text-transform: uppercase; }
        .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; padding: 8px; }
        .sig-box { height: 70px; margin: 8px auto; }
        .sig-box img { max-height: 66px; max-width: 180px; }
        .sig-line { border-top: 1px solid #0e0f0c; width: 70%; margin: 6px auto 0; padding-top: 4px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <p class="org-name">{{ $org['name'] ?? 'SILIH' }}</p>
        <p class="org-meta">
            {{ $org['tagline'] ?? '' }}
            @if(!empty($org['address'])) | {{ $org['address'] }} @endif
            @if(!empty($org['phone'])) | {{ $org['phone'] }} @endif
        </p>
    </div>

    <div class="doc-title">{{ __('loans.bast_document_title') }}</div>

    <table class="meta-table">
        <tr>
            <td style="width: 18%;"><strong>{{ __('loans.loan_code') }}</strong></td>
            <td style="width: 32%;">: {{ $loan->loan_code }}</td>
            <td style="width: 18%;"><strong>{{ __('loans.loaned_at') }}</strong></td>
            <td style="width: 32%;">: {{ $loan->loaned_at?->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('loans.borrower_name') }}</strong></td>
            <td>: {{ $loan->borrower?->name }}</td>
            <td><strong>{{ __('loans.due_at') }}</strong></td>
            <td>: {{ $loan->due_at?->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('loans.borrower_phone') }}</strong></td>
            <td>: {{ $loan->borrower?->phone }}</td>
            <td><strong>{{ __('loans.operator_name') }}</strong></td>
            <td>: {{ $loan->operator?->name }}</td>
        </tr>
        @if(!empty($loan->purpose))
            <tr>
                <td><strong>{{ __('loans.purpose') }}</strong></td>
                <td colspan="3">: {{ $loan->purpose }}</td>
            </tr>
        @endif
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 24%;">{{ __('catalog.sku') }} / {{ __('catalog.unit_code') }}</th>
                <th style="width: 36%;">{{ __('catalog.asset_name') }}</th>
                <th style="width: 12%;">{{ __('catalog.quantity') }}</th>
                <th style="width: 22%;">{{ __('catalog.condition') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($loan->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->assetUnit?->unit_code ?? $item->asset?->sku }}</td>
                    <td>
                        {{ $item->asset?->name }}
                        @if($item->parentKitAsset)
                            <br><small>({{ $item->parentKitAsset->name }})</small>
                        @endif
                    </td>
                    <td>{{ $item->quantity_loaned }}</td>
                    <td>{{ __($item->condition_out->labelKey()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($loan->deposits->isNotEmpty())
        <p>
            <strong>{{ __('loans.deposit_title') }}:</strong>
            @foreach($loan->deposits as $dep)
                {{ __("enums.deposit_type.{$dep->type->value}") }}
                @if($dep->amount) ({{ $org['currency'] ?? 'IDR' }} {{ number_format((float) $dep->amount, 0, ',', '.') }}) @endif
                @if($dep->description) - {{ $dep->description }} @endif
            @endforeach
        </p>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div>{{ __('loans.borrower_signature') }}</div>
                <div class="sig-box">
                    @if($borrowerSignature)
                        <img src="{{ $borrowerSignature }}" alt="Borrower Signature">
                    @endif
                </div>
                <div class="sig-line">{{ $loan->borrower?->name }}</div>
            </td>
            <td>
                <div>{{ __('loans.operator_signature') }}</div>
                <div class="sig-box">
                    @if($operatorSignature)
                        <img src="{{ $operatorSignature }}" alt="Operator Signature">
                    @endif
                </div>
                <div class="sig-line">{{ $loan->operator?->name }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
