<?php

namespace Tests\Feature;

use App\Mail\PasswordResetCodeMail;
use App\Models\ClientSatisfaction;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\SecurityFlag;
use App\Models\User;
use App\Services\TotpService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Docu138Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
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

    public function test_home_page_has_kabarangay_hooks_and_links_to_separate_request_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('iAppsTondo-<b>MIS</b>', false);
        $response->assertSee('Barangay 138, Balut, Tondo, Manila');
        $response->assertSee('Poppins', false);
        $response->assertSee('Inter', false);
        $response->assertSee('class="burger"', false);
        $response->assertSee('Kabarangay', false);
        $response->assertSee('/request');
        $response->assertSee('docu138-icon.svg', false);
        $response->assertSee('icons/step-request.svg', false);
        $response->assertSee('Mag-request ng Dokumento');
        $response->assertSee('Tatlong simpleng steps lang!');
        $response->assertSee('May pending request ka na ba?');
        $response->assertSee('data-mobile-carousel="how"', false);
        $response->assertSee('data-mcar-edge="next"', false);
        $response->assertDontSee('data-mcar-prev', false);
        $response->assertSee('class="nav-lang-item"', false);
        $response->assertDontSee('DOCU-<b>138</b>', false);
        $response->assertDontSee('id="services"', false);
        $response->assertDontSee('Anong dokumento ang kailangan mo?');
        $response->assertDontSee('I-scan para buksan ang Tracking Page');
        $response->assertDontSee('Free ·');
        // Wizard now lives on dedicated /request page, not inline on homepage
        $response->assertDontSee('id="docuRequestForm"', false);
        $response->assertDontSee('id="charter"', false);
    }

    public function test_dedicated_request_page_displays_svg_icons_and_strict_validation_attributes(): void
    {
        $response = $this->get(route('request.index'));

        $response->assertOk();
        $response->assertSee('id="docuRequestForm"', false);
        $response->assertSee('id="wizardStepper"', false);
        $response->assertSee('icons/doc-clearance.svg', false);
        $response->assertSee('icons/doc-building.svg', false);
        $response->assertSee('icons/doc-closure.svg', false);
        $response->assertSee('id="extra-closure"', false);
        $response->assertSee('data-alpha-only="1"', false);
        $response->assertSee('data-digits-only="11"', false);
        $response->assertSee('14 days', false);
        $response->assertSee('data-mobile-carousel="docs"', false);
        $response->assertSee('data-mcar-edge="next"', false);
        $response->assertDontSee('data-mcar-prev', false);
        $response->assertSee('Piliin ang dokumentong ito');
        $response->assertDontSee('Napili na');
        $response->assertSee('icons/arrow-left.svg', false);
        $response->assertDontSee('&larr; Back to Home', false);
        $response->assertSee('class="opt-btn"', false);
        $response->assertDontSee('class="opt-badge"', false);
        $response->assertDontSee('Free ·');
        $response->assertDontSee('Magpatuloy &rarr;', false);
        $response->assertSee('id="docConfirmModal"', false);
        $response->assertSee('Sigurado ka na ba sa napili mo?');

        foreach ([
            'Barangay Clearance',
            'Barangay Indigency',
            'First Time Job Seeker',
            'Barangay Certificate',
            'Business Permit',
            'Building Permit',
            'Business Closure',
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

    public function test_strict_validation_rejects_numbers_in_names_and_invalid_phone_lengths(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        // Digits or symbols in first_name, middle_name, last_name rejected
        $resp = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Juan123',
                'middle_name' => 'Santos9',
                'last_name' => 'Cruz!',
                'phone' => '',
                'email' => '',
                'consent' => '',
            ]));

        $resp->assertSessionHasErrors(['first_name', 'middle_name', 'last_name', 'email', 'consent']);

        // Too short or too long phone rejected
        $shortPhone = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'phone' => '091712345',
            ]));
        $shortPhone->assertSessionHasErrors(['phone']);

        $longPhone = $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'phone' => '0917123456789',
            ]));
        $longPhone->assertSessionHasErrors(['phone']);

        // Business, Building, Closure, JobSeeker template-tailored validations
        $business = DocumentType::where('slug', 'business-permit')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $business), $this->basePayload([
                'sex' => '',
                'birthdate' => '',
                'address' => '',
                'purpose' => '',
            ]))
            ->assertSessionHasErrors(['business_name', 'business_address']);

        $closure = DocumentType::where('slug', 'business-closure')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $closure), $this->basePayload([
                'birthdate' => '',
                'address' => '',
            ]))
            ->assertSessionHasErrors(['business_name', 'business_address', 'closure_date']);

        $building = DocumentType::where('slug', 'building-permit')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $building), $this->basePayload([
                'birthdate' => '',
                'address' => '',
            ]))
            ->assertSessionHasErrors(['building_description', 'building_location']);

        $job = DocumentType::where('slug', 'first-time-job-seeker')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $job), $this->basePayload([
                'birthdate' => '',
                'purpose' => '',
            ]))
            ->assertSessionHasErrors(['birthdate', 'years_of_residency', 'oath_accepted']);

        // Clearance works without birthdate (matches Barangay Certificate template)
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'birthdate' => '',
            ]))
            ->assertRedirect(route('request.submitted'));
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
        $this->assertNotEmpty($req->qr_token);
        $this->assertNotNull($req->expires_at);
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

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'website_hp' => 'http://spam-bot.invalid',
            ]))->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'honeypot_triggered', 'severity' => 'high']);

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                '_form_token' => $this->validFormToken(0),
            ]))->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'fast_submission', 'severity' => 'high']);

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'purpose' => '<script>alert(1)</script>',
            ]))->assertStatus(422);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'suspicious_payload', 'severity' => 'high']);
    }

    public function test_duplicate_request_within_24_hours_is_flagged_for_review_not_blocked(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload())
            ->assertRedirect(route('request.submitted'));

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload())
            ->assertRedirect(route('request.submitted'));

        $latest = DocRequest::latest('id')->firstOrFail();
        $this->assertTrue($latest->is_flagged);
        $this->assertSame('pending_review', $latest->flag_status);
        $this->assertDatabaseHas('security_flags', [
            'doc_request_id' => $latest->id,
            'event_type' => 'duplicate_request',
        ]);
    }

    public function test_end_to_end_submission_qr_tracking_validation_and_pdf_generation_for_all_seven_types(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        $cases = [
            'barangay-clearance' => ['birthdate' => ''],
            'barangay-indigency' => ['purpose' => 'DSWD medical assistance', 'birthdate' => ''],
            'first-time-job-seeker' => ['years_of_residency' => 8, 'oath_accepted' => '1', 'purpose' => ''],
            'barangay-certificate' => ['purpose' => 'Employment requirements', 'birthdate' => ''],
            'business-permit' => [
                'sex' => '',
                'birthdate' => '',
                'address' => '',
                'purpose' => '',
                'business_name' => 'JCH Trading Corp.',
                'business_address' => '175 Pahati St. Barangay 138, Tondo, Manila',
                'owner_or_entity' => 'JCH Realty and Development Inc.',
            ],
            'building-permit' => [
                'birthdate' => '',
                'address' => '',
                'building_description' => 'Three (3) storey commercial building',
                'building_location' => '184 Nepa St. Balut, Tondo, Manila',
            ],
            'business-closure' => [
                'birthdate' => '',
                'address' => '',
                'business_name' => 'J&E Enterprises',
                'business_address' => '128-130 Nepa St. Balut, Barangay 138, Tondo, Manila',
                'closure_date' => '2026-07-23',
                'purpose' => 'Any legal purposes it may serve',
            ],
        ];

        $clientIdx = 1;
        foreach ($cases as $slug => $extra) {
            auth()->logout();
            $this->flushSession();
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.1.{$clientIdx}"]);
            $clientIdx++;

            $type = DocumentType::where('slug', $slug)->firstOrFail();
            $this->withSession($this->validCaptchaSession())
                ->post(route('request.store', $type), $this->basePayload(array_merge([
                    'first_name' => 'Maria',
                    'last_name' => 'Santos',
                    'birthdate' => '1999-03-10',
                ], $extra)))
                ->assertRedirect(route('request.submitted'));

            $pin = session('submitted_pin');
            $reqId = session('submitted_request_id');
            $req = DocRequest::findOrFail($reqId);

            // Confirmation page renders QR Code + optional Reference & PIN
            $confirmResp = $this->get(route('request.submitted'));
            $confirmResp->assertOk()
                ->assertSee('<svg', false)
                ->assertSee($req->reference_no)
                ->assertSee($pin);

            // Primary QR tracking works without PIN
            $this->get(route('track'))->assertOk()->assertSee('Nasaan na ang');
            $qrResp = $this->get(route('track.qr', $req->qr_token));
            $qrResp->assertOk()
                ->assertSee($type->name)
                ->assertSee('status-submitted', false)
                ->assertSee('Hintayin ang Verification ng Staff');

            // Optional Reference + PIN lookup still works
            $this->post(route('track.show'), [
                'reference_no' => $req->reference_no,
                'pin' => $pin,
            ])->assertOk()->assertSee($type->name);

            // Staff reviews, validates & approves, generates PDF, releases
            $this->actingAs($staff)->post(route('admin.review', $req))->assertRedirect();
            $this->actingAs($staff)->post(route('admin.verify', $req), [
                'decision' => 'approve',
                'proof_type' => 'Government-issued ID',
            ])->assertRedirect();

            $this->assertNotNull($req->fresh()->validated_at);

            $pdfResp = $this->actingAs($staff)->get(route('admin.generate', $req));
            $pdfResp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
            $pdfBytes = $pdfResp->getContent();
            $this->assertStringStartsWith('%PDF-', $pdfBytes);

            if ($slug === 'first-time-job-seeker') {
                $this->assertMatchesRegularExpression('/\/Count\s+2\b/', $pdfBytes);
            }

            $this->actingAs($staff)->post(route('admin.release', $req), [
                'released_to' => 'Maria Santos',
            ])->assertRedirect();

            $this->assertSame('Released', $req->fresh()->status);
        }
    }

    public function test_returned_request_can_be_resubmitted_and_expired_requests_are_handled(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload())
            ->assertRedirect(route('request.submitted'));

        $pin = session('submitted_pin');
        $req = DocRequest::latest('id')->firstOrFail();

        // 3 failed optional tracking attempts log track_bruteforce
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

        // Resident tracks via QR and resubmits
        $this->get(route('track.qr', $req->qr_token))
            ->assertOk()
            ->assertSee('status-returned', false)
            ->assertSee('I-submit ang Corrections');

        $this->post(route('track.resubmit', $req), [
            'address' => '125 Updated Ampioco St. Barangay 138, Manila',
            'purpose' => 'Updated Employment Purpose',
        ])->assertRedirect(route('track.qr', $req->qr_token));

        $this->assertSame('Submitted', $req->fresh()->status);

        // Request past 14-day validity automatically transitions to Expired
        $req->update(['expires_at' => now()->subDay()]);
        $this->get(route('track.qr', $req->qr_token))
            ->assertOk()
            ->assertSee('status-expired', false);
        $this->assertSame('Expired', $req->fresh()->status);

        // Staff cannot approve expired request until extended
        $this->actingAs($staff)->post(route('admin.verify', $req), [
            'decision' => 'approve',
            'proof_type' => 'Government-issued ID',
        ])->assertSessionHasErrors(['status']);

        $this->actingAs($staff)->post(route('admin.extend', $req))->assertRedirect();
        $this->assertSame('Submitted', $req->fresh()->status);
        $this->assertTrue($req->fresh()->expires_at->isFuture());
    }

    public function test_admin_google_authenticator_totp_2fa_setup_login_and_reset(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();
        $totp = app(TotpService::class);

        // Staff opens 2FA setup page and receives secret + QR SVG
        $this->actingAs($staff)->get(route('admin.2fa.setup'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Activate Google Authenticator');

        $secret = (string) session('2fa_setup_secret');
        $this->assertNotEmpty($secret);

        // Invalid code is rejected
        $this->actingAs($staff)->post(route('admin.2fa.enable'), ['code' => '000000'])
            ->assertSessionHasErrors(['code']);

        // Valid TOTP code activates 2FA
        $validCode = $totp->codeAt($secret);
        $this->actingAs($staff)->post(route('admin.2fa.enable'), ['code' => $validCode])
            ->assertRedirect(route('admin.2fa.setup'));

        $this->assertTrue($staff->fresh()->hasTotpEnabled());
        $recoveryCodes = session('2fa_fresh_recovery_codes');
        $this->assertCount(6, $recoveryCodes);

        // Logout then login enforces /admin/2fa challenge
        $this->actingAs($staff)->post(route('admin.logout'));

        $loginResp = $this->post('/admin/login', [
            'email' => 'staff@docu138.test',
            'password' => 'dionjared11',
        ]);
        $loginResp->assertRedirect(route('admin.2fa'));
        $this->assertGuest();

        // Challenge accepts recovery code and logs user in
        $this->post(route('admin.2fa.verify'), ['code' => $recoveryCodes[0]])
            ->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($staff);

        // Super Admin can reset staff 2FA
        $this->actingAs($admin)->post(route('admin.users.reset2fa', $staff))->assertRedirect();
        $this->assertFalse($staff->fresh()->hasTotpEnabled());
    }

    public function test_separated_reports_and_searchable_filterable_audit_log_with_rbac(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        // Create two distinct requests
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $indigency = DocumentType::where('slug', 'barangay-indigency')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload(['first_name' => 'Carlos']))
            ->assertRedirect();
        $carlosReq = DocRequest::latest('id')->firstOrFail();

        $this->actingAs($staff)->post(route('admin.walkin.store'), [
            'document_type_id' => $indigency->id,
            'proof_type' => 'Government-issued ID',
            'first_name' => 'Elena',
            'last_name' => 'Reyes',
            'sex' => 'Female',
            'birthdate' => '1992-04-12',
            'address' => '200 Nepa St. Barangay 138, Balut, Tondo, Manila',
            'purpose' => 'Medical assistance',
        ])->assertRedirect();

        // Staff cannot access Super Admin routes including /admin/reports and /admin/audit
        $this->actingAs($staff)->get('/admin/documents')->assertForbidden();
        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/reports')->assertForbidden();
        $this->actingAs($staff)->get('/admin/audit')->assertForbidden();

        // Super Admin opens Reports separately from Audit Log
        $this->actingAs($admin)->get(route('admin.reports', ['range' => '7d']))
            ->assertOk()
            ->assertSee('Document Requests Report')
            ->assertSee('Color-Coded Status Breakdown');

        // Super Admin searches & filters Audit Log
        $this->actingAs($admin)->get(route('admin.audit', ['search' => $carlosReq->reference_no]))
            ->assertOk()
            ->assertSee($carlosReq->reference_no)
            ->assertDontSee('Elena Reyes');

        $this->actingAs($admin)->get(route('admin.audit', [
            'status' => 'Under Verification',
            'actor' => $staff->id,
            'document_type_id' => $indigency->id,
        ]))
            ->assertOk()
            ->assertSee('Elena Reyes')
            ->assertDontSee($carlosReq->reference_no);

        // Security flag review still works for staff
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
            'app' => 'iAppsTondo-MIS',
            'database' => 'ok',
        ]);

        $missing = $this->get('/nonexistent-barangay-page');
        $missing->assertNotFound()->assertSee("We couldn't find that page", false);

        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'phone' => '0917 123 4567',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();
        $pin = session('submitted_pin');
        $this->assertSame('09171234567', $req->resident->phone);

        $spacedRef = strtolower(substr($req->reference_no, 0, 4) . ' ' . substr($req->reference_no, 4));
        $this->post(route('track.show'), [
            'reference_no' => $spacedRef,
            'pin' => " {$pin} ",
        ])->assertOk()->assertSee('Natanggap na ang request');

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Elena',
                'phone' => '+639181234567',
            ]))
            ->assertRedirect(route('request.submitted'));
    }

    public function test_names_cannot_start_with_special_characters(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $business = DocumentType::where('slug', 'business-permit')->firstOrFail();
        $closure = DocumentType::where('slug', 'business-closure')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        $leadingBad = ['-Juan', '(Juan', ')Juan', '[Juan', ']Juan', '{Juan', '}Juan', ';Juan', "'Juan", ':Juan', '"Juan', '.Juan', '/Juan', '<Juan', '>Juan', '?Juan'];
        foreach ($leadingBad as $idx => $badName) {
            $ip = "10.0.10." . ($idx + 1);
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->withSession($this->validCaptchaSession())
                ->post(route('request.store', $clearance), $this->basePayload([
                    'first_name' => $badName,
                ]))
                ->assertSessionHasErrors(['first_name']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.11.1'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'middle_name' => '-Santos',
                'last_name' => '.Cruz',
                'suffix' => '-Jr.',
            ]))
            ->assertSessionHasErrors(['middle_name', 'last_name', 'suffix']);

        // Business Permit & Business Closure reject leading special characters
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.11.2'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $business), $this->basePayload([
                'sex' => '',
                'address' => '',
                'purpose' => '',
                'business_name' => '-Sari Sari Store',
                'business_address' => '123 Ampioco St., Barangay 138',
                'owner_or_entity' => '(Juan Dela Cruz)',
            ]))
            ->assertSessionHasErrors(['business_name', 'owner_or_entity']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.11.3'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $closure), $this->basePayload([
                'address' => '',
                'business_name' => '?Closed Biz',
                'business_address' => '123 Ampioco St., Barangay 138',
                'closure_date' => '2026-01-15',
            ]))
            ->assertSessionHasErrors(['business_name']);

        // Admin staff account creation & release reject leading special characters
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => '.Maria Staff',
            'email' => 'badstaff@docu138.test',
            'password' => 'secret123',
            'role' => 'staff',
        ])->assertSessionHasErrors(['name']);

        $this->actingAs($staff)->post(route('admin.walkin.store'), [
            'document_type_id' => $clearance->id,
            'proof_type' => 'Government-issued ID',
            'first_name' => '-Elena',
            'last_name' => '/Reyes',
            'sex' => 'Female',
            'address' => '200 Nepa St. Barangay 138, Balut, Tondo, Manila',
            'purpose' => 'Employment',
        ])->assertSessionHasErrors(['first_name', 'last_name']);

        // Valid names with internal punctuation and numbers in business names still pass
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.11.4'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Ma. Clara',
                'middle_name' => "O'Connor",
                'last_name' => 'Dela-Cruz',
                'suffix' => 'Jr.',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();
        $this->actingAs($staff)->post(route('admin.review', $req))->assertRedirect();
        $this->actingAs($staff)->post(route('admin.verify', $req), [
            'decision' => 'approve',
            'proof_type' => 'Government-issued ID',
        ])->assertRedirect();
        $this->actingAs($staff)->get(route('admin.generate', $req))->assertOk();
        $this->actingAs($staff)->post(route('admin.release', $req), [
            'released_to' => '-Claimant',
        ])->assertSessionHasErrors(['released_to']);

        auth()->logout();
        $this->flushSession();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.11.5'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $business), $this->basePayload([
                'sex' => '',
                'address' => '',
                'purpose' => '',
                'business_name' => '7-Eleven & J&E Enterprises',
                'business_address' => '123 Ampioco St., Barangay 138',
                'owner_or_entity' => 'J&E Corp.',
            ]))
            ->assertRedirect(route('request.submitted'));
    }

    public function test_home_address_and_email_cannot_start_with_special_characters(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $business = DocumentType::where('slug', 'business-permit')->firstOrFail();
        $building = DocumentType::where('slug', 'building-permit')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        $badAddresses = [
            '-123 Ampioco St., Brgy 138',
            '(123) Ampioco St., Brgy 138',
            '[123] Ampioco St., Brgy 138',
            '{123} Ampioco St., Brgy 138',
            ';123 Ampioco St., Brgy 138',
            "'123 Ampioco St., Brgy 138",
            '.123 Ampioco St., Brgy 138',
            '/123 Ampioco St., Brgy 138',
            '?123 Ampioco St., Brgy 138',
            '#123 Ampioco St., Brgy 138',
        ];

        foreach ($badAddresses as $idx => $badAddress) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.20.' . ($idx + 1)])
                ->withSession($this->validCaptchaSession())
                ->post(route('request.store', $clearance), $this->basePayload([
                    'address' => $badAddress,
                ]))
                ->assertSessionHasErrors(['address']);
        }

        $badEmails = [
            '-juan@email.com',
            '!juan@email.com',
            "'juan@email.com",
            '?juan@email.com',
            '/juan@email.com',
            '.juan@email.com',
            '{juan}@email.com',
            '+juan@email.com',
            '_juan@email.com',
        ];

        foreach ($badEmails as $idx => $badEmail) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.21.' . ($idx + 1)])
                ->withSession($this->validCaptchaSession())
                ->post(route('request.store', $clearance), $this->basePayload([
                    'email' => $badEmail,
                ]))
                ->assertSessionHasErrors(['email']);
        }

        // Business address & building location cannot start with a special character
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.22.1'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $business), $this->basePayload([
                'sex' => '',
                'address' => '',
                'purpose' => '',
                'business_name' => 'Ampioco Bakery',
                'business_address' => '-123 Ampioco St., Brgy 138',
            ]))
            ->assertSessionHasErrors(['business_address']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.22.2'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $building), $this->basePayload([
                'address' => '',
                'building_description' => 'One-storey repair',
                'building_location' => '.Lot 5 Nepa St., Brgy 138',
            ]))
            ->assertSessionHasErrors(['building_location']);

        // Staff user creation & walk-in also reject leading special characters on email / address
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Maria Staff',
            'email' => '-staff@docu138.test',
            'password' => 'secret123',
            'role' => 'staff',
        ])->assertSessionHasErrors(['email']);

        $this->actingAs($staff)->post(route('admin.walkin.store'), [
            'document_type_id' => $clearance->id,
            'proof_type' => 'Government-issued ID',
            'first_name' => 'Elena',
            'last_name' => 'Reyes',
            'sex' => 'Female',
            'address' => '-200 Nepa St. Brgy 138',
            'email' => '!elena@email.com',
            'purpose' => 'Employment',
        ])->assertSessionHasErrors(['address', 'email']);

        // Resubmission via QR tracking rejects leading special characters in address
        auth()->logout();
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.22.3'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'address' => 'Blk 2 Lot 5, Nepa St., Barangay 138',
                'email' => '138resident@gmail.com',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();
        $this->actingAs($staff)->post(route('admin.review', $req));
        $this->actingAs($staff)->post(route('admin.verify', $req), [
            'decision' => 'return',
            'note' => 'Clarify street.',
        ]);
        auth()->logout();
        $this->flushSession();
        $this->get(route('track.qr', $req->qr_token))->assertOk();
        $this->post(route('track.resubmit', $req), [
            'address' => '-125 Nepa St., Barangay 138',
            'purpose' => 'Employment',
        ])->assertSessionHasErrors(['address']);
    }

    public function test_admin_dashboard_status_boxes_are_separated_from_requests_tab(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload([
                'first_name' => 'Rafael',
                'middle_name' => '',
                'last_name' => 'Navarro',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();

        // /admin (Dashboard tab) displays only the 4 status boxes + sidebar Dashboard/Requests tabs
        $dashResp = $this->actingAs($staff)->get(route('admin.index'));
        $dashResp->assertOk()
            ->assertSee('New requests')
            ->assertSee('In progress')
            ->assertSee('Ready for pickup')
            ->assertSee('Flagged')
            ->assertSee('nav-dashboard.svg')
            ->assertSee(route('admin.requests', ['status' => 'Submitted']), false)
            ->assertDontSee('Find a request')
            ->assertDontSee($req->reference_no);

        // /admin/requests (Requests tab) displays search, document filter, status filter pills, and queue
        $reqResp = $this->actingAs($staff)->get(route('admin.requests'));
        $reqResp->assertOk()
            ->assertSee('Find a request')
            ->assertSee('All (1)')
            ->assertSee('Rafael Navarro')
            ->assertSee($req->reference_no)
            ->assertDontSee('Waiting to be checked');

        // Filtering by status and search works on /admin/requests
        $this->actingAs($staff)->get(route('admin.requests', ['status' => 'Submitted', 'search' => $req->reference_no]))
            ->assertOk()
            ->assertSee('Rafael Navarro');

        $this->actingAs($staff)->get(route('admin.requests', ['status' => 'Released']))
            ->assertOk()
            ->assertSee('No requests match this filter.');
    }

    public function test_staff_and_super_admin_forgot_password_email_code_flow(): void
    {
        Mail::fake();

        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        // Login page shows Forgot password? link and reset page rejects direct access without verifying code
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Forgot password?')
            ->assertSee(route('admin.password.request'), false);

        $this->get(route('admin.password.request'))->assertOk()->assertSee('Send verification code');
        $this->get(route('admin.password.reset.form'))->assertRedirect(route('admin.password.request'));

        // Super Admin can update staff email to a Gmail address
        $this->actingAs($admin)->post(route('admin.users.email', $staff), [
            'email' => 'Secretary138@Gmail.COM',
        ])->assertRedirect();
        $staff->refresh();
        $this->assertSame('secretary138@gmail.com', $staff->email);
        auth()->logout();
        $this->flushSession();

        // Unknown email redirects smoothly without leaking existence or sending email
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.1'])
            ->post(route('admin.password.send'), ['email' => 'nobody@gmail.com'])
            ->assertRedirect(route('admin.password.verify.form'));
        Mail::assertNothingSent();

        // Valid staff email (case-insensitive) sends 6-digit code
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.2'])
            ->post(route('admin.password.send'), ['email' => 'SECRETARY138@GMAIL.COM'])
            ->assertRedirect(route('admin.password.verify.form'));

        $sentCode = '';
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->code;
            $rendered = $mail->render();

            return $mail->hasTo('secretary138@gmail.com')
                && preg_match('/^\d{6}$/', $mail->code) === 1
                && str_contains($rendered, $mail->code);
        });
        $this->assertSame(6, strlen($sentCode));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'secretary138@gmail.com']);

        // Too many failed verification attempts invalidate token and log SecurityFlag
        for ($i = 0; $i < 5; $i++) {
            $resp = $this->withServerVariables(['REMOTE_ADDR' => '10.0.31.' . ($i + 1)])
                ->post(route('admin.password.verify'), ['code' => '000000']);
            if ($i < 4) {
                $resp->assertSessionHasErrors(['code']);
            } else {
                $resp->assertRedirect(route('admin.password.request'));
            }
        }
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'secretary138@gmail.com']);
        $this->assertDatabaseHas('security_flags', ['event_type' => 'admin_password_reset_failed']);

        // Expired token (>10 mins) is rejected
        Cache::flush();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.3'])
            ->post(route('admin.password.send'), ['email' => 'secretary138@gmail.com'])
            ->assertRedirect(route('admin.password.verify.form'));

        DB::table('password_reset_tokens')
            ->where('email', 'secretary138@gmail.com')
            ->update(['created_at' => now()->subMinutes(11)]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.4'])
            ->post(route('admin.password.verify'), ['code' => '123456'])
            ->assertRedirect(route('admin.password.request'));

        // Fresh code verification + Super Admin reset flow + login with new password
        Cache::flush();
        Mail::fake();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.5'])
            ->post(route('admin.password.send'), ['email' => 'admin@docu138.test'])
            ->assertRedirect(route('admin.password.verify.form'));

        $adminCode = '';
        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$adminCode) {
            $adminCode = $mail->code;
            return $mail->hasTo('admin@docu138.test');
        });

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.6'])
            ->post(route('admin.password.verify'), ['code' => $adminCode])
            ->assertRedirect(route('admin.password.reset.form'));

        $this->get(route('admin.password.reset.form'))
            ->assertOk()
            ->assertSee('Set a new password');

        // Mismatched confirmation rejected
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.7'])
            ->post(route('admin.password.update'), [
                'password' => 'NewSecret123!',
                'password_confirmation' => 'Mismatch123!',
            ])
            ->assertSessionHasErrors(['password']);

        // Matching password succeeds and updates login credentials
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.30.8'])
            ->post(route('admin.password.update'), [
                'password' => 'NewSecret123!',
                'password_confirmation' => 'NewSecret123!',
            ])
            ->assertRedirect(route('admin.login'));

        $this->post('/admin/login', [
            'email' => 'admin@docu138.test',
            'password' => 'dionjared11',
        ])->assertSessionHasErrors(['email']);

        $this->post('/admin/login', [
            'email' => 'admin@docu138.test',
            'password' => 'NewSecret123!',
        ])->assertRedirect(route('admin.index'));
    }

    public function test_track_page_hides_general_qr_and_admin_super_admin_redesign_has_consistent_back_buttons(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload(['first_name' => 'Marco']))
            ->assertRedirect(route('request.submitted'));
        $req = DocRequest::latest('id')->firstOrFail();

        // Track page removes General Barangay 138 QR Code and displays consistent icon back button
        $this->get(route('track'))
            ->assertOk()
            ->assertDontSee('General Barangay 138 QR Code')
            ->assertDontSee('general-qr-box', false)
            ->assertSee('class="back-icon-btn"', false)
            ->assertSee('icons/arrow-left.svg', false);

        // Staff pages render unified admin shell + consistent back button on sub-pages
        foreach ([
            route('admin.index'),
            route('admin.requests'),
            route('admin.walkin'),
            route('admin.security'),
            route('admin.2fa.setup'),
            route('admin.show', $req),
        ] as $url) {
            $resp = $this->actingAs($staff)->get($url);
            $resp->assertOk()
                ->assertSee('docu138.css?v=32', false)
                ->assertSee('class="admin-shell"', false)
                ->assertSee('id="staffClose"', false)
                ->assertSee('class="dside-mobile-footer"', false)
                ->assertDontSee('&larr; Back to requests', false);

            if ($url !== route('admin.index')) {
                $resp->assertSee('class="back-icon-btn"', false)
                    ->assertSee('icons/arrow-left.svg', false);
            }
        }

        // Super Admin pages render unified admin shell + consistent back button
        foreach ([
            route('admin.documents'),
            route('admin.users'),
            route('admin.reports'),
            route('admin.audit'),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('docu138.css?v=32', false)
                ->assertSee('class="admin-shell"', false)
                ->assertSee('id="staffClose"', false)
                ->assertSee('class="dside-mobile-footer"', false)
                ->assertSee('class="back-icon-btn"', false)
                ->assertSee('icons/arrow-left.svg', false);
        }

        // Auth pages include consistent back button
        auth()->logout();
        $this->flushSession();
        foreach ([route('admin.login'), route('admin.password.request')] as $authUrl) {
            $this->get($authUrl)
                ->assertOk()
                ->assertSee('class="back-icon-btn"', false)
                ->assertSee('icons/arrow-left.svg', false);
        }
    }

    public function test_rejected_and_released_requests_are_automatically_removed_from_active_requests_queue_but_kept_in_reports_and_audit(): void
    {
        $clearance = DocumentType::where('slug', 'barangay-clearance')->firstOrFail();
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        // 1. Active request
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.50.1'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload(['first_name' => 'ActiveResident']))
            ->assertRedirect(route('request.submitted'));
        $activeReq = DocRequest::latest('id')->firstOrFail();

        // 2. Request that will be Rejected
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.50.2'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload(['first_name' => 'RejectedResident']))
            ->assertRedirect(route('request.submitted'));
        $rejectedReq = DocRequest::latest('id')->firstOrFail();

        // 3. Request that will be Released
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.50.3'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $clearance), $this->basePayload(['first_name' => 'ReleasedResident']))
            ->assertRedirect(route('request.submitted'));
        $releasedReq = DocRequest::latest('id')->firstOrFail();

        // Reject #2 -> redirects to active queue
        $this->actingAs($staff)->post(route('admin.verify', $rejectedReq), [
            'decision' => 'reject',
            'note' => 'Incomplete residency proof.',
        ])->assertRedirect(route('admin.requests'));

        // Approve -> Generate PDF -> Release #3 -> redirects to active queue
        $this->actingAs($staff)->post(route('admin.verify', $releasedReq), [
            'decision' => 'approve',
            'proof_type' => 'Government-issued ID',
        ])->assertRedirect();
        $this->actingAs($staff)->get(route('admin.generate', $releasedReq))->assertOk();
        $this->actingAs($staff)->post(route('admin.release', $releasedReq), [
            'released_to' => 'ReleasedResident Dela Cruz',
        ])->assertRedirect(route('admin.requests'));

        // Following redirect shows confirmation notice; subsequent clean load has neither archived ref anywhere on page
        $this->actingAs($staff)->get(route('admin.requests'))
            ->assertOk()
            ->assertSee('released and removed from the active requests list.');

        // Active queue shows only the active request (All (1)), excludes Released & Rejected tabs and rows
        $listResp = $this->actingAs($staff)->get(route('admin.requests'));
        $listResp->assertOk()
            ->assertSee('All (1)')
            ->assertSee($activeReq->reference_no)
            ->assertDontSee($rejectedReq->reference_no)
            ->assertDontSee($releasedReq->reference_no)
            ->assertDontSee('status=Released', false)
            ->assertDontSee('status=Rejected', false);

        // Searching for rejected or released reference in active queue yields empty state
        $this->actingAs($staff)->get(route('admin.requests', ['search' => $rejectedReq->reference_no]))
            ->assertOk()
            ->assertSee('No requests match this filter.')
            ->assertDontSee('RejectedResident');

        $this->actingAs($staff)->get(route('admin.requests', ['search' => $releasedReq->reference_no]))
            ->assertOk()
            ->assertSee('No requests match this filter.')
            ->assertDontSee('ReleasedResident');

        // Direct detail access, Reports, Audit Log, and Resident QR Tracking still preserve both archived records
        $this->actingAs($staff)->get(route('admin.show', $rejectedReq))->assertOk()->assertSee('Rejected');
        $this->actingAs($staff)->get(route('admin.show', $releasedReq))->assertOk()->assertSee('Released');

        $this->actingAs($admin)->get(route('admin.reports'))->assertOk()->assertSee('Document Requests Report');
        $this->actingAs($admin)->get(route('admin.audit'))
            ->assertOk()
            ->assertSee($rejectedReq->reference_no)
            ->assertSee($releasedReq->reference_no);

        auth()->logout();
        $this->flushSession();
        $this->get(route('track.qr', $rejectedReq->qr_token))->assertOk()->assertSee('status-rejected', false);
        $this->get(route('track.qr', $releasedReq->qr_token))->assertOk()->assertSee('status-released', false);
    }

    private function extractPdfText(string $pdfBytes): string
    {
        $out = '';
        if (preg_match_all('/\/Filter\s+\/FlateDecode\s+\/Length\s+(\d+)>>\r?\nstream\r?\n/s', $pdfBytes, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $i => $match) {
                $len = (int) $m[1][$i][0];
                $start = $match[1] + strlen($match[0]);
                $decoded = @gzuncompress(substr($pdfBytes, $start, $len));
                if ($decoded !== false) {
                    $out .= "\n" . $decoded;
                }
            }
        }

        return $out;
    }

    public function test_language_switcher_toggles_between_pure_tagalog_and_pure_english(): void
    {
        // Default is natural conversational Tagalog
        $this->get('/')
            ->assertOk()
            ->assertSee('Barangay 138, Balut, Tondo, Manila')
            ->assertSee('Mag-request ng Dokumento')
            ->assertSee('Tatlong simpleng steps lang!')
            ->assertDontSee('Direksyong elektroniko');

        // Switch to pure English
        $this->from('/')->get(route('lang.switch', 'en'))->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('Request a Document')
            ->assertSee('Three Simple Steps to Get Started')
            ->assertSee('Track Request')
            ->assertSee('Barangay 138, Balut, Tondo, Manila')
            ->assertDontSee('Mag-request ng Dokumento');

        $this->get(route('request.index'))
            ->assertOk()
            ->assertSee('Select this document')
            ->assertSee('Choose a document to begin')
            ->assertDontSee('Piliin ang dokumentong ito');

        // Switch back to Tagalog
        $this->from('/request')->get(route('lang.switch', 'tl'))->assertRedirect('/request');
        $this->get(route('request.index'))
            ->assertOk()
            ->assertSee('Piliin ang dokumentong ito')
            ->assertSee('Sigurado ka na ba sa napili mo?');
    }

    public function test_generated_pdf_synchronizes_reference_number_and_admin_history_is_below_time_frame(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();
        $jobSeeker = DocumentType::where('slug', 'first-time-job-seeker')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $jobSeeker), $this->basePayload([
                'first_name' => 'Gabriel',
                'last_name' => 'Ramos',
                'birthdate' => '2001-04-12',
                'years_of_residency' => 6,
                'oath_accepted' => '1',
                'purpose' => '',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();

        // Admin request detail layout: Request History & Audit Trail directly beneath Request Time Frame and above details & Staff Validation
        $showHtml = $this->actingAs($staff)->get(route('admin.show', $req))->assertOk()->getContent();
        $posTimeFrame = strpos($showHtml, 'Request Time Frame');
        $posHistory = strpos($showHtml, 'Request History &amp; Audit Trail');
        $posDetails = strpos($showHtml, 'class="admin-detail-grid"');
        $posActions = strpos($showHtml, 'Staff Validation &amp; Actions');

        $this->assertNotFalse($posTimeFrame);
        $this->assertNotFalse($posHistory);
        $this->assertNotFalse($posDetails);
        $this->assertNotFalse($posActions);
        $this->assertLessThan($posHistory, $posTimeFrame);
        $this->assertLessThan($posDetails, $posHistory);
        $this->assertLessThan($posActions, $posHistory);

        // Approve and generate PDF -> check synchronized Reference Number inside PDF streams
        $this->actingAs($staff)->post(route('admin.verify', $req), [
            'decision' => 'approve',
            'proof_type' => 'Government-issued ID',
        ])->assertRedirect();

        $pdfResp = $this->actingAs($staff)->get(route('admin.generate', $req))->assertOk();
        $pdfText = $this->extractPdfText($pdfResp->getContent());

        $this->assertStringContainsString('Ref. No.: ' . $req->reference_no, $pdfText);
        $this->assertStringContainsString('iAppsTondo-MIS | Barangay 138, Balut, Tondo, Manila', $pdfText);
    }

    public function test_client_satisfaction_popup_saves_document_name_as_rater_and_displays_in_reports(): void
    {
        $indigency = DocumentType::where('slug', 'barangay-indigency')->firstOrFail();
        $admin = User::where('email', 'admin@docu138.test')->firstOrFail();

        $this->withSession($this->validCaptchaSession())
            ->post(route('request.store', $indigency), $this->basePayload([
                'first_name' => 'Clarissa',
                'last_name' => 'Bautista',
                'purpose' => 'Medical assistance',
            ]))
            ->assertRedirect(route('request.submitted'));

        $req = DocRequest::latest('id')->firstOrFail();

        // Confirmation page renders satisfaction modal with auto-open and document name as rater label
        $this->get(route('request.submitted'))
            ->assertOk()
            ->assertSee('id="satisfactionModal"', false)
            ->assertSee('data-auto-open="1"', false)
            ->assertSee('Barangay Indigency');

        // XSS comment rejected
        $this->postJson(route('satisfaction.store'), [
            'doc_request_id' => $req->id,
            'rating' => 5,
            'comment' => '<script>alert(1)</script>',
        ])->assertStatus(422);

        // Valid rating succeeds and stores requested document name as rater identifier
        $this->postJson(route('satisfaction.store'), [
            'doc_request_id' => $req->id,
            'rating' => 5,
            'comment' => 'Mabilis at maayos ang proseso.',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('client_satisfactions', [
            'doc_request_id' => $req->id,
            'document_name' => 'Barangay Indigency',
            'rating' => 5,
        ]);

        // Visible in Super Admin Reports
        $this->actingAs($admin)->get(route('admin.reports'))
            ->assertOk()
            ->assertSee('Client Satisfaction Ratings')
            ->assertSee('Rater (Document Requested)')
            ->assertSee('Barangay Indigency')
            ->assertSee('Mabilis at maayos ang proseso.');
    }

    public function test_staff_google_sign_in_flow_and_unauthorized_flagging(): void
    {
        $staff = User::where('email', 'staff@docu138.test')->firstOrFail();

        // Login page includes Google Sign-In option
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Sign in with Google')
            ->assertSee(route('admin.google.redirect'), false);

        // When unconfigured, redirects back cleanly with informative message
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);
        $this->get(route('admin.google.redirect'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email']);

        // Configure Google OAuth credentials and mock Google endpoints
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'http://localhost/admin/auth/google/callback',
        ]);

        $redirect = $this->get(route('admin.google.redirect'));
        $redirect->assertRedirect();
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $state = (string) session('google_oauth_state');
        $this->assertNotEmpty($state);

        // Mock Google token + userinfo sequentially (1st: unauthorized intruder, 2nd: active staff)
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::sequence()
                ->push(['access_token' => 'fake-token-1'], 200)
                ->push(['access_token' => 'fake-token-2'], 200),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::sequence()
                ->push(['email' => 'intruder@gmail.com', 'email_verified' => true], 200)
                ->push(['email' => $staff->email, 'email_verified' => true], 200),
        ]);

        // Unauthorized email is blocked and logged in security_flags
        $this->get(route('admin.google.callback', ['state' => $state, 'code' => 'auth-code-1']))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
        $this->assertDatabaseHas('security_flags', ['event_type' => 'admin_google_unauthorized']);

        // Registered active staff email signs in cleanly
        $this->get(route('admin.google.redirect'));
        $state2 = (string) session('google_oauth_state');

        $this->get(route('admin.google.callback', ['state' => $state2, 'code' => 'auth-code-2']))
            ->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_additional_strict_validations_and_idempotent_demo_data_seeder(): void
    {
        $closure = DocumentType::where('slug', 'business-closure')->firstOrFail();
        $jobSeeker = DocumentType::where('slug', 'first-time-job-seeker')->firstOrFail();
        $building = DocumentType::where('slug', 'building-permit')->firstOrFail();

        // Future business closure date rejected
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.60.1'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $closure), $this->basePayload([
                'business_name' => 'Tondo Store',
                'business_address' => '100 Nepa St., Barangay 138',
                'closure_date' => now()->addDays(10)->toDateString(),
            ]))
            ->assertSessionHasErrors(['closure_date']);

        // Years of residency exceeding age rejected
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.60.2'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $jobSeeker), $this->basePayload([
                'birthdate' => now()->subYears(20)->toDateString(),
                'years_of_residency' => 25,
                'oath_accepted' => '1',
                'purpose' => '',
            ]))
            ->assertSessionHasErrors(['years_of_residency']);

        // Leading special character on building_description & purpose rejected
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.60.3'])
            ->withSession($this->validCaptchaSession())
            ->post(route('request.store', $building), $this->basePayload([
                'building_description' => '(3) Three storey building',
                'building_location' => '100 Nepa St., Barangay 138',
                'purpose' => '-Permit application',
            ]))
            ->assertSessionHasErrors(['building_description', 'purpose']);

        // Invalid reference format on track rejected strictly
        $this->post(route('track.show'), [
            'reference_no' => 'INVALID-REF',
            'pin' => '123456',
        ])->assertSessionHasErrors(['reference_no']);

        // DemoDataSeeder creates 50 demo requests across all 8 statuses + security flags + satisfaction ratings (idempotent)
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $demoRequests = DocRequest::where('reference_no', 'like', 'B138-261215-DM%')->get();
        $this->assertCount(50, $demoRequests);

        foreach (DocRequest::STATUSES as $status) {
            $this->assertGreaterThanOrEqual(6, $demoRequests->where('status', $status)->count(), "Expected >= 6 demo requests in status {$status}");
        }

        $this->assertGreaterThanOrEqual(12, SecurityFlag::count());
        $this->assertGreaterThanOrEqual(10, ClientSatisfaction::count());
    }
}
