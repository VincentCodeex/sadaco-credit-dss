<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\FacilityBookingStatus;
use App\Enums\JobOrderStatus;
use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Models\DemandLetter;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanCommitment;
use App\Models\LoanDocument;
use App\Models\LoanProduct;
use App\Models\MembershipApplication;
use App\Models\OperatorJobOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase8And9SecurityQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_and_api_responses(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/login', '/api/v1/health'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_registration_requires_ra_10173_privacy_consent(): void
    {
        $this->post('/register', [
            'name' => 'No Consent User',
            'email' => 'noconsent@example.com',
            'phone' => '09170001111',
            'password' => 'Farmer2026!',
            'password_confirmation' => 'Farmer2026!',
        ])->assertSessionHasErrors('privacy_consent');

        $this->assertDatabaseMissing('users', ['email' => 'noconsent@example.com']);
    }

    public function test_horizontal_privilege_escalation_idor_is_blocked_across_files_jobs_and_applications(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $memberA = User::factory()->member()->create();
        $memberB = User::factory()->member()->create();
        $nonMemberA = User::factory()->nonMember(AccountStatus::Active)->create();
        $nonMemberB = User::factory()->nonMember(AccountStatus::Active)->create();
        $operatorA = User::factory()->machineOperator()->create();
        $operatorB = User::factory()->machineOperator()->create();
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();
        $tiller = Facility::query()->where('code', 'tiller')->firstOrFail();

        // Loan private files owned by Member A
        $loanApp = LoanApplication::query()->create([
            'application_no' => 'LNAPP-SEC-01',
            'user_id' => $memberA->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 10000,
            'term_months' => 6,
            'loan_purpose' => 'Inputs',
            'status' => LoanApplicationStatus::Submitted,
        ]);

        Storage::disk('local')->put('loans/sec/id.pdf', '%PDF-1.4 mock');
        Storage::disk('local')->put('loans/sec/commit.pdf', '%PDF-1.4 mock');
        Storage::disk('local')->put('demand-letters/DL-SEC-1.pdf', '%PDF-1.4 mock');

        $loanDoc = LoanDocument::query()->create([
            'loan_application_id' => $loanApp->id,
            'document_type' => 'valid_id',
            'file_path' => 'loans/sec/id.pdf',
            'original_name' => 'id.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
        ]);

        $commitment = LoanCommitment::query()->create([
            'loan_application_id' => $loanApp->id,
            'file_path' => 'loans/sec/commit.pdf',
            'original_name' => 'commit.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $loan = Loan::query()->create([
            'loan_no' => 'LN-SEC-01',
            'loan_application_id' => $loanApp->id,
            'user_id' => $memberA->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 10000,
            'interest_rate' => 2.0,
            'term_months' => 6,
            'total_interest' => 700,
            'total_deductions' => 800,
            'net_proceeds' => 9200,
            'total_payable' => 10700,
            'outstanding_balance' => 10700,
            'loan_cycle_number' => 1,
            'status' => LoanStatus::Overdue,
        ]);

        $demandLetter = DemandLetter::query()->create([
            'loan_id' => $loan->id,
            'letter_level' => '1st',
            'reference_no' => 'DL-SEC-1',
            'overdue_amount' => 2000,
            'generated_at' => now(),
            'pdf_path' => 'demand-letters/DL-SEC-1.pdf',
        ]);

        // Member B cannot download Member A's private documents
        $this->actingAs($memberB)->get(route('files.loan-document', $loanDoc))->assertForbidden();
        $this->actingAs($memberB)->get(route('files.loan-commitment', $commitment))->assertForbidden();
        $this->actingAs($memberB)->get(route('files.demand-letter', $demandLetter))->assertForbidden();

        // Member A can access their own private documents
        $this->actingAs($memberA)->get(route('files.loan-document', $loanDoc))->assertOk();
        $this->actingAs($memberA)->get(route('files.demand-letter', $demandLetter))->assertOk();

        // Non-Member B cannot upload documents onto Non-Member A's membership application
        $memAppA = MembershipApplication::query()->create([
            'user_id' => $nonMemberA->id,
            'application_no' => 'MEM-SEC-01',
            'status' => MembershipApplicationStatus::Incomplete,
        ]);

        $this->actingAs($nonMemberB)->post(route('non-member.membership.documents.store', $memAppA), [
            'document_type' => 'valid_government_id',
            'document' => UploadedFile::fake()->create('fake.pdf', 50, 'application/pdf'),
        ])->assertForbidden();

        // Operator B cannot mutate Operator A's assigned job order
        $booking = FacilityBooking::query()->create([
            'booking_no' => 'FAC-SEC-01',
            'facility_id' => $tiller->id,
            'user_id' => $memberA->id,
            'booker_type' => UserRole::Member->value,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'operating_location' => 'San Agustin',
            'estimated_quantity' => 1,
            'rate_applied' => 2500,
            'computed_fee' => 2500,
            'status' => FacilityBookingStatus::Assigned,
            'payment_status' => 'unpaid',
        ]);

        $jobOrderA = OperatorJobOrder::query()->create([
            'facility_booking_id' => $booking->id,
            'operator_id' => $operatorA->id,
            'facility_id' => $tiller->id,
            'assigned_at' => now(),
            'status' => JobOrderStatus::Scheduled,
        ]);

        $this->actingAs($operatorB)->patch(route('operator.jobs.status', $jobOrderA), [
            'status' => JobOrderStatus::Completed->value,
        ])->assertForbidden();

        $this->actingAs($operatorB)->post(route('operator.jobs.outputs', $jobOrderA), [
            'output_metric' => 'hectares_tilled',
            'quantity' => 1.5,
        ])->assertForbidden();
    }

    public function test_malicious_file_uploads_are_rejected_and_sql_injection_inputs_are_safe(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        // Reject executable/script uploads (.php)
        $this->actingAs($member)->post(route('member.loans.store'), [
            'loan_product_id' => $product->id,
            'requested_amount' => 5000,
            'term_months' => 6,
            'loan_purpose' => 'Working capital',
            'documents' => [UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php')],
        ])->assertSessionHasErrors('documents.0');

        // SQL injection attempt in search queries must not error or expose unintended rows
        $sqli = "' OR '1'='1'; DROP TABLE users; --";

        $this->actingAs($superAdmin)->get(route('super-admin.users', ['q' => $sqli]))->assertOk();
        $this->actingAs($superAdmin)->get(route('super-admin.audit', ['action' => $sqli]))->assertOk();
        $this->actingAs($admin)->get(route('admin.members', ['q' => $sqli]))->assertOk();

        $this->assertDatabaseHas('users', ['email' => 'superadmin@sadaco.coop']);
    }
}
