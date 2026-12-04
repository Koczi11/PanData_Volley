<?php

declare(strict_types=1);

namespace App\Service;

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfReportService
{
    public function __construct(private readonly string $viewsBasePath)
    {
    }

    /**
     * @param array<string, mixed> $reportData
     */
    public function renderMatchReportPdf(array $reportData, string $clubName): string
    {
        $html = $this->renderTemplate('reports/match-pdf', [
            'reportData' => $reportData,
            'clubName' => $clubName,
            'generatedAt' => new \DateTimeImmutable('now'),
        ]);

        return $this->compilePdf($html);
    }

    /**
     * @param array<string, mixed> $reportData
     */
    public function renderPlayerCardPdf(array $reportData, string $clubName): string
    {
        $html = $this->renderTemplate('reports/player-pdf', [
            'reportData' => $reportData,
            'clubName' => $clubName,
            'generatedAt' => new \DateTimeImmutable('now'),
        ]);

        return $this->compilePdf($html);
    }

    /**
     * @param array<string, mixed> $variables
     */
    private function renderTemplate(string $template, array $variables): string
    {
        $templatePath = rtrim($this->viewsBasePath, '/\\') . '/' . $template . '.html.php';
        if (!is_file($templatePath)) {
            throw new \RuntimeException('PDF template not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);
        ob_start();
        require $templatePath;
        return (string) ob_get_clean();
    }

    private function compilePdf(string $html): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }
}
