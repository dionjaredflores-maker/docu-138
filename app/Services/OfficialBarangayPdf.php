<?php

namespace App\Services;

class OfficialBarangayPdf extends \FPDF
{
    public function setFontPath(string $dir): void
    {
        $this->fontpath = rtrim($dir, "/\\") . DIRECTORY_SEPARATOR;
    }

    public function setCellMargin(float $margin): void
    {
        $this->cMargin = $margin;
    }

    public function getCellMargin(): float
    {
        return $this->cMargin;
    }

    /**
     * Draws Barangay 138's crisp black dotted page frame matching Word's basicBlackDots border.
     */
    public function drawDottedPageBorder(float $inset = 8.5, float $step = 2.4, float $dotSize = 0.50): void
    {
        $right = 210.0 - $inset;
        $bottom = 297.0 - $inset;
        $half = $dotSize / 2.0;

        $this->SetFillColor(0, 0, 0);

        for ($x = $inset; $x <= $right + 0.01; $x += $step) {
            $this->Rect($x - $half, $inset - $half, $dotSize, $dotSize, 'F');
            $this->Rect($x - $half, $bottom - $half, $dotSize, $dotSize, 'F');
        }

        for ($y = $inset + $step; $y < $bottom - 0.01; $y += $step) {
            $this->Rect($inset - $half, $y - $half, $dotSize, $dotSize, 'F');
            $this->Rect($right - $half, $y - $half, $dotSize, $dotSize, 'F');
        }
    }
}
