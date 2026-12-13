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
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);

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

    private function startOfficialPage(\FPDF $pdf): void
    {
        $pdf->AddPage();
        $bgPath = resource_path('templates/b138-bg.jpg');
        $headerPath = resource_path('templates/b138-header.jpg');

        if (is_file($bgPath)) {
            $pdf->Image($bgPath, 0, 0, 210.0, 297.0);
        }
        if (is_file($headerPath)) {
            // Cropped letterhead is 1638x367 (ratio 4.4632) -> 189.0 x 42.35 mm preserves 1:1 proportions
            $pdf->Image($headerPath, 10.5, 11.5, 189.0, 42.35);
        } else {
            $pdf->SetY(16);
            $pdf->SetFont('Times', 'B', 14);
            $pdf->Cell(0, 7, 'REPUBLIC OF THE PHILIPPINES - CITY OF MANILA', 0, 1, 'C');
            $pdf->Cell(0, 7, 'BARANGAY 138 ZONE 12 DISTRICT 1', 0, 1, 'C');
        }

        $pdf->SetMargins(25.4, 15.0, 25.4);
        $pdf->SetX(25.4);
        $pdf->SetY(63.0);
        $pdf->SetTextColor(11, 15, 26);
    }

    private function renderTitle(\FPDF $pdf, string $title, ?string $subtitle = null, float $titleSize = 20.0): void
    {
        $pdf->SetTextColor(11, 15, 26);
        $pdf->SetFont('Times', 'BU', $titleSize);
        $pdf->MultiCell(0, 10.0, $this->enc($title), 0, 'C');
        if ($subtitle) {
            $pdf->SetFont('Times', 'B', 11.5);
            $pdf->Cell(0, 6.5, $this->enc($subtitle), 0, 1, 'C');
        }
        $pdf->Ln(8);
    }

    /**
     * Renders word-wrapped inline mixed-style runs (e.g. normal + bold-underlined dynamic fields).
     *
     * @param  array<int, array{0: string, 1?: string}>  $runs
     */
    private function writeRichParagraph(
        \FPDF $pdf,
        array $runs,
        float $lineH = 7.0,
        float $firstLineIndent = 12.7,
        string $family = 'Helvetica',
        float $size = 11.5
    ): void {
        $leftMargin = 25.4;
        $rightEdge = 210.0 - 25.4;
        $startX = $leftMargin + $firstLineIndent;
        $y = $pdf->GetY();
        $x = $startX;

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
                if ($isSpace && $x <= $leftMargin + 0.05) {
                    continue;
                }
                $w = $pdf->GetStringWidth($tok);
                if (! $isSpace && ($x + $w > $rightEdge) && ($x > $leftMargin + 0.05)) {
                    $y += $lineH;
                    $x = $leftMargin;
                }
                $pdf->SetXY($x, $y);
                $pdf->Write($lineH, $tok);
                $x += $w;
            }
        }

        $pdf->SetXY($leftMargin, $y + $lineH);
    }

    private function renderChairmanSignature(\FPDF $pdf, string $validityText = 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.'): void
    {
        $pdf->Ln(14);
        $pdf->SetX(25.4);
        $pdf->SetFont('Helvetica', '', 11.5);
        $pdf->Cell(0, 6.5, 'Approved by:', 0, 1);
        $pdf->Ln(9);
        $pdf->SetX(25.4);
        $pdf->SetFont('Helvetica', 'BU', 12);
        $pdf->Cell(0, 6, 'VICTOR R. GEPTE JR.', 0, 1);
        $pdf->SetX(25.4);
        $pdf->SetFont('Helvetica', 'I', 11.5);
        $pdf->Cell(0, 5.5, 'Barangay Chairman', 0, 1);
        $pdf->Ln(8);
        $pdf->SetX(25.4);
        $pdf->SetFont('Helvetica', 'BI', 8.0);
        $pdf->Cell(0, 4.2, $this->enc($validityText), 0, 1);
        $pdf->SetX(25.4);
        $pdf->Cell(0, 4.2, 'NOT VALID WITHOUT DRY SEAL', 0, 1);
    }

    private function renderClearance(\FPDF $pdf, DocRequest $req): void
    {
        $this->renderResidentCertification($pdf, $req, 'BARANGAY CLEARANCE');
    }

    private function renderIndigency(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY INDIGENCY', null, 20.0);

        $pdf->SetFont('Helvetica', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(6);

        $name = $res->fullName();
        $address = $res->address;
        $heShe = $res->pronounSubject();
        $purpose = strtoupper($req->purpose);
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$name, 'BU'],
            [' is a bonafide resident of our barangay. He/ She is presently residing at '],
            [$address . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ["{$heShe} is a person of good moral character and law-abiding citizen. As per record, no derogatory nor criminal record has been filed in this Barangay as of this date."],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['I further certify that the above-mentioned person is known to me as one of the '],
            ['Indigent Families in our Barangay.', 'BIU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['This certification is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['Issued this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.');
    }

    private function renderCertificate(\FPDF $pdf, DocRequest $req): void
    {
        $this->renderResidentCertification($pdf, $req, 'BARANGAY CERTIFICATE');
    }

    /**
     * Shared official Barangay 138 template used by both Barangay Clearance and Barangay Certificate.
     */
    private function renderResidentCertification(\FPDF $pdf, DocRequest $req, string $heading): void
    {
        $res = $req->resident;
        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, $heading, null, 20.0);

        $pdf->SetFont('Helvetica', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(6);

        $name = $res->fullName();
        $address = $res->address;
        $purpose = $req->purpose;
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$name, 'BU'],
            [' is a bonafide resident of our barangay. He/ She is presently residing at '],
            [$address . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['This is to further certify that the above-mentioned person is known to me as a person of '],
            ['good moral character', 'B'],
            ['. To my knowledge he/she has never been charged for any violation of Barangay Ordinance or any existing laws of the Republic of the Philippines.'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.');
    }

    private function renderBusinessPermit(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $controlNo = $req->control_no ?: ('138-12-' . str_pad((string) $req->id, 4, '0', STR_PAD_LEFT));
        $ownerName = strtoupper($extra['owner_or_entity'] ?? $res->fullName());
        $businessName = strtoupper($extra['business_name'] ?? $ownerName);
        $businessAddress = strtoupper($extra['business_address'] ?? $res->address);
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, "BARANGAY BUSINESS\nPERMIT", null, 20.0);

        $pdf->SetFont('Helvetica', '', 11.5);
        $pdf->Cell(80, 6.5, 'To whom it may concern:', 0, 0, 'L');
        $pdf->SetFont('Helvetica', 'BU', 11.5);
        $pdf->Cell(0, 6.5, $this->enc("Control no: {$controlNo}"), 0, 1, 'R');
        $pdf->Ln(5);

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            [$ownerName, 'B'],
            [' is currently operating his/her business with the trade name of '],
            [$businessName, 'B'],
            ['. Presently located at '],
            [$businessAddress . ', BARANGAY 138, ZONE 12, DISTRICT 1, CITY OF MANILA.', 'B'],
        ], 6.4, 12.7, 'Helvetica', 11.0);
        $pdf->Ln(3.5);

        $this->writeRichParagraph($pdf, [
            ['For further information, the barangay serves this necessary procedure that should be processed annually by the business establishment precisely under the jurisdiction of the Barangay, amended pertaining by the Local Government in accordance with '],
            ['RA 7160 Article IV Sec. 152 Code of 1991, City of Manila.', 'B'],
        ], 6.4, 12.7, 'Helvetica', 11.0);
        $pdf->Ln(3.5);

        $this->writeRichParagraph($pdf, [
            ['This clearance is only obtained from the Barangay within the territorial jurisdiction of this Barangay, and the holder is strictly prohibited from associating the business with any related violation acts and/or illegal activities, or causing obstruction beyond the business area, otherwise it shall be inevitably terminated.'],
        ], 6.4, 12.7, 'Helvetica', 11.0);
        $pdf->Ln(3.5);

        $purposeLine = filled($req->purpose) && strtolower(trim($req->purpose)) !== 'business permit'
            ? "for {$req->purpose} and whatever legal purposes it may serve."
            : 'for business permit and whatever legal purposes it may serve.';

        $this->writeRichParagraph($pdf, [
            ["This certification is being issued upon the request of the person and/or establishment mentioned above {$purposeLine}"],
        ], 6.4, 12.7, 'Helvetica', 11.0);
        $pdf->Ln(3.5);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at the Office of the Barangay Chairman, City of Manila.'],
        ], 6.4, 12.7, 'Helvetica', 11.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY 1 YEAR');
    }

    private function renderBuildingPermit(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $name = strtoupper($res->fullName());
        $buildingDesc = $extra['building_description'] ?? 'proposed building construction / renovation';
        $buildingLoc = $extra['building_location'] ?? $res->address;
        $purpose = $req->purpose;
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, "BARANGAY BUILDING\nPERMIT CERTIFICATION", null, 19.0);

        $pdf->SetFont('Helvetica', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(6);

        $this->writeRichParagraph($pdf, [
            ['I, the undersigned Punong Barangay, interpose no objection and hereby grant BARANGAY BUILDING PERMIT CLEARANCE to '],
            [$name, 'BU'],
            [" for {$buildingDesc} located at "],
            [$buildingLoc . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.');
    }

    private function renderBusinessClosure(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $ownerUpper = strtoupper($res->fullName());
        $businessUpper = strtoupper($extra['business_name'] ?? 'REGISTERED BUSINESS');
        $businessAddress = $extra['business_address'] ?? $res->address;
        $closureDateRaw = $extra['closure_date'] ?? null;
        $closureDateUpper = $closureDateRaw
            ? strtoupper(\Carbon\Carbon::parse($closureDateRaw)->format('F j, Y'))
            : strtoupper(now()->format('F j, Y'));
        $purpose = $req->purpose;
        $dayOrd = now()->format('jS');
        $monthYear = now()->format('F, Y');

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY BUSINESS CLOSURE', null, 18.5);

        $pdf->SetFont('Helvetica', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(6);

        $this->writeRichParagraph($pdf, [
            ['This is to certify that '],
            ["{$ownerUpper}, OWNER OF {$businessUpper}", 'BU'],
            [' located at '],
            [$businessAddress, 'BU'],
            [' has closed the operation of said business on '],
            [$closureDateUpper . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['This clearance is being issued upon the request of the above-named person in connection with his/her application for '],
            [$purpose . '.', 'BU'],
        ], 7.0);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['Given this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' at City of Manila, Philippines.'],
        ], 7.0);

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS GOOD FOR ONLY THREE (3) MONTHS.');
    }

    private function renderJobSeeker(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $name = $res->fullName();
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

        // Page 1: Barangay Certification (RA 11261)
        $this->startOfficialPage($pdf);
        $pdf->SetY(58.0);
        $this->renderTitle($pdf, 'BARANGAY CERTIFICATION', '(First Time Job Seekers Assistance - RA 11261)', 16.5);

        $pdf->SetFont('Times', 'B', 11.5);
        $pdf->Cell(0, 6, 'TO WHOM IT MAY CONCERN:', 0, 1);
        $pdf->Ln(5);

        $this->writeRichParagraph($pdf, [
            ["This is to certify that {$prefix} "],
            [$name, 'BU'],
            [', '],
            ["{$age} ", 'BU'],
            ['years of age, and a '],
            ['BONAFIDE RESIDENT', 'B'],
            [' of this barangay, with residence at '],
            [$res->address, 'BU'],
            [' for '],
            ["{$years} year(s)", 'BI'],
            [', is a qualified availee of '],
            ['RA 11261', 'B'],
            [' or the '],
            ['First Time Job Seekers Act of 2019', 'BI'],
            ['.'],
        ], 7.0, 0.0, 'Times', 11.5);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['I further certify that the holder/bearer was informed of his/her rights, including the duties and responsibilities accorded by RA 11261 through the '],
            ['Oath of Undertaking', 'B'],
            [' he/she has signed and executed in the presence of our Barangay Official/s.'],
        ], 7.0, 0.0, 'Times', 11.5);
        $pdf->Ln(4);

        $this->writeRichParagraph($pdf, [
            ['Signed this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [' in the City/Municipality of Manila.'],
        ], 7.0, 0.0, 'Times', 11.5);
        $pdf->Ln(4);

        $pdf->SetFont('Times', '', 11.0);
        $pdf->Cell(0, 6, 'This certification is valid only until 1 (one) year from the date of issuance.', 0, 1);

        $pdf->Ln(16);
        $pdf->SetFont('Times', 'BU', 11.5);
        $pdf->Cell(0, 6, 'VICTOR R. GEPTE JR.', 0, 1);
        $pdf->SetFont('Times', 'B', 10.5);
        $pdf->Cell(0, 5, 'Punong Barangay', 0, 1);
        $pdf->Cell(0, 5, "Date: {$todayFull}", 0, 1);

        $pdf->Ln(10);
        $pdf->SetFont('Times', 'B', 10.5);
        $pdf->Cell(0, 6, 'Witnessed by:', 0, 1);
        $pdf->Ln(7);
        $pdf->SetFont('Times', 'BU', 11.5);
        $pdf->Cell(0, 6, 'ANN JEALOU V. CRUZ', 0, 1);
        $pdf->SetFont('Times', 'B', 10.5);
        $pdf->Cell(0, 5, 'Barangay Secretary', 0, 1);
        $pdf->Cell(0, 5, "Date: {$todayFull}", 0, 1);

        // Page 2: Oath of Undertaking (RA 11261)
        $this->startOfficialPage($pdf);
        $pdf->SetY(56.0);
        $this->renderTitle($pdf, 'OATH OF UNDERTAKING', '(Republic Act 11261 - First Time JobSeekers Assistance Act)', 15.5);

        $this->writeRichParagraph($pdf, [
            ['I, '],
            [$name, 'BU'],
            [', '],
            ["{$age} ", 'BU'],
            ['years of age residing at '],
            [$res->address, 'BU'],
            [', and a bonafide resident of '],
            ['Barangay 138, Zone 12, District 1', 'B'],
            [", for {$years} year(s), availing the benefits of "],
            ['Republic Act 11261', 'B'],
            [', otherwise known as the '],
            ['First Time JobSeekers Act of 2019', 'B'],
            [', do hereby declare, agree, and undertake to abide and be bound by the following:'],
        ], 5.6, 10.0, 'Times', 10.5);
        $pdf->Ln(3);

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

        $pdf->SetFont('Times', '', 10.2);
        foreach ($items as $line) {
            $pdf->SetX(30);
            $pdf->MultiCell(0, 5.2, $this->enc($line));
            $pdf->Ln(1.2);
        }

        $pdf->Ln(3);
        $this->writeRichParagraph($pdf, [
            ['Signed this '],
            [$dayOrd, 'BU'],
            [' day of '],
            [$monthYear, 'BU'],
            [', in the City/Municipality of Manila, Philippines.'],
        ], 5.6, 10.0, 'Times', 10.5);
        $pdf->Ln(6);

        $pdf->SetX(25.4);
        $pdf->SetFont('Times', '', 10.5);
        $pdf->Cell(85, 5, 'Signed by:', 0, 0);
        $pdf->Cell(0, 5, 'Witnessed by:', 0, 1);
        $pdf->Ln(10);

        $pdf->SetX(25.4);
        $pdf->SetFont('Times', 'BU', 10.5);
        $pdf->Cell(85, 5, $this->enc($name), 0, 0, 'L');
        $pdf->Cell(0, 5, 'ANN JEALOU VILLANUEVA CRUZ', 0, 1, 'L');
        $pdf->SetX(25.4);
        $pdf->SetFont('Times', 'B', 9.8);
        $pdf->Cell(85, 4.5, 'First Time Jobseeker (Applicant)', 0, 0, 'L');
        $pdf->Cell(0, 4.5, 'BARANGAY SECRETARY', 0, 1, 'L');
    }

    private function enc(string $text): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
