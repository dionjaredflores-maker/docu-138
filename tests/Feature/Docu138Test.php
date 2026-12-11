<?php

namespace Tests\Feature;

use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\SecurityFlag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Docu138Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function validFormToken(int $secondsAgo = 5): string
    {
        $ts = (string) (now()->timestamp - $secondsAgo);
        $sig = hash_hmac('sha256', $ts, (string) config('app.key'));

        return "{$ts}.{$sig}";
    }

    private function validCaptchaSession(string $code = 'ABC234'): array
    {
        $hmac = hash_hmac('sha256', $code, (string) config('app.key'));

        return [
            'docu138_captcha_hash' => $hmac,
            'docu138_captcha_expires_at' => now()->addMinutes(5)->timestamp,
        ];
    }

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            '_form_token' => $this->validFormToken(5),
            'website_hp' => '',
            'captcha_code' => 'ABC234',
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'suffix' => '',
            'sex' => 'Male',
            'birthdate' => '1998-05-15',
            'address' => '123 Ampioco St. Barangay 138, Balut, Tondo, Manila',
            'email' => 'juan@example.com',
            'phone' => '09171234567',
            'purpose' => 'Employment requirement',
            'consent' => '1',
        ], $overrides);
    }

    public function test_home_page_displays_all_six_free_documents_and_hamburger_nav(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('DOCU-<b>138</b>', false);
        $response->assertSee('Poppins', false);
        $response->assertSee('Inter', false);
        $response->assertSee('class="burger"', false);
        $response->assertSee('id="wizardProgress"', false);
        $response->assertSee('Skip to main content');
        $response->assertSee('All documents are free');
        $response->assertSee('docu138-icon.svg', false);
        $response->assertSee('icons/doc-clearance.svg', false);
        $response->assertSee('icons/step-request.svg', false);
        $response->assertDontSee('id="charter"', false);
        $response->assertDontSee("Citizen's Charter", false);
        $response->assertDontSee('class="free-tag"', false);
        $response->assertDontSee('name="files[]"', false);

        foreach ([
            'Barangay Clearance',
            'Barangay Indigency',
            'First Time Job Seeker',
            'Barangay Certificate',
            'Business Permit',
            'Building Permit',
        ] as $docName) {
            $response->assertSee($docName);
            $type = DocumentType::where('name', $docName)->firstOrFail();
            $this->assertEquals(0.00, (float) $type->fee);
        }
    }

    public function test_captcha_endpoint_returns_svg_and_refresh_json(): void
    {
        $svgResp = $this->get('/captcha/image');
        $svgResp->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $svgResp->headers->get('Content-Type'));
        $svgResp->assertSee('<svg', false);

        $jsonResp = $this->getJson('/captcha/refresh');
        $jsonResp->assertOk()->assertJsonStructure(['data_uri']);
    }

    public function test_validation_rejects_invalid_fields_and_missing_document_specific_inputs(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $resp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Juan123!',
                'phone' => '',
                'email' => '',
                'consent' => '',
            ]));

        $resp->assertSessionHasErrors(['first_name', 'email', 'consent']);

        $badPhone = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'phone' => '12345',
            ]));
        $badPhone->assertSessionHasErrors(['phone']);

        // Business permit requires business_name & business_address
        $business = DocumentType::where('slug', 'business-permit')->firstOrFail();
        $bizResp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $business), $this->basePayload());
        $bizResp->assertSessionHasErrors(['business_name', 'business_address']);

        // Building permit requires building_description & building_location
        $building = DocumentType::where('slug', 'building-permit')->firstOrFail();
        $bldResp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $building), $this->basePayload());
        $bldResp->assertSessionHasErrors(['building_description', 'building_location']);

        // First Time Job Seeker requires years_of_residency & oath_accepted
        $job = DocumentType::where('slug', 'first-time-job-seeker')->firstOrFail();
        $jobResp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $job), $this->basePayload());
        $jobResp->assertSessionHasErrors(['years_of_residency', 'oath_accepted']);
    }

    public function test_unified_request_endpoint_works_with_birthdate_dropdowns(): void
    {
        $payload = $this->basePayload([
            'document_slug' => 'barangay-clearance',
            'birthdate' => '',
            'birth_month' => '5',
            'birth_day' => '15',
            'birth_year' => '1998',
        ]);

        $resp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store.unified'), $payload);

        $resp->assertRedirect(route('request.submitted'));
        $req = DocRequest::latest('id')->firstOrFail();
        $this->assertSame('1998-05-15', $req->resident->birthdate->format('Y-m-d'));
    }

    public function test_wrong_captcha_is_rejected_and_logged(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $resp = $this->withSession($this->validCaptchaSession('XYZ789'))
            ->post(route('request.store', $clearance), $this->basePayload([
                'captcha_code' => 'WRONG1',
            ]));

        $resp->assertSessionHasErrors(['captcha_code']);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'captcha_failed']);
    }

    public function test_honeypot_fast_submission_and_xss_are_blocked_and_flagged(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        // 1. Honeypot triggered
        $hp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'website_hp' => 'http://spam-bot.invalid',
            ]));
        $hp->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'honeypot_triggered', 'severity' => 'high']);

        // 2. Fast submission (< 2 seconds)
        $fast = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                '_form_token' => $this->validFormToken(0),
            ]));
        $fast->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'fast_submission', 'severity' => 'high']);

        // 3. Suspicious XSS payload
        $xss = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'purpose' => '<script>alert(1)</script>',
            ]));
        $xss->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'suspicious_payload', 'severity' => 'high']);
    }

    public function test_duplicate_request_within_24_hours_is_flagged_for_review_not_blocked(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $r1 = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload());
        $r1->assertRedirect(route('request.submitted'));

        $r2 = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload());
        $r2->assertRedirect(route('request.submitted'));

        $latest = DocRequest::latest('id')->firstOrFail();
        $this->assertTrue($latest->is_flagged);
        $this->assertSame('pending_review', $latest->flag_status);
        $this->assertDatabaseHas('security_flags', [
            'doc_request_id' => $latest->id,
            'event_type' => 'duplicate_request',
        ]);
    }

    public function test_end_to_end_submission_tracking_and_pdf_generation_for_all_six_types(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        $cases = [
            'barangay-clearance' => [],
            'barangay-indigency' => ['purpose' => 'DSWD medical assistance'],
            'first-time-job-seeker' => ['years_of_residency' => 8, 'oath_accepted' => '1'],
            'barangay-certificate' => ['purpose' => 'Employment requirements'],
            'business-permit' => [
                'business_name' => 'JCH Trading Corp.',
                'business_address' => '175 Pahati St. Barangay 138, Tondo, Manila',
                'owner_or_entity' => 'JCH Realty and Development Inc.',
            ],
            'building-permit' => [
                'building_description' => '(3) Three storey commercial building',
                'building_location' => '184 Nepa St. Balut, Tondo, Manila',
            ],
        ];

        foreach ($cases as $slug => $extra) {
            $type = DocumentType::where('slug', $slug)->firstOrFail();
            $submitResp = $this->withSession($this->validCaptchaSession())
                ->post(route('request.store', $type), $this->basePayload(array_merge([
                    'first_name' => 'Maria',
                    'last_name' => 'Santos',
                    'birthdate' => '1999-03-10',
                ], $extra)));

            $submitResp->assertRedirect(route('request.submitted'));
            $pin = session('submitted_pin');
            $reqId = session('submitted_request_id');
            $req = DocRequest::findOrFail($reqId);

            // Confirmation page renders Reference + PIN once
            $confirmResp = $this->get(route('request.submitted'));
            $confirmResp->assertOk()->assertSee($req->reference_no)->assertSee($pin);

            // Resident tracks with Reference + PIN
            $trackResp = $this->post(route('track.show'), [
                'reference_no' => $req->reference_no,
                'pin' => $pin,
            ]);
            $trackResp->assertOk()->assertSee($type->name)->assertSee('Request received');

            // Staff reviews, approves, generates free PDF, releases
            $this->actingAs($staff)->post(route('admin.review', $req))->assertRedirect();
            $this->actingAs($staff)->post(route('admin.verify', $req), [
                'decision' => 'approve',
                'proof_type' => 'Government-issued ID',
            ])->assertRedirect();

            $pdfResp = $this->actingAs($staff)->get(route('admin.generate', $req));
            $pdfResp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
            $pdfBytes = $pdfResp->getContent();
            $this->assertStringStartsWith('%PDF-', $pdfBytes);
            $this->assertGreaterThan(5000, strlen($pdfBytes));

            if ($slug === 'first-time-job-seeker') {
                $this->assertMatchesRegularExpression('/\/Count\s+2\b/', $pdfBytes);
            }

            $this->actingAs($staff)->post(route('admin.release', $req), [
                'released_to' => 'Maria Santos',
            ])->assertRedirect();

            $this->assertSame('Released', $req->fresh()->status);
        }
    }

    public function test_returned_request_can_be_resubmitted_and_tracking_bruteforce_is_flagged(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload())
            ->assertRedirect(route('request.submitted'));

        $pin = session('submitted_pin');
        $req = DocRequest::latest('id')->firstOrFail();

        // 3 failed tracking attempts log track_bruteforce
        for ($i = 0; $i < 3; $i++) {
            $payload = ['reference_no' => $req->reference_no, 'pin' => '000000'];
            if ($i >= 2) {
                $this->withSession(array_merge(['track_failures' => $i], $this->validCaptchaSession()))
                    ->post(route('track.show'), array_merge($payload, ['captcha_code' => 'ABC234']));
            } else {
                $this->post(route('track.show'), $payload);
            }
        }
        $this->assertDatabaseHas('security_flags', ['event_type' => 'track_bruteforce', 'doc_request_id' => $req->id]);

        // Staff returns for correction
        $this->actingAs($staff)->post(route('admin.review', $req));
        $this->actingAs($staff)->post(route('admin.verify', $req), [
            'decision' => 'return',
            'note' => 'Please clarify your street address.',
        ]);

        // Resident tracks validly and resubmits
        $this->withSession(['track_failures' => 0])
            ->post(route('track.show'), ['reference_no' => $req->reference_no, 'pin' => $pin])
            ->assertOk()
            ->assertSee('Submit Corrections');

        $this->post(route('track.resubmit', $req), [
            'address' => '125 Updated Ampioco St. Barangay 138, Manila',
            'purpose' => 'Updated Employment Purpose',
        ])->assertRedirect(route('track'));

        $this->assertSame('Submitted', $req->fresh()->status);
    }

    public function test_role_based_access_and_security_flag_review(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        // Staff cannot access Super Admin routes
        $this->actingAs($staff)->get('/admin/documents')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/audit')->assertForbidden();

        // Super Admin can access Super Admin routes
        $this->actingAs($admin)->get('/admin/documents')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/audit')->assertOk();

        // Staff can encode walk-in and clear a security flag
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $this->actingAs($staff)->post(route('admin.walkin.store'), [
            'document_type_id' => $clearance->id,
            'proof_type' => 'Government-issued ID',
            'first_name' => 'Pedro',
            'last_name' => 'Reyes',
            'sex' => 'Male',
            'birthdate' => '1990-01-01',
            'address' => '200 Nepa St. Barangay 138, Balut, Tondo, Manila',
            'purpose' => 'Bank requirement',
        ])->assertRedirect();

        $flag = SecurityFlag::create([
            'event_type' => 'rate_burst',
            'severity' => 'medium',
            'reason' => 'Test burst flag',
            'status' => 'pending_review',
        ]);

        $this->actingAs($staff)->post(route('admin.security.review', $flag), [
            'decision' => 'cleared',
            'review_note' => 'Verified household members.',
        ])->assertRedirect();

        $this->assertSame('cleared', $flag->fresh()->status);
    }

    public function test_health_endpoint_smart_input_normalization_and_friendly_404(): void
    {
        $health = $this->getJson('/health');
        $health->assertOk()->assertJson([
            'status' => 'ok',
            'app' => 'DOCU - 138',
            'database' => 'ok',
        ]);

        // Friendly custom 404 page
        $missing = $this->get('/nonexistent-barangay-page');
        $missing->assertNotFound()->assertSee("We couldn't find that page", false);

        // Resident enters phone with spaces or +63 prefix and spaced reference number on tracking
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'phone' => '0917 123 4567',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();
        $pin = session('submitted_pin');
        $this->assertSame('09171234567', $req->resident->phone);

        // Tracking with lowercase and spaces works cleanly
        $spacedRef = strtolower(substr($req->reference_no, 0, 4) . ' ' . substr($req->reference_no, 4));
        $this->post(route('track.show'), [
            'reference_no' => $spacedRef,
            'pin' => " {$pin} ",
        ])->assertOk()->assertSee('Request received');

        // +639... phone format also normalizes cleanly
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Elena',
                'phone' => '+639181234567',
            ]))
            ->assertRedirect(route('request.submitted'));

        $this->assertSame('09181234567', DocRequest::latest('id')->firstOrFail()->resident->phone);
    }
}
