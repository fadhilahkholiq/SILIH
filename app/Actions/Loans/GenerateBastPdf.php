<?php

namespace App\Actions\Loans;

use App\Models\Loan;
use App\Services\OrganizationSettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateBastPdf
{
    public function __construct(
        private readonly OrganizationSettingsService $organizationSettings,
    ) {}

    public function execute(Loan $loan): string
    {
        $loan->loadMissing([
            'borrower',
            'operator',
            'items.asset',
            'items.assetUnit',
            'items.parentKitAsset',
            'deposits',
        ]);

        $org = $this->organizationSettings->all();

        $borrowerSignatureDataUri = $this->toDataUri($loan->borrower_signature_path);
        $operatorSignatureDataUri = $this->toDataUri($loan->operator_signature_path);

        $pdf = Pdf::loadView('pdf.bast', [
            'loan' => $loan,
            'org' => $org,
            'borrowerSignature' => $borrowerSignatureDataUri,
            'operatorSignature' => $operatorSignatureDataUri,
        ])->setPaper('a4', 'portrait');

        $path = "bast/{$loan->loan_code}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        $loan->update(['bast_pdf_path' => $path]);

        return $path;
    }

    private function toDataUri(?string $relativePath): ?string
    {
        if ($relativePath === null || $relativePath === '' || ! Storage::disk('local')->exists($relativePath)) {
            return null;
        }

        $bytes = Storage::disk('local')->get($relativePath);
        if ($bytes === null) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bytes);
    }
}
