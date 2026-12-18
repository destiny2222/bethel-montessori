<?php

namespace App\Services;

use App\Models\IssuedCertificate;
use App\Models\StudentIdCard;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfDocument;
use Illuminate\Support\Str;

class DocumentPdfService
{
    /**
     * Standard CR80 ID card size (85.6mm x 54mm) in PDF points, landscape.
     *
     * @var array{0: float, 1: float, 2: float, 3: float}
     */
    public const ID_CARD_PAPER = [0, 0, 242.65, 153.07];

    /**
     * Render an issued certificate as an A4 landscape PDF.
     */
    public function certificate(IssuedCertificate $certificate): DomPdfDocument
    {
        return Pdf::loadView('pdf.certificate', [
            'certificate' => $certificate->loadMissing('branch'),
        ])->setPaper('a4', 'landscape');
    }

    /**
     * Render a student ID card as a CR80-sized PDF.
     */
    public function idCard(StudentIdCard $idCard): DomPdfDocument
    {
        return Pdf::loadView('pdf.id-card', [
            'idCard' => $idCard->loadMissing(['branch', 'student']),
        ])->setPaper(self::ID_CARD_PAPER);
    }

    /**
     * Build a safe download filename from a document number such as "GRA/CERT/2026/0001".
     */
    public function filename(string $documentNumber): string
    {
        return Str::slug(str_replace('/', '-', $documentNumber)).'.pdf';
    }
}
