<?php

namespace App\Http\Controllers;

use App\Actions\Loans\GenerateBastPdf;
use App\Models\InspectionPhoto;
use App\Models\Loan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function downloadBast(Loan $loan, GenerateBastPdf $generator): StreamedResponse
    {
        $this->authorize('downloadBast', $loan);

        $path = $loan->bast_pdf_path;
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            $path = $generator->execute($loan);
        }

        return Storage::disk('local')->download($path, "BAST-{$loan->loan_code}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function showSignature(Loan $loan, string $party): StreamedResponse
    {
        $this->authorize('viewPrivateFile', $loan);

        $path = match ($party) {
            'borrower' => $loan->borrower_signature_path,
            'operator' => $loan->operator_signature_path,
            default => null,
        };

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function showInspectionPhoto(Loan $loan, InspectionPhoto $photo): StreamedResponse
    {
        $this->authorize('viewPrivateFile', $loan);

        $photo->loadMissing('loanInspection.loanItem');
        abort_if($photo->loanInspection?->loanItem?->loan_id !== $loan->id, 404);
        abort_if(! Storage::disk('local')->exists($photo->file_path), 404);

        return Storage::disk('local')->response($photo->file_path);
    }
}
