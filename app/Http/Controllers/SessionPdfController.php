<?php

namespace App\Http\Controllers;

use App\Models\ManageSession;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SessionPdfController extends Controller
{
    public function show(ManageSession $session): BinaryFileResponse
    {
        ManageSession::ensureExtraColumns();
        $path = $session->pdfAbsolutePath();
        abort_unless($path, 404, 'Session PDF not found.');

        $name = $session->pdf_original_name ?: ('session-'.$session->id.'.pdf');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$name.'"',
        ]);
    }
}
