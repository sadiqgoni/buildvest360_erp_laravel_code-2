<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class PdfController extends Controller
{
    public function agreement(Request $request, LegalDocument $legalDocument): Response
    {
        $this->authorizeAccess($request, $legalDocument->project?->client_id);

        $pdf = Pdf::loadView('pdf.document', [
            'title' => $legalDocument->document_title,
            'body' => $legalDocument->document_body,
            'reference' => $legalDocument->document_number,
            'signatures' => [
                'client_name' => $legalDocument->client_signature_name,
                'client_signed_at' => $legalDocument->client_signed_at?->format('d M Y, H:i'),
                'client_ip' => $legalDocument->client_signature_ip,
                'company_name' => $legalDocument->company_signatory,
                'company_signed_at' => $legalDocument->company_signed_at?->format('d M Y, H:i'),
            ],
        ]);

        return $pdf->download($legalDocument->document_number . '.pdf');
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $this->authorizeAccess($request, $payment->project?->client_id);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'outstanding' => $payment->project?->outstandingBalance() ?? 0,
        ]);

        return $pdf->download($payment->receipt_number . '.pdf');
    }

    public function notice(Request $request, \App\Models\LegalNotice $legalNotice): Response
    {
        $this->authorizeAccess($request, $legalNotice->project?->client_id);

        $pdf = Pdf::loadView('pdf.document', [
            'title' => $legalNotice->notice_type,
            'body' => $legalNotice->body,
            'reference' => $legalNotice->notice_number,
        ]);

        return $pdf->download($legalNotice->notice_number . '.pdf');
    }

    /**
     * Staff can access everything; a client can only access their own documents.
     */
    protected function authorizeAccess(Request $request, ?int $ownerClientId): void
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        if ($user->isStaff()) {
            return;
        }

        abort_unless(filled($user->client_id) && $user->client_id === $ownerClientId, 403);
    }
}
