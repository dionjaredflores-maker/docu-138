<?php

namespace App\Services;

use App\Models\DocRequest;

class DocumentGenerator
{
    public function __construct(private FileStorageService $storage)
    {
    }

    /**
     * Generates a print-ready PDF matching Barangay 138's official templates and stores it privately.
     *
     * @return array{disk: string, path: string}
     */
    public function make(DocRequest $req): array
    {
        $req->loadMissing(['resident', 'type']);
        $pdf = new \FPDF('P', 'mm', 'Letter');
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
            $pdf->Image($bgPath, 0, 0, 215.9, 279.4);
        }
        if (is_file($headerPath)) {
            $pdf->Image($headerPath, 12, 10, 191.9, 44);
        } else {
            $pdf->SetY(14);
            $pdf->SetFont('Times', 'B', 14);
            $pdf->Cell(0, 7, 'REPUBLIC OF THE PHILIPPINES - CITY OF MANILA', 0, 1, 'C');
            $pdf->Cell(0, 7, 'BARANGAY 138 ZONE 12 DISTRICT 1', 0, 1, 'C');
        }

        $pdf->SetMargins(26, 15, 24);
        $pdf->SetY(62);
    }

    private function renderTitle(\FPDF $pdf, string $title, ?string $subtitle = null): void
    {
        $pdf->SetTextColor(11, 15, 26);
        $pdf->SetFont('Times', 'BU', 18);
        $pdf->Cell(0, 9, $this->enc($title), 0, 1, 'C');
        if ($subtitle) {
            $pdf->SetFont('Times', 'B', 11);
            $pdf->Cell(0, 6, $this->enc($subtitle), 0, 1, 'C');
        }
        $pdf->Ln(8);
    }

    private function renderChairmanSignature(\FPDF $pdf, string $validityText = 'THIS CLEARANCE IS VALID FOR ONLY THREE (3) MONTHS.'): void
    {
        $pdf->Ln(14);
        $pdf->SetFont('Times', '', 11.5);
        $pdf->Cell(0, 6, 'Approved by:', 0, 1);
        $pdf->Ln(10);
        $pdf->SetFont('Times', 'BU', 12);
        $pdf->Cell(0, 6, 'VICTOR R. GEPTE JR.', 0, 1);
        $pdf->SetFont('Times', 'I', 11);
        $pdf->Cell(0, 5.5, 'Barangay Chairman', 0, 1);
        $pdf->Ln(10);
        $pdf->SetFont('Times', 'BI', 8.5);
        $pdf->Cell(0, 4.5, $this->enc($validityText), 0, 1);
        $pdf->Cell(0, 4.5, 'NOT VALID WITHOUT DRY SEAL', 0, 1);
    }

    private function renderDocumentFooter(\FPDF $pdf, DocRequest $req): void
    {
        $pdf->SetY(264);
        $pdf->SetFont('Times', 'I', 8.5);
        $pdf->SetTextColor(55, 64, 84);
        $ctrl = $req->control_no ? "  |  Control No.: {$req->control_no}" : '';
        $pdf->Cell(0, 5, $this->enc("Ref. No.: {$req->reference_no}{$ctrl}  |  Free of Charge  |  Issued via DOCU - 138 (Barangay 138, Balut, Tondo, Manila)"), 0, 1, 'C');
    }

    private function renderClearance(\FPDF $pdf, DocRequest $req): void
    {
        $this->renderResidentCertification($pdf, $req, 'BARANGAY CLEARANCE');
    }

    private function renderIndigency(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY INDIGENCY');

        $pdf->SetFont('Times', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 12);
        $name = $res->fullName();
        $address = $res->address;
        $heShe = $res->pronounSubject();
        $hisHer = $res->pronounPossessive();

        $pdf->MultiCell(0, 7, $this->enc("        This is to certify that {$name} is a bona fide resident of our barangay. {$heShe} is presently residing at {$address}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        {$heShe} is a person of good moral character and law-abiding citizen. As per record, no derogatory nor criminal record has been filed in this Barangay as of this date."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        I further certify that the above-mentioned person is known to me as one of the Indigent Families in our Barangay."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        This certification is being issued upon the request of the above-named person in connection with {$hisHer} application for {$req->purpose}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc('        Issued this ' . now()->format('jS') . ' day of ' . now()->format('F, Y') . ' at City of Manila, Philippines.'));

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS VALID FOR ONLY THREE (3) MONTHS.');
        $this->renderDocumentFooter($pdf, $req);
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
        $this->renderTitle($pdf, $heading);

        $pdf->SetFont('Times', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 12);
        $name = $res->fullName();
        $address = $res->address;
        $heShe = $res->pronounSubject();
        $hisHer = $res->pronounPossessive();

        $pdf->MultiCell(0, 7, $this->enc("        This is to certify that {$name} is a bona fide resident of our barangay. {$heShe} is presently residing at {$address}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        This is to further certify that the above-mentioned person is known to me as a person of good moral character. To my knowledge {$heShe} has never been charged for any violation of Barangay Ordinance or any existing laws of the Republic of the Philippines."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        This clearance is being issued upon the request of the above-named person in connection with {$hisHer} application for {$req->purpose}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc('        Given this ' . now()->format('jS') . ' day of ' . now()->format('F, Y') . ' at City of Manila, Philippines.'));

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS VALID FOR ONLY THREE (3) MONTHS.');
        $this->renderDocumentFooter($pdf, $req);
    }

    private function renderBusinessPermit(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $controlNo = $req->control_no ?: ('138-12-' . str_pad((string) $req->id, 4, '0', STR_PAD_LEFT));
        $ownerName = strtoupper($extra['owner_or_entity'] ?? $res->fullName());
        $businessName = strtoupper($extra['business_name'] ?? $ownerName);
        $businessAddress = strtoupper($extra['business_address'] ?? $res->address);

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY BUSINESS PERMIT');

        $pdf->SetFont('Times', '', 11.5);
        $y = $pdf->GetY();
        $pdf->Cell(85, 6, 'To whom it may concern:', 0, 0, 'L');
        $pdf->SetFont('Times', 'BU', 11.5);
        $pdf->Cell(0, 6, $this->enc("Control no: {$controlNo}"), 0, 1, 'R');
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 11.5);
        $pdf->MultiCell(0, 6.5, $this->enc("        This is to certify that {$ownerName} is currently operating a business with the trade name of {$businessName}. Presently located at {$businessAddress}, Barangay 138, Zone 12, District 1, City of Manila."));
        $pdf->Ln(3);
        $pdf->MultiCell(0, 6.5, $this->enc('        For further information, the barangay serves this necessary procedure that should be processed annually by business establishments precisely under the jurisdiction of the Barangay, amended pertaining by the Local Government in accordance with RA 7160 Article IV Sec. 152 Code of 1991, City of Manila.'));
        $pdf->Ln(3);
        $pdf->MultiCell(0, 6.5, $this->enc('        This clearance is only obtained from the Barangay within the territorial jurisdiction of this Barangay, and the holder is strictly prohibited from associating the business with any related violation acts and/or illegal activities, or causing obstruction beyond the business area, otherwise it shall be terminated.'));
        $pdf->Ln(3);
        $pdf->MultiCell(0, 6.5, $this->enc("        This certification is being issued upon the request of the person and/or establishment mentioned above for {$req->purpose} and whatever legal purposes it may serve."));
        $pdf->Ln(3);
        $pdf->MultiCell(0, 6.5, $this->enc('        Given this ' . now()->format('jS') . ' day of ' . now()->format('F, Y') . ' at the Office of the Barangay Chairman, City of Manila.'));

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS VALID FOR ONLY 1 YEAR');
        $this->renderDocumentFooter($pdf, $req);
    }

    private function renderBuildingPermit(\FPDF $pdf, DocRequest $req): void
    {
        $res = $req->resident;
        $extra = $req->extra_data ?? [];
        $name = strtoupper($res->fullName());
        $buildingDesc = $extra['building_description'] ?? 'proposed building construction / renovation';
        $buildingLoc = $extra['building_location'] ?? $res->address;

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY BUILDING PERMIT CERTIFICATION');

        $pdf->SetFont('Times', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 12);
        $pdf->MultiCell(0, 7, $this->enc("        I, the undersigned Punong Barangay, interpose no objection and hereby grant BARANGAY BUILDING PERMIT CLEARANCE to {$name} for {$buildingDesc} located at {$buildingLoc}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        This clearance is being issued upon the request of the above-named person in connection with {$res->pronounPossessive()} application for {$req->purpose}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc('        Given this ' . now()->format('jS') . ' day of ' . now()->format('F, Y') . ' at City of Manila, Philippines.'));

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS VALID FOR ONLY THREE (3) MONTHS.');
        $this->renderDocumentFooter($pdf, $req);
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

        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'BARANGAY BUSINESS CLOSURE');

        $pdf->SetFont('Times', 'I', 12);
        $pdf->Cell(0, 7, 'To Whom It May Concern:', 0, 1);
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 12);
        $pdf->MultiCell(0, 7, $this->enc("        This is to certify that {$ownerUpper}, OWNER OF {$businessUpper} located at {$businessAddress}, has closed the operation of said business on {$closureDateUpper}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("        This clearance is being issued upon the request of the above-named person in connection with {$res->pronounPossessive()} application for {$req->purpose}."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc('        Given this ' . now()->format('jS') . ' day of ' . now()->format('F, Y') . ' at City of Manila, Philippines.'));

        $this->renderChairmanSignature($pdf, 'THIS CLEARANCE IS VALID FOR ONLY THREE (3) MONTHS.');
        $this->renderDocumentFooter($pdf, $req);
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
        $this->renderTitle($pdf, 'BARANGAY CERTIFICATION', '(First Time Job Seekers Assistance - RA 11261)');

        $pdf->SetFont('Times', 'B', 11.5);
        $pdf->Cell(0, 6, 'TO WHOM IT MAY CONCERN:', 0, 1);
        $pdf->Ln(4);

        $pdf->SetFont('Times', '', 11.5);
        $pdf->MultiCell(0, 7, $this->enc("This is to certify that {$prefix} {$name}, {$age} years of age, and a BONAFIDE RESIDENT of this barangay, with residence at {$res->address} for {$years} year(s), is a qualified availee of RA 11261 or the First Time Job Seekers Act of 2019."));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc('I further certify that the holder/bearer was informed of his/her rights, including the duties and responsibilities accorded by RA 11261 through the Oath of Undertaking he/she has signed and executed in the presence of our Barangay Official/s.'));
        $pdf->Ln(4);
        $pdf->MultiCell(0, 7, $this->enc("Signed this {$dayOrd} day of {$monthYear} in the City/Municipality of Manila."));
        $pdf->Ln(3);
        $pdf->SetFont('Times', 'I', 11);
        $pdf->Cell(0, 6, 'This certification is valid only until 1 (one) year from the date of issuance.', 0, 1);

        $pdf->Ln(16);
        $pdf->SetFont('Times', 'BU', 11.5);
        $pdf->Cell(0, 6, 'VICTOR R. GEPTE JR.', 0, 1);
        $pdf->SetFont('Times', '', 10.5);
        $pdf->Cell(0, 5, 'Punong Barangay', 0, 1);
        $pdf->Cell(0, 5, "Date: {$todayFull}", 0, 1);

        $pdf->Ln(10);
        $pdf->SetFont('Times', 'B', 10.5);
        $pdf->Cell(0, 6, 'Witnessed by:', 0, 1);
        $pdf->Ln(6);
        $pdf->SetFont('Times', 'BU', 11.5);
        $pdf->Cell(0, 6, 'ANN JEALOU V. CRUZ', 0, 1);
        $pdf->SetFont('Times', '', 10.5);
        $pdf->Cell(0, 5, 'Barangay Secretary', 0, 1);
        $pdf->Cell(0, 5, "Date: {$todayFull}", 0, 1);

        $this->renderDocumentFooter($pdf, $req);

        // Page 2: Oath of Undertaking (RA 11261)
        $this->startOfficialPage($pdf);
        $this->renderTitle($pdf, 'OATH OF UNDERTAKING', '(Republic Act 11261 - First Time JobSeekers Assistance Act)');

        $pdf->SetFont('Times', '', 10.5);
        $pdf->MultiCell(0, 5.5, $this->enc("        I, {$name}, {$age} years of age residing at {$res->address}, and a bonafide resident of Barangay 138, Zone 12, District 1, for {$years} year(s), availing the benefits of Republic Act 11261, otherwise known as the First Time JobSeekers Act of 2019, do hereby declare, agree, and undertake to abide and be bound by the following:"));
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

        foreach ($items as $line) {
            $pdf->SetX(30);
            $pdf->MultiCell(0, 5.2, $this->enc($line));
            $pdf->Ln(1);
        }

        $pdf->Ln(3);
        $pdf->MultiCell(0, 5.5, $this->enc("        Signed this {$dayOrd} day of {$monthYear}, in the City/Municipality of Manila, Philippines."));
        $pdf->Ln(5);

        $pdf->SetFont('Times', '', 10.5);
        $pdf->Cell(85, 5, 'Signed by:', 0, 0);
        $pdf->Cell(0, 5, 'Witnessed by:', 0, 1);
        $pdf->Ln(9);

        $pdf->SetFont('Times', 'BU', 10.5);
        $pdf->Cell(85, 5, $this->enc($name), 0, 0, 'L');
        $pdf->Cell(0, 5, 'ANN JEALOU VILLANUEVA CRUZ', 0, 1, 'L');
        $pdf->SetFont('Times', '', 9.5);
        $pdf->Cell(85, 4.5, 'First Time Jobseeker (Applicant)', 0, 0, 'L');
        $pdf->Cell(0, 4.5, 'BARANGAY SECRETARY', 0, 1, 'L');

        $this->renderDocumentFooter($pdf, $req);
    }

    private function enc(string $text): string
    {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
