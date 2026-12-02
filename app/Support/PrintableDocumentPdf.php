<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf as PdfFacade;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Traits\Localizable;

class PrintableDocumentPdf
{
    use Localizable;

    public function loadView(string $view, array $data): PDF
    {
        // The current PDF font set has no Simplified Chinese glyphs.
        $locale = app()->getLocale() === 'zh-CN' ? 'en' : null;

        return $this->withLocale($locale, fn () => PdfFacade::loadView($view, $data));
    }
}
