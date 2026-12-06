<?php

namespace Tests\Feature;

use App\Enums\LoanApplicationStatus;
use App\Enums\LoanStatus;
use App\Enums\RiskLevel;
use App\Enums\UserRole;
use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanProduct;
use App\Models\LoanRepaymentSchedule;
use App\Models\LoanRiskAssessment;
use App\Models\ShapFeedback;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionBEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_super_admin_can_export_all_six_reports_in_csv_and_pdf(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();

        foreach (['membership', 'loans', 'savings', 'repayments', 'facilities', 'financial'] as $type) {
            $this->actingAs($admin)
                ->get(route('admin.reports.export', ['type' => $type, 'format' => 'csv']))
                ->assertOk()
                ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

            $this->actingAs($superAdmin)
                ->get(route('super-admin.reports.export', ['type' => $type, 'format' => 'pdf']))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }

        $this->actingAs($member)
            ->get(route('admin.reports.export', ['type' => 'financial', 'format' => 'csv']))
            ->assertForbidden();
    }

    public function test_due_loans_artisan_command_flags_overdue_and_sends_deduplicated_reminders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $member = User::factory()->member()->create();
        $product = LoanProduct::query()->where('code', 'agricultural')->firstOrFail();

        $app = LoanApplication::query()->create([
            'application_no' => 'LNAPP-CMD-01',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 10000,
            'term_months' => 4,
            'loan_purpose' => 'Seeds',
            'status' => LoanApplicationStatus::Disbursed,
        ]);

        $loan = Loan::query()->create([
            'loan_no' => 'LN-CMD-01',
            'loan_application_id' => $app->id,
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 10000,
            'interest_rate' => 1.5,
            'term_months' => 4,
            'total_interest' => 375,
            'total_deductions' => 800,
            'net_proceeds' => 9200,
            'total_payable' => 10375,
            'outstanding_balance' => 10375,
            'loan_cycle_number' => 1,
            'status' => LoanStatus::Active,
        ]);

        $overdueSched = LoanRepaymentSchedule::query()->create([
            'loan_id' => $loan->id,
            'installment_no' => 1,
            'due_date' => now()->subDays(2)->toDateString(),
            'principal_due' => 2500,
            'interest_due' => 150,
            'total_due' => 2650,
            'status' => 'upcoming',
        ]);

        LoanRepaymentSchedule::query()->create([
            'loan_id' => $loan->id,
            'installment_no' => 2,
            'due_date' => now()->addDays(2)->toDateString(),
            'principal_due' => 2500,
            'interest_due' => 112.5,
            'total_due' => 2612.5,
            'status' => 'upcoming',
        ]);

        $this->artisan('sadaco:check-due-loans')->assertExitCode(0);

        $this->assertSame('overdue', $overdueSched->fresh()->status);
        $this->assertSame(LoanStatus::Overdue, $loan->fresh()->status);
        $this->assertSame(2, $member->notifications()->count());

        // Second run same day must not send duplicate upcoming reminder
        $this->artisan('sadaco:check-due-loans')->assertExitCode(0);
        $this->assertSame(2, $member->notifications()->count());
    }

    public function test_shap_feedback_loan_disclosure_pdf_and_availability_grid_work_with_rbac(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        $otherMember = User::factory()->member()->create();
        $product = LoanProduct::query()->where('code', 'microfinance')->firstOrFail();

        $app = LoanApplication::query()->create([
            'application_no' => 'LNAPP-FB-01',
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'requested_amount' => 8000,
            'term_months' => 6,
            'loan_purpose' => 'Livelihood',
            'status' => LoanApplicationStatus::Assessed,
        ]);

        $assessment = LoanRiskAssessment::query()->create([
            'loan_application_id' => $app->id,
            'input_features_json' => ['cbu_balance' => 5000],
            'default_probability' => 0.21,
            'risk_level' => RiskLevel::Low,
            'recommended_loan_limit' => 15000,
            'shap_base_value' => -0.3,
            'shap_values_json' => [['feature' => 'cbu_balance', 'label' => 'CBU', 'raw_value' => 5000, 'shap_value' => -0.4, 'abs_shap' => 0.4, 'direction' => 'decreases_risk']],
            'requested_by' => $admin->id,
            'assessed_at' => now(),
        ]);

        // Member cannot submit staff SHAP feedback
        $this->actingAs($member)->post(route('dss.feedback.store', $assessment), [
            'clarity_rating' => 5,
            'usefulness_rating' => 5,
        ])->assertForbidden();

        // Admin submits SHAP clarity & usefulness rating (Objective 8.4)
        $this->actingAs($admin)->post(route('dss.feedback.store', $assessment), [
            'clarity_rating' => 5,
            'usefulness_rating' => 4,
            'comments' => 'Very clear breakdown of CBU vs requested loan amount.',
        ])->assertRedirect();

        $this->assertDatabaseHas('shap_feedbacks', [
            'loan_risk_assessment_id' => $assessment->id,
            'clarity_rating' => 5,
            'usefulness_rating' => 4,
        ]);
        $this->assertSame(1, ShapFeedback::query()->count());

        // Super Admin DSS page displays the Objective 8.4 feedback summary
        $this->actingAs($superAdmin)->get(route('super-admin.dss'))
            ->assertOk()
            ->assertSee('SHAP Explanation Feedback Summary (Objective 8.4)')
            ->assertSee('Very clear breakdown of CBU vs requested loan amount.');

        // Loan Disclosure Statement PDF authorization & rendering
        $loan = Loan::query()->create([
            'loan_no' => 'LN-DISC-01',
            'loan_application_id' => $app->id,
            'user_id' => $member->id,
            'loan_product_id' => $product->id,
            'principal_amount' => 8000,
            'interest_rate' => 2.0,
            'term_months' => 6,
            'total_interest' => 560,
            'total_deductions' => 640,
            'net_proceeds' => 7360,
            'total_payable' => 8560,
            'outstanding_balance' => 8560,
            'loan_cycle_number' => 1,
            'status' => LoanStatus::Active,
        ]);

        $this->actingAs($otherMember)->get(route('files.loan-disclosure', $loan))->assertForbidden();
        $this->actingAs($member)->get(route('files.loan-disclosure', $loan))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)->get(route('files.loan-disclosure', $loan))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Facility availability grid & Member loan preview calculator render cleanly
        $this->actingAs($member)->get(route('member.facilities'))->assertOk()->assertSee('14-Day Facility Availability Schedule');
        $this->actingAs($member)->get(route('member.loans'))->assertOk()->assertSee('Est. Net Proceeds');
    }
}
