<?php

namespace Database\Seeders;

use App\Models\ClientSatisfaction;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\SecurityFlag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $types = DocumentType::where('active', true)->orderBy('id')->get()->values();
        if ($types->isEmpty()) {
            return;
        }

        $staff = User::where('role', 'staff')->first() ?? User::first();
        $super = User::where('role', 'super_admin')->first() ?? $staff;

        // 50 requests evenly divided across all 8 statuses:
        // Submitted (7), Under Verification (7), Returned for Correction (6),
        // Approved (6), Ready for Release (6), Released (6), Rejected (6), Expired (6) = 50 total
        $statusDistribution = array_merge(
            array_fill(0, 7, 'Submitted'),
            array_fill(0, 7, 'Under Verification'),
            array_fill(0, 6, 'Returned for Correction'),
            array_fill(0, 6, 'Approved'),
            array_fill(0, 6, 'Ready for Release'),
            array_fill(0, 6, 'Released'),
            array_fill(0, 6, 'Rejected'),
            array_fill(0, 6, 'Expired'),
        );

        $firstNames = [
            'Juan', 'Maria', 'Jose', 'Ana', 'Mark', 'Carlo', 'Jessa', 'Ramon', 'Liza', 'Paolo',
            'Grace', 'Angelo', 'Clarissa', 'Dennis', 'Erica', 'Francis', 'Giselle', 'Hector', 'Irene', 'Jerome',
            'Karen', 'Lester', 'Maricel', 'Noel', 'Olivia', 'Patrick', 'Queenie', 'Rafael', 'Shiela', 'Tristan',
            'Ursula', 'Victor', 'Wendy', 'Xavier', 'Yolanda', 'Zandro', 'Arlene', 'Bryan', 'Camille', 'Dante',
            'Elena', 'Ferdinand', 'Glenda', 'Harold', 'Ivy', 'Jomar', 'Kristine', 'Leo', 'Melanie', 'Nicanor',
        ];

        $middleNames = [
            'Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Aquino',
            'Ramos', 'Castillo', 'Rivera', 'Salazar', 'Navarro', 'Mercado', 'Pascual', 'Villanueva', 'Del Rosario', 'Diaz',
        ];

        $lastNames = [
            'Dela Cruz', 'Villanueva', 'Mendoza', 'Soriano', 'Gonzales', 'Tolentino', 'Santiago', 'Manalo', 'Peralta', 'Valdez',
            'Bautista', 'Fernandez', 'Cabrera', 'Evangelista', 'Gutierrez', 'Hernandez', 'Ignacio', 'Jimenez', 'Kasilag', 'Lacson',
            'Magno', 'Natividad', 'Ortega', 'Pangilinan', 'Quinto', 'Rosario', 'Salazar', 'Tandang', 'Umali', 'Velasco',
            'Alcantara', 'Bernardo', 'Corpuz', 'Dizon', 'Espiritu', 'Fajardo', 'Galvez', 'Hidalgo', 'Ilagan', 'Javier',
            'Lozano', 'Macapagal', 'Nunez', 'Osorio', 'Pineda', 'Quiambao', 'Roldan', 'Sarmiento', 'Tamayo', 'Vergara',
        ];

        $streets = [
            'Ampioco St., Barangay 138, Balut, Tondo, Manila',
            'Nepa St., Barangay 138, Balut, Tondo, Manila',
            'North Bay Blvd., Barangay 138, Balut, Tondo, Manila',
            'Rodriguez St., Barangay 138, Balut, Tondo, Manila',
            'Honorio Lopez Blvd., Barangay 138, Balut, Tondo, Manila',
            'Buendia St., Barangay 138, Balut, Tondo, Manila',
            'R. Almario St., Barangay 138, Balut, Tondo, Manila',
            'Pampanga St., Barangay 138, Balut, Tondo, Manila',
        ];

        $purposes = [
            'clearance' => ['Employment requirement', 'Valid ID application', 'Bank account opening', 'NBI clearance requirement'],
            'indigency' => ['DSWD Medical / Financial Assistance', 'School / Scholarship application', 'Hospital bill assistance'],
            'jobseeker' => ['First Time Job Seeker Assistance (RA 11261)'],
            'certificate' => ['Proof of residency for scholarship', 'Valid ID application', 'Postal ID requirement'],
            'business' => ['Business Permit'],
            'building' => ['Secure Zoning & Building Permit', 'House renovation / repair', 'Second-floor room extension'],
            'closure' => ['BIR / DTI Business Closure', 'City Hall business retirement requirement'],
        ];

        $proofTypes = [
            'Government-issued ID',
            'Barangay record / In-person ID',
            'DTI / SEC Registration',
            'Utility bill',
            'Lease contract / Lot title',
        ];

        $createdRequests = [];

        foreach ($statusDistribution as $i => $status) {
            $num = $i + 1;
            $refNo = sprintf('B138-261215-DM%03d', $num);

            $existing = DocRequest::where('reference_no', $refNo)->first();
            if ($existing) {
                $createdRequests[] = $existing;
                continue;
            }

            $docType = $types[$i % $types->count()];
            $tpl = $docType->template;
            $fn = $firstNames[$i % count($firstNames)];
            $mn = $middleNames[$i % count($middleNames)];
            $ln = $lastNames[$i % count($lastNames)];
            $sex = ($i % 2 === 0) ? 'Male' : 'Female';
            $houseNo = 100 + ($num * 3);
            $address = "{$houseNo} " . $streets[$i % count($streets)];
            $phone = sprintf('0917%07d', 1000000 + ($num * 731));
            $email = strtolower(str_replace(' ', '', $fn . '.' . $ln)) . $num . '@example.com';
            $birthdate = now()->subYears(20 + ($i % 28))->subDays($i * 11)->format('Y-m-d');
            $yearsRes = 2 + ($i % 15);

            $res = Resident::create([
                'first_name' => $fn,
                'middle_name' => $mn,
                'last_name' => $ln,
                'suffix' => ($num % 11 === 0) ? 'Jr.' : null,
                'sex' => $sex,
                'birthdate' => $birthdate,
                'address' => $address,
                'years_of_residency' => $yearsRes,
                'email' => $email,
                'phone' => $phone,
            ]);

            $extraData = match ($tpl) {
                'jobseeker' => [
                    'years_of_residency' => $yearsRes,
                    'oath_accepted' => true,
                ],
                'business' => [
                    'business_name' => "{$ln} General Merchandise #{$num}",
                    'business_address' => $address,
                    'owner_or_entity' => "{$fn} {$ln}",
                ],
                'building' => [
                    'building_description' => 'Two-storey residential renovation and roof repair',
                    'building_location' => $address,
                ],
                'closure' => [
                    'business_name' => "{$ln} Sari-Sari Store",
                    'business_address' => $address,
                    'closure_date' => now()->subDays(15 + $i)->format('Y-m-d'),
                ],
                default => null,
            };

            $purposePool = $purposes[$tpl] ?? ['Any legal purposes it may serve'];
            $purpose = $purposePool[$i % count($purposePool)];

            $createdAt = $status === 'Expired'
                ? now()->subDays(16 + ($i % 8))
                : now()->subDays(max(0, 10 - ($i % 10)))->subHours($i % 7);

            $expiresAt = $status === 'Expired'
                ? $createdAt->copy()->addDays(DocRequest::VALIDITY_DAYS)
                : now()->addDays(DocRequest::VALIDITY_DAYS - ($i % 5));

            $isValidated = in_array($status, ['Approved', 'Ready for Release', 'Released'], true);
            $proofType = $isValidated ? $proofTypes[$i % count($proofTypes)] : null;
            $validatedAt = $isValidated ? $createdAt->copy()->addHours(3) : null;
            $releasedAt = $status === 'Released' ? $createdAt->copy()->addHours(18) : null;
            $releasedTo = $status === 'Released' ? $res->fullName() : null;

            $remarks = match ($status) {
                'Returned for Correction' => 'Please verify house number and complete street address in Barangay 138, Balut, Tondo, Manila.',
                'Rejected' => 'Applicant address could not be verified under Barangay 138 jurisdiction.',
                default => null,
            };

            $controlNo = $tpl === 'business'
                ? sprintf('138-12-DM%02d', $num)
                : null;

            $ipHash = hash_hmac('sha256', "192.168.138." . (($num % 200) + 10), (string) config('app.key'));

            $req = DocRequest::create([
                'reference_no' => $refNo,
                'qr_token' => hash('sha256', 'demo-qr-' . $refNo . '-' . config('app.key')),
                'control_no' => $controlNo,
                'pin_hash' => Hash::make('123456'),
                'resident_id' => $res->id,
                'document_type_id' => $docType->id,
                'purpose' => $purpose,
                'extra_data' => $extraData,
                'status' => $status,
                'proof_type' => $proofType,
                'verified_by' => ($isValidated || in_array($status, ['Under Verification', 'Returned for Correction', 'Rejected'], true)) ? $staff?->id : null,
                'validated_at' => $validatedAt,
                'remarks' => $remarks,
                'released_to' => $releasedTo,
                'released_at' => $releasedAt,
                'expires_at' => $expiresAt,
                'walk_in' => ($num % 9 === 0),
                'ip_hash' => $ipHash,
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14) DemoSeed',
                'created_at' => $createdAt,
                'updated_at' => $releasedAt ?? $validatedAt ?? $createdAt,
            ]);

            // Create realistic chronological status_logs trail
            $req->logs()->create([
                'status' => 'Submitted',
                'action' => 'Request submitted online (Valid for 14 days)',
                'ip_hash' => $ipHash,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if (in_array($status, ['Under Verification', 'Returned for Correction', 'Approved', 'Ready for Release', 'Released', 'Rejected'], true)) {
                $t1 = $createdAt->copy()->addHour();
                $req->logs()->create([
                    'status' => 'Under Verification',
                    'action' => 'Review started by staff',
                    'user_id' => $staff?->id,
                    'created_at' => $t1,
                    'updated_at' => $t1,
                ]);
            }

            if ($status === 'Returned for Correction') {
                $t2 = $createdAt->copy()->addHours(2);
                $req->logs()->create([
                    'status' => 'Returned for Correction',
                    'action' => 'Returned to resident for correction',
                    'note' => $remarks,
                    'user_id' => $staff?->id,
                    'created_at' => $t2,
                    'updated_at' => $t2,
                ]);
            } elseif ($status === 'Rejected') {
                $t2 = $createdAt->copy()->addHours(2);
                $req->logs()->create([
                    'status' => 'Rejected',
                    'action' => 'Request rejected',
                    'note' => $remarks,
                    'user_id' => $staff?->id,
                    'created_at' => $t2,
                    'updated_at' => $t2,
                ]);
            } elseif ($status === 'Expired') {
                $req->logs()->create([
                    'status' => 'Expired',
                    'action' => 'Request expired after 14-day validity window',
                    'created_at' => $expiresAt,
                    'updated_at' => $expiresAt,
                ]);
            } elseif ($isValidated) {
                $req->logs()->create([
                    'status' => 'Approved',
                    'action' => "Request validated & approved ({$proofType})",
                    'user_id' => $staff?->id,
                    'created_at' => $validatedAt,
                    'updated_at' => $validatedAt,
                ]);

                if (in_array($status, ['Ready for Release', 'Released'], true)) {
                    $tPdf = $validatedAt->copy()->addMinutes(25);
                    $req->logs()->create([
                        'status' => 'Ready for Release',
                        'action' => 'Document generated; awaiting signature and dry seal',
                        'user_id' => $staff?->id,
                        'created_at' => $tPdf,
                        'updated_at' => $tPdf,
                    ]);
                }

                if ($status === 'Released') {
                    $req->logs()->create([
                        'status' => 'Released',
                        'action' => "Physical copy released in person to {$releasedTo}",
                        'user_id' => $staff?->id,
                        'created_at' => $releasedAt,
                        'updated_at' => $releasedAt,
                    ]);
                }
            }

            $createdRequests[] = $req;
        }

        // Seed 12 realistic Security Flags (demonstrating both blocked bot events and linked flagged requests)
        if (SecurityFlag::where('reason', 'LIKE', '[Demo]%')->count() === 0) {
            $sampleFlags = [
                [
                    'doc_request' => $createdRequests[0] ?? null,
                    'event_type' => 'rate_burst',
                    'severity' => 'high',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Rapid submission burst detected: 5 requests filed from the same IP hash within 10 minutes.',
                    'details' => ['count_10m' => 5, 'threshold' => 3],
                ],
                [
                    'doc_request' => $createdRequests[1] ?? null,
                    'event_type' => 'duplicate_request',
                    'severity' => 'medium',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Duplicate document request detected for the same resident and service within 24 hours.',
                    'details' => ['window_hours' => 24],
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'honeypot_triggered',
                    'severity' => 'high',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Automated bot filled hidden honeypot field (website_hp) on Barangay Clearance intake form.',
                    'details' => ['document_type' => 'barangay-clearance'],
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'fast_submission',
                    'severity' => 'high',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Scripted form submission blocked: completed in 0.4 seconds (below 2-second HMAC minimum).',
                    'details' => ['elapsed_seconds' => 0.4],
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'suspicious_payload',
                    'severity' => 'high',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Blocked XSS/SQL injection payload pattern (<script> / UNION SELECT) in purpose field.',
                    'details' => ['hits' => ['xss_script_tag', 'sqli_union']],
                ],
                [
                    'doc_request' => $createdRequests[7] ?? null,
                    'event_type' => 'duplicate_request',
                    'severity' => 'medium',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Repeated Barangay Indigency filing flagged for desk review before approval.',
                    'details' => ['window_hours' => 24],
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'track_bruteforce',
                    'severity' => 'medium',
                    'status' => 'pending_review',
                    'reason' => '[Demo] Repeated failed tracking PIN lookups (4 failed tries in one session).',
                    'details' => ['attempts' => 4],
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'captcha_failed',
                    'severity' => 'low',
                    'status' => 'cleared',
                    'reason' => '[Demo] Resident entered mistyped 6-character SVG CAPTCHA code twice before succeeding.',
                    'details' => ['document_type' => 'barangay-certificate'],
                    'review_note' => 'Verified normal resident retry.',
                ],
                [
                    'doc_request' => $createdRequests[8] ?? null,
                    'event_type' => 'rate_burst',
                    'severity' => 'medium',
                    'status' => 'cleared',
                    'reason' => '[Demo] Household shared Wi-Fi submitted 3 requests for family members.',
                    'details' => ['count_10m' => 3],
                    'review_note' => 'Confirmed family members living at same Balut address.',
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'suspicious_payload',
                    'severity' => 'high',
                    'status' => 'confirmed_malicious',
                    'reason' => '[Demo] Automated scanner attempted SQL injection via tracking reference lookup.',
                    'details' => ['hits' => ['sqli_or_true']],
                    'review_note' => 'Confirmed bot probe; blocked prior to database write.',
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'admin_2fa_failed',
                    'severity' => 'high',
                    'status' => 'confirmed_malicious',
                    'reason' => '[Demo] Five consecutive invalid Google Authenticator codes on staff login challenge.',
                    'details' => ['attempts' => 5],
                    'review_note' => 'Session terminated automatically after 5 failed tries.',
                ],
                [
                    'doc_request' => null,
                    'event_type' => 'honeypot_triggered',
                    'severity' => 'high',
                    'status' => 'confirmed_malicious',
                    'reason' => '[Demo] Headless scraper filled hidden trap field on Business Permit request page.',
                    'details' => ['document_type' => 'business-permit'],
                    'review_note' => 'Blocked automatically with HTTP 422.',
                ],
            ];

            foreach ($sampleFlags as $idx => $f) {
                $linked = $f['doc_request'];
                $reviewed = $f['status'] !== 'pending_review';
                $createdAt = now()->subHours(2 + ($idx * 4));

                SecurityFlag::create([
                    'doc_request_id' => $linked?->id,
                    'event_type' => $f['event_type'],
                    'severity' => $f['severity'],
                    'reason' => $f['reason'],
                    'details' => $f['details'],
                    'ip_hash' => hash_hmac('sha256', '203.177.138.' . ($idx + 20), (string) config('app.key')),
                    'user_agent' => 'AutomatedBotCheck/1.0',
                    'status' => $f['status'],
                    'reviewed_by' => $reviewed ? $super?->id : null,
                    'reviewed_at' => $reviewed ? $createdAt->copy()->addMinutes(45) : null,
                    'review_note' => $f['review_note'] ?? null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                if ($linked) {
                    $linked->update([
                        'is_flagged' => true,
                        'flag_severity' => $f['severity'],
                        'flag_status' => $f['status'],
                        'flag_summary' => $f['reason'],
                        'flag_reviewed_by' => $reviewed ? $super?->id : null,
                        'flag_reviewed_at' => $reviewed ? $createdAt->copy()->addMinutes(45) : null,
                    ]);
                }
            }
        }

        // Seed 14 sample Client Satisfaction ratings (using requested document name as rater identifier)
        $sampleComments = [
            'Napakabilis at napakadaling gamitin ng sistema para sa aming taga-Barangay 138!',
            'Very convenient! No need to line up twice just to check if the clearance is ready.',
            'Malinaw ang mga hakbang at madaling maintindihan ang Tagalog na gabay.',
            'Fast and free service. The QR code tracking made pickup smooth.',
            'Salamat sa mabilis na pagproseso ng aming dokumento sa Balut, Tondo.',
            'Great mobile layout and very easy to fill out without needing an account.',
            'Maayos at magalang ang serbisyo ng mga kawani ng Barangay 138.',
        ];

        foreach (array_slice($createdRequests, 0, 14) as $idx => $req) {
            if (! $req) {
                continue;
            }
            $req->loadMissing('type');
            ClientSatisfaction::firstOrCreate(
                ['doc_request_id' => $req->id],
                [
                    'document_name' => $req->type?->name ?: 'Barangay Document',
                    'rating' => ($idx % 5 === 0) ? 4 : 5,
                    'comment' => $sampleComments[$idx % count($sampleComments)],
                    'locale' => ($idx % 2 === 0) ? 'tl' : 'en',
                ]
            );
        }
    }
}
