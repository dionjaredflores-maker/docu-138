<?php

namespace App\Services;

use App\Models\DocRequest;

class DocumentGenerator
{
    public function __construct(private FileStorageService $storage)
    {
    }

    /**
     * Generates a print-ready A4 PDF matching Barangay 138's official templates and stores it privately.
     *
     * @return array{disk: string, path: string}
     */
    public function make(DocRequest $req): array
    {
        $req->loadMissing(['resident', 'type']);
        $pdf = new OfficialBarangayPdf('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $this->registerOfficialFonts($pdf);

        match ($req->type->template) {
            'clearance' => $this->renderClearance($pdf, $req),
            'indigency' => $this->renderIndigency($pdf, $req),
            'jobseeker' => $this->renderJobSeeker($pdf, $req),
            'certificate' => $this->renderCertificate($pdf, $req),
            'business' => $this->renderBusinessPermit($pdf, $req),
            'building' => $this->renderBuildingPermit($pdf, $req),
            'closure' => $this->renderBusinessClosure($pdf, $req),
            default => $this->renderClearance($pdf, $req),
        };

        $binary = $pdf->Output('S');
        $path = "generated/{$req->reference_no}.pdf";

        return $this->storage->storeBinary($path, $binary, 'application/pdf');
    }

    private function registerOfficialFonts(OfficialBarangayPdf $pdf): void
    {
        $fontDir = resource_path('templates/fonts');
        if (! is_dir($fontDir)) {
            return;
        }

        $pdf->setFontPath($fontDir);

        $definitions = [
            ['EngraversMT', '', 'engr.php'],
            ['EngraversMT', 'B', 'engr.php'],
            ['ArialNarrow', '', 'arialn.php'],
            ['ArialNarrow', 'B', 'arialnb.php'],
            ['ArialNarrow', 'I', 'arialni.php'],
            ['ArialNarrow', 'BI', 'arialnbi.php'],
            ['Tahoma', '', 'tahoma.php'],
            ['Tahoma', 'B', 'tahomabd.php'],
            ['Tahoma', 'I', 'ariali.php'],
            ['Tahoma', 'BI', 'arialbi.php'],
        ];

        foreach ($definitions as [$family, $style, $file]) {
            if (is_file($fontDir . DIRECTORY_SEPARATOR . $file)) {
                $pdf->AddFont($family, $style, $file);
            }
        }
    }

    private function startOfficialPage(OfficialBarangayPdf $pdf, float $startY = 64.0, ?DocRequest $req = null): void
    {
        $pdf->AddPage();
        $bgPath = resource_path('templates/b138-bg.jpg');
        $headerPath = resource_path('templates/b138-header.jpg');

        if (is_file($bgPath)) {
            $pdf->Image($bgPath, 0, 0, 210.0, 297.0);
        }

        $pdf->drawDottedPageBorder(8.5, 2.4, 0.50);

        if (is_file($headerPath)) {
            // Cropped letterhead is 1638x367 (ratio 4.4632) -> 187.0 x 41.90 mm preserves 1:1 proportions inside dotted border
            $pdf->Image($headerPath, 11.5, 14.5, 187.0, 41.90);
        } else {
            $pdf->SetY(18);
            $pdf->SetFont('ArialNarrow', 'B', 14);
            $pdf->Cell(0, 7, 'REPUBLIC OF THE PHILIPPINES - CITY OF MANILA', 0, 1, 'C');
            $pdf->Cell(0, 7, 'BARANGAY 138, BALUT, TONDO, MANILA', 0, 1, 'C');
        }

        $pdf->SetMargins(25.4, 15.0, 25.4);

        // Stamp synchronized Reference Number cleanly inside the official frame
        if ($req && filled($req->reference_no)) {
            $pdf->SetTextColor(35, 45, 65);
            $pdf->SetFont('ArialNarrow', 'B', 8.5);
            $pdf->SetXY(25.4, 56.2);
            $pdf->Cell(159.2, 3.6, $this->enc('Ref. No.: ' . $req->reference_no), 0, 0, 'R');

            $pdf->SetFont('ArialNarrow', '', 8.0);
            $pdf->SetXY(25.4, 281.5);
            $syncFooter = 'iAppsTondo-MIS | Barangay 138, Balut, Tondo, Manila | Ref. No.: ' . $req->reference_no;
            if (filled($req->control_no)) {
                $syncFooter .= ' | Control No.: ' . $req->control_no;
            }
            $pdf->Cell(159.2, 4.0, $this->enc($syncFooter), 0, 0, 'R');
        }

        $pdf->SetX(25.4);
        $pdf->SetY($startY);
        $pdf->SetTextColor(0, 0, 0);
    }

    private function renderEngravedTitle(
        OfficialBarangayPdf $pdf,
        string $title,
        ?string $subtitle = null,
        float $targetSize = 24.0,
        string $family = 'EngraversMT',
        string $subtitleFamily = 'ArialNarrow',
        float $subtitleSize = 11.5,
        float $afterSpace = 8.0
    ): void {
        $lines = explode("\n", $title);
        $size = $targetSize;
        $maxW = 162.0;

        while ($size > 14.0) {
            $pdf->SetFont($family, 'BU', $size);
            $tooWide = false;
            foreach ($lines as $line) {
                if ($pdf->GetStringWidth($this->enc(trim($line))) > $maxW) {
                    $tooWide = true;
                    break;
                }
            }
            if (! $tooWide) {
                break;
            }
            $size -= 0.5;
        }

        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont($family, 'BU', $size);
        $lineH = max(8.0, $size * 0.42);
        foreach ($lines as $line) {
            $pdf->SetX(25.4);
            $pdf->Cell(0, $lineH, $this->enc(trim($line)), 0, 1, 'C');
        }

        if ($subtitle) {
            $pdf->Ln(1.0);
            $pdf->SetX(25.4);
            $pdf->SetFont($subtitleFamily, 'B', $subtitleSize);
            $pdf->Cell(0, 6.0, $this->enc($subtitle), 0, 1, 'C');
        }

        $pdf->Ln($afterSpace);
    }

    /**
     * Renders word-wrapped mixed-style runs cleanly using explicit line layout and Cell() with zero overlap.
     *
     * @param  array<int, array{0: string, 1?: string}>  $runs
     */
    private function writeRichParagraph(
        OfficialBarangayPdf $pdf,
        array $runs,
        float $lineH = 7.6,
        float $firstLineIndent = 12.7,
        string $family = 'ArialNarrow',
        float $size = 14.0
    ): void {
        $leftMargin = 25.4;
        $maxWidth = 210.0 - 25.4 - $leftMargin; // 159.2 mm
        $lines = [];
        $curTokens = [];
        $curW = 0.0;
        $lineIdx = 0;

        $prevMargin = $pdf->getCellMargin();
        $pdf->setCellMargin(0.0);

        try {
            $lineMaxW = fn (int $idx): float => $idx === 0 ? max(20.0, $maxWidth - $firstLineIndent) : $maxWidth;

            foreach ($runs as $run) {
                $text = $this->enc((string) ($run[0] ?? ''));
                $style = (string) ($run[1] ?? '');
                if ($text === '') {
                    continue;
                }

                $pdf->SetFont($family, $style, $size);
                $tokens = preg_split('/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

                foreach ($tokens as $tok) {
                    $isSpace = trim($tok) === '';
                    if ($isSpace && count($curTokens) === 0) {
                        continue;
                    }

                    $tokW = $pdf->GetStringWidth($tok);
                    $avail = $lineMaxW($lineIdx);

                    if (! $isSpace && $tokW > $avail) {
                        $chars = str_split($tok);
                        $buf = '';
                        $bufW = 0.0;
                        foreach ($chars as $ch) {
                            $chW = $pdf->GetStringWidth($ch);
                            $avail = $lineMaxW($lineIdx);
                            if ($buf !== '' && ($curW + $bufW + $chW > $avail)) {
                                $curTokens[] = ['text' => $buf, 'style' => $style, 'w' => $bufW];
                                $lines[] = $this->trimTrailingSpaces($curTokens);
                                $curTokens = [];
                                $curW = 0.0;
                                $lineIdx++;
                                $buf = $ch;
                                $bufW = $chW;
                            } else {
                                $buf .= $ch;
                                $bufW += $chW;
                            }
                        }
                        if ($buf !== '') {
                            $curTokens[] = ['text' => $buf, 'style' => $style, 'w' => $bufW];
                            $curW += $bufW;
                        }
                        continue;
                    }

                    if (! $isSpace && ($curW + $tokW > $avail) && count($curTokens) > 0) {
                        $lines[] = $this->trimTrailingSpaces($curTokens);
                        $curTokens = [];
                        $curW = 0.0;
                        $lineIdx++;
                    }

                    if ($isSpace && count($curTokens) === 0) {
                        continue;
                    }

                    $curTokens[] = ['text' => $tok, 'style' => $style, 'w' => $tokW];
                    $curW += $tokW;
                }
            }

            if (count($curTokens) > 0) {
                $trimmed = $this->trimTrailingSpaces($curTokens);
                if (count($trimmed) > 0) {
                    $lines[] = $trimmed;
                }
            }

            $y = $pdf->GetY();
            foreach ($lines as $idx => $lineTokens) {
                $x = $leftMargin + ($idx === 0 ? $firstLineIndent : 0.0);
                foreach ($lineTokens as $item) {
                    $pdf->SetFont($family, $item['style'], $size);
                    $pdf->SetXY($x, $y);
                    $pdf->Cell($item['w'], $lineH, $item['text'], 0, 0, 'L');
                    $x += $item['w'];
                }
                $y += $lineH;
            }

            $pdf->SetXY($leftMargin, $y);
        } finally {
            $pdf->setCellMargin($prevMargin);
        }
    }

    /**
     * @param  array<int, array{text: string, style: string, w: float}>  $tokens
     * @return array<int, array{text: string, style: string, w: float}>
     */
    private function trimTrailingSpaces(array $tokens): array
    {
        while (count($tokens) > 0 && trim($tokens[count($tokens) - 1]['text']) === '') {
            array_pop($tokens);
        }

        return $tokens;
    }

    private function cleanField(string $value): string
    {
        return rtrim(trim($value), '.');
    }

    private function renderChairmanSignature(
        OfficialBarangayPdf $pdf,
        string $validityText = 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.',
        float $sigSize = 15.0,
        float $noticeSize = 9.0,
        float $topGap = 11.0
    ): void {
        $pdf->Ln($topGap);
        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', '', $sigSize);
        $pdf->Cell(0, 6.5, 'Approved by:', 0, 1);

        $pdf->Ln(9.5);
        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'BU', $sigSize);
        $pdf->Cell(0, 6.2, 'VICTOR R. GEPTE JR.', 0, 1);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'I', $sigSize);
        $pdf->Cell(0, 6.0, 'Barangay Chairman', 0, 1);

        $pdf->Ln(6.5);
        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'BI', $noticeSize);
        $pdf->Cell(0, 4.4, $this->enc($validityText), 0, 1);
        $pdf->SetX(25.4);
        $pdf->Cell(0, 4.4, 'NOT VALID WITHOUT DRY SEAL', 0, 1);
    }

    private function renderClearance(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $this->renderResidentCertification($pdf, $req, 'BARANGAY CLEARANCE');
    }

    private function renderIndigency(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $this->startOfficialPage($pdf, 65.0, $req);
        $this->renderEngravedTitle($pdf, 'BARANGAY INDIGENCY', null, 24.0, 'EngraversMT', 'ArialNarrow', 11.5, 9.0);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'I', 15.0);
        $pdf->Cell(0, 7.5, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5.5);

        $name = $this->cleanField($res->fullName());
        $address = $this->cleanField((string) $res->address);
        $heShe = $res->pronounSubject();
        $purpose = $this->cleanField(strtoupper((string) $req->purpose));
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$name, 'BU'],
            [' is a bonafide resident of our barangay. He/ She is presently residing at '],
            [$address . '.', 'BU'],
        ], 7.4, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(4.2);

        $this->writeRichParagraph($pdf, [
            ["{$heShe} is a person of good moral character and law-abiding citizen. As per record, no derogatory nor criminal record has been filed in this Barangay as of this date."],
        ], 7.4, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(4.2);

        $this->writeRichParagraph($pdf, [
            ['I further certify that the above-mentioned person is known to me as one of the '],
            ['Indigent Families in our Barangay', 'BIU'],
            ['.'],
        ], 7.4, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(4.2);

        $this->writeRichParagraph($pdf, [
            ['This certification is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.4, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(4.2);

        $this->writeRichParagraph($pdf, [
            ['Issued this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.4, 12.7, 'ArialNarrow', 14.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.', 15.0, 9.5, 11.5);
    }

    private function renderCertificate(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $this->renderResidentCertification($pdf, $req, 'BARANGAY CERTIFICATE');
    }

    /**
     * Shared official Barangay 138 template used by both Barangay Clearance and Barangay Certificate.
     */
    private function renderResidentCertification(OfficialBarangayPdf $pdf, DocRequest $req, string $heading): void
    {
        $res = $req->resident;
        $this->startOfficialPage($pdf, 65.0, $req);
        $this->renderEngravedTitle($pdf, $heading, null, 23.5, 'EngraversMT', 'ArialNarrow', 11.5, 9.5);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'I', 14.5);
        $pdf->Cell(0, 7.5, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5.5);

        $name = $this->cleanField($res->fullName());
        $address = $this->cleanField((string) $res->address);
        $purpose = $this->cleanField((string) $req->purpose);
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$name, 'BU'],
            [' is a bonafide resident of our barangay. He/ She is presently residing at '],
            [$address . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['This is to further certify that the above-mentioned person is known to me as a person of '],
            ['good moral character', 'B'],
            ['. To my knowledge he/she has never been charged for any violation of Barangay Ordinance or any existing laws of the Republic of the Philippines.'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.6, 0.0, 'ArialNarrow', 14.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.', 14.5, 9.0, 13.0);
    }

    private function renderBusinessPermit(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $controlNo = $req->control_no ?: ('138-12-' . str_pad((string) $req->id, 4, '0', STR_PAD_LEFT));
        $ownerName = $this->cleanField(strtoupper((string) ($extra['owner_or_entity'] ?? $res->fullName())));
        $businessName = $this->cleanField(strtoupper((string) ($extra['business_name'] ?? $ownerName)));
        $businessAddress = $this->cleanField(strtoupper((string) ($extra['business_address'] ?? $res->address)));
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf, 62.0, $req);
        $this->renderEngravedTitle($pdf, "BARANGAY BUSINESS\nPERMIT", null, 22.0, 'EngraversMT', 'ArialNarrow', 11.5, 7.0);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', '', 12.5);
        $pdf->Cell(80, 6.5, 'To whom it may concern:', 0, 0, 'L');
        $pdf->SetFont('ArialNarrow', 'BU', 12.5);
        $pdf->Cell(0, 6.5, $this->enc("Control no: {$controlNo}"), 0, 1, 'R');
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$ownerName, 'B'],
            [' is currently operating his/her business with the trade name of '],
            [$businessName, 'B'],
            ['. Presently located at '],
            [$businessAddress . ', BARANGAY 138, ZONE 12, DISTRICT 1, CITY OF MANILA.', 'B'],
        ], 6.4, 12.7, 'ArialNarrow', 12.5);
        $pdf->Ln(4.0);

        $this->writeRichParagraph($pdf, [
            ['For further information, the barangay serves this necessary procedure that should be processed annually by the business establishment precisely under the jurisdiction of the Barangay, amended pertaining by the Local Government in accordance with '],
            ['RA 7160 Article IV Sec. 152 Code of 1991, City of Manila.', 'B'],
        ], 6.4, 12.7, 'ArialNarrow', 12.5);
        $pdf->Ln(4.0);

        $this->writeRichParagraph($pdf, [
            ['This clearance is only obtained from the Barangay within the territorial jurisdiction of this Barangay, and the holder is strictly prohibited from associating the business with any related violation acts and/or illegal activities, or causing obstruction beyond the business area, otherwise it shall be inevitably terminated.'],
        ], 6.4, 12.7, 'ArialNarrow', 12.5);
        $pdf->Ln(4.0);

        $cleanPurpose = $this->cleanField((string) $req->purpose);
        $purposeLine = filled($cleanPurpose) && strtolower($cleanPurpose) !== 'business permit'
            ? "for {$cleanPurpose} and whatever legal purposes it may serve."
            : 'for business permit and whatever legal purposes it may serve.';

        $this->writeRichParagraph($pdf, [
            ["This certification is being issued upon the request of the person and/or establishment mentioned above {$purposeLine}"],
        ], 6.4, 12.7, 'ArialNarrow', 12.5);
        $pdf->Ln(4.0);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at the Office of the Barangay Chairman, City of Manila.'],
        ], 6.4, 0.0, 'ArialNarrow', 12.5);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY 1 YEAR', 14.0, 8.5, 11.0);
    }

    private function renderBuildingPermit(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $name = $this->cleanField(strtoupper((string) $res->fullName()));
        $buildingDesc = $this->cleanField((string) ($extra['building_description'] ?? 'proposed building construction / renovation'));
        $buildingLoc = $this->cleanField((string) ($extra['building_location'] ?? $res->address));
        $purpose = $this->cleanField((string) $req->purpose);
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf, 63.0, $req);
        $this->renderEngravedTitle($pdf, "BARANGAY BUILDING PERMIT\nCERTIFICATION", null, 20.0, 'EngraversMT', 'ArialNarrow', 11.5, 8.5);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'I', 14.5);
        $pdf->Cell(0, 7.5, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5.5);

        $this->writeRichParagraph($pdf, [
            ['I, the undersigned Punong Barangay, interpose no objection and hereby grant BARANGAY BUILDING PERMIT CLEARANCE to '],
            [$name, 'BU'],
            [" for {$buildingDesc} located at "],
            [$buildingLoc . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.', 14.5, 9.0, 13.0);
    }

    private function renderBusinessClosure(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $ownerUpper = $this->cleanField(strtoupper((string) $res->fullName()));
        $businessUpper = $this->cleanField(strtoupper((string) ($extra['business_name'] ?? 'REGISTERED BUSINESS')));
        $businessAddress = $this->cleanField((string) ($extra['business_address'] ?? $res->address));
        $closureDateRaw = $extra['closure_date'] ?? null;
        $closureDateUpper = $closureDateRaw
            ? strtoupper(\Carbon\Carbon::parse($closureDateRaw)->format('F j, Y'))
            : strtoupper(now()->format('F j, Y'));
        $purpose = $this->cleanField((string) $req->purpose);
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf, 65.0, $req);
        $this->renderEngravedTitle($pdf, 'BARANGAY BUSINESS CLOSURE', null, 19.5, 'EngraversMT', 'ArialNarrow', 11.5, 9.0);

        $pdf->SetX(25.4);
        $pdf->SetFont('ArialNarrow', 'I', 14.5);
        $pdf->Cell(0, 7.5, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5.5);

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            ["{$ownerUpper}, OWNER OF {$businessUpper}", 'BU'],
            [' located at '],
            [$businessAddress, 'BU'],
            [' has closed the operation of said business on '],
            [$closureDateUpper . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.6, 12.7, 'ArialNarrow', 14.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.', 14.5, 9.0, 13.0);
    }

    private function renderJobSeeker(OfficialBarangayPdf $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $name = $this->cleanField($res->fullName());
        $address = $this->cleanField((string) $res->address);
        $prefix = match (strtolower((string) $res->sex)) {
            'male' => 'Mr.',
            'female' => 'Ms.',
            default => 'Mr./Ms.',
        };
        $age = $res->age();
        $years = $extra['years_of_residency'] ?? $res->years_of_residency ?? 1;
        $todayFull = now()->format('F j, Y');
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        // Page 1: Barangay Certification (RA 11261) — matches Tahoma styling from FIRST_TIME_JOBSEEKER.docx
        $this->startOfficialPage($pdf, 62.0, $req);
        $this->renderEngravedTitle(
            $pdf,
            'BARANGAY CERTIFICATION',
            '(First Time Job Seekers Assistance - RA 11261)',
            18.0,
            'Tahoma',
            'Tahoma',
            10.5,
            8.0
        );

        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'B', 11.0);
        $pdf->Cell(0, 6.5, 'TO WHOM IT MAY CONCERN:', 0, 1);
        $pdf->Ln(5.0);

        $this->writeRichParagraph($pdf, [
            ["This is to certify that {$prefix} "],
            [$name, 'BU'],
            [', '],
            ["{$age}", 'BU'],
            [' years of age, and a '],
            ['BONAFIDE RESIDENT', 'B'],
            [' of this barangay, with residence at '],
            [$address, 'BU'],
            [' for '],
            ["{$years} year(s)", 'BI'],
            [', is a qualified availee of '],
            ['RA 11261', 'B'],
            [' or the '],
            ['First Time Job Seekers Act of 2019', 'BI'],
            ['.'],
        ], 6.8, 0.0, 'Tahoma', 11.0);
        $pdf->Ln(4.5);

        $this->writeRichParagraph($pdf, [
            ['I further certify that the holder/bearer was informed of his/her rights, including the duties and responsibilities accorded by RA 11261 through the '],
            ['Oath of Undertaking', 'B'],
            [' he/she has signed and executed in the presence of our Barangay Official/s.'],
        ], 6.8, 0.0, 'Tahoma', 11.0);
        $pdf->Ln(4.5);

        $this->writeRichParagraph($pdf, [
            ['Signed this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' in the City/Municipality of Manila.'],
        ], 6.8, 0.0, 'Tahoma', 11.0);
        $pdf->Ln(4.5);

        $this->writeRichParagraph($pdf, [
            ['This certification is valid only until '],
            ['1 (one) year', 'I'],
            [' from the date of issuance.'],
        ], 6.8, 0.0, 'Tahoma', 11.0);

        $pdf->Ln(15.0);
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'BU', 12.0);
        $pdf->Cell(0, 6.0, 'VICTOR R. GEPTE JR.', 0, 1);
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'B', 9.5);
        $pdf->Cell(0, 5.0, 'Punong Barangay', 0, 1);
        $pdf->SetX(25.4);
        $pdf->Cell(0, 5.0, "Date: {$todayFull}", 0, 1);

        $pdf->Ln(11.0);
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'B', 10.0);
        $pdf->Cell(0, 6.0, 'Witnessed by:', 0, 1);
        $pdf->Ln(7.5);
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'BU', 10.5);
        $pdf->Cell(0, 5.5, 'ANN JEALOU V. CRUZ', 0, 1);
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'B', 9.5);
        $pdf->Cell(0, 5.0, 'Barangay Secretary', 0, 1);
        $pdf->SetX(25.4);
        $pdf->Cell(0, 5.0, "Date: {$todayFull}", 0, 1);

        // Page 2: Oath of Undertaking (RA 11261)
        $this->startOfficialPage($pdf, 61.0, $req);
        $this->renderEngravedTitle(
            $pdf,
            'OATH OF UNDERTAKING',
            '(Republic Act 11261 - First Time JobSeekers Assistance Act)',
            16.0,
            'Tahoma',
            'Tahoma',
            9.5,
            5.5
        );

        $this->writeRichParagraph($pdf, [
            ['I, '],
            [$name, 'BU'],
            [', '],
            ["{$age}", 'BU'],
            [' years of age residing at '],
            [$address, 'BU'],
            [', and a bonafide resident of '],
            ['Barangay 138, Zone 12, District 1', 'B'],
            [", for {$years} year(s), availing the benefits of "],
            ['Republic Act 11261', 'B'],
            [', otherwise known as the '],
            ['First Time JobSeekers Act of 2019', 'B'],
            [', do hereby declare, agree, and undertake to abide and be bound by the following:'],
        ], 5.1, 10.0, 'Tahoma', 9.8);
        $pdf->Ln(2.8);

        $items = [
            '1. That this is the first time that I will actively look for a job, and therefore requesting that a Barangay Certification be issued in my favor to avail the benefits of the law;',
            '2. That I am aware that the benefit and privilege/s under the said law shall be valid only for one (1) year from the date that the Barangay Certification is issued;',
            '3. That I can avail the benefits of the law only once;',
            '4. That I understand that my personal information shall be included in the Roster/List of the First Time JobSeekers and will not be used for any unlawful purpose;',
            '5. That I will inform and/or report to the Barangay personally, through text or other means, or through my family/relatives once I get employed;',
            '6. That I am not a beneficiary of the JobStart Program under R.A. No. 10869 and other laws that give similar exemptions for the documents and other transactions exempted under R.A. No. 11261;',
            '7. That if issued the requested Certification, I will not use the same in any fraud, neither falsify nor help and/or assist in the fabrication of the said certification;',
            '8. That this undertaking is made solely for the purpose of obtaining a Barangay Certification consistent with the objective of R.A. No. 11261, and not for any other purpose; and',
            '9. That I consent to the use of my personal information pursuant to the Data Privacy Act and other applicable laws, rules, and regulations.',
        ];

        foreach ($items as $line) {
            $this->writeRichParagraph($pdf, [[$line]], 4.9, 4.0, 'Tahoma', 9.6);
            $pdf->Ln(1.4);
        }

        $pdf->Ln(2.5);
        $this->writeRichParagraph($pdf, [
            ['Signed this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [', in the City/Municipality of Manila, Philippines.'],
        ], 5.2, 10.0, 'Tahoma', 9.8);
        $pdf->Ln(6.0);

        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', '', 9.8);
        $pdf->Cell(85, 5.0, 'Signed by:', 0, 0);
        $pdf->Cell(0, 5.0, 'Witnessed by:', 0, 1);
        $pdf->Ln(10.0);

        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'BU', 10.0);
        $pdf->Cell(85, 5.0, $this->enc($name), 0, 0, 'L');
        $pdf->Cell(0, 5.0, 'ANN JEALOU VILLANUEVA CRUZ', 0, 1, 'L');
        $pdf->SetX(25.4);
        $pdf->SetFont('Tahoma', 'B', 9.2);
        $pdf->Cell(85, 4.5, 'First Time Jobseeker (Applicant)', 0, 0, 'L');
        $pdf->Cell(0, 4.5, 'BARANGAY SECRETARY', 0, 1, 'L');
    }

    private function enc(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
