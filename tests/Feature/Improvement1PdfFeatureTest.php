<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\MemberProfile;
use App\Models\MembershipApplication;
use App\Models\MembershipDocument;
use App\Models\User;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\LoanProductSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Improvement1PdfFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_and_register_provide_separate_member_and_non_member_registration_options(): void
    {
        $this->seed(LoanProductSeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Register as Member')
            ->assertSee('Register as Non-Member')
            ->assertSee('How to Get Started');

        $this->get(route('register', ['type' => 'member']))
            ->assertOk()
            ->assertSee('Member Account')
            ->assertSee('Non-Member Account');

        // Direct Member Registration -> creates pending Member account
        $this->post(route('register.store'), [
            'account_type' => 'member',
            'name' => 'Pedro Farmer',
            'email' => 'pedro.member@example.com',
            'phone' => '09171234567',
            'password' => 'Sadaco1234',
            'password_confirmation' => 'Sadaco1234',
            'privacy_consent' => '1',
        ])->assertRedirect(route('registration.status'));

        $memberUser = User::query()->where('email', 'pedro.member@example.com')->firstOrFail();
        $this->assertSame(UserRole::Member, $memberUser->role);
        $this->assertSame(AccountStatus::Pending, $memberUser->account_status);

        // Admin approves Member registration -> activates account AND creates MemberProfile
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.registrations'))
            ->assertOk()
            ->assertSee('Pedro Farmer')
            ->assertSee('Member');

        $this->actingAs($admin)
            ->post(route('admin.registrations.approve', $memberUser))
            ->assertRedirect();

        $this->assertSame(AccountStatus::Active, $memberUser->fresh()->account_status);
        $this->assertTrue(MemberProfile::query()->where('user_id', $memberUser->id)->exists());
    }

    public function test_membership_supports_individual_document_boxes_prevents_duplicates_and_shows_admin_steps(): void
    {
        Storage::fake('local');
        $this->seed(SystemSettingsSeeder::class);

        $nonMember = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'account_status' => AccountStatus::Active,
        ]);

        // Progress tracker & 4 individual boxes render cleanly without broken inline JS text
        $this->actingAs($nonMember)
            ->get(route('non-member.membership'))
            ->assertOk()
            ->assertSee('Fill Out Details')
            ->assertSee('Upload Documents')
            ->assertSee('Attend PMES')
            ->assertSee('Pay at Office')
            ->assertSee('document_files[valid_government_id]', false)
            ->assertSee('document_files[barangay_clearance]', false)
            ->assertSee('document_files[id_photo_2x2]', false)
            ->assertSee('document_files[signed_subscription_agreement]', false)
            ->assertDontSee('(f.name).join', false)
            ->assertDontSee('onchange="', false);

        // First submission with per-document uploads succeeds
        $payload = [
            'birth_date' => '1965-04-12',
            'gender' => 'Male',
            'civil_status' => 'Married',
            'address' => 'Purok 5',
            'barangay' => 'San Agustin, Digos City',
            'occupation' => 'Rice Farmer',
            'land_tenure' => 'owned',
            'farm_size_ha' => 2.5,
            'monthly_income' => 18000,
            'document_files' => [
                'valid_government_id' => UploadedFile::fake()->create('gov-id.pdf', 120, 'application/pdf'),
                'barangay_clearance' => UploadedFile::fake()->create('brgy.pdf', 120, 'application/pdf'),
            ],
        ];

        $this->actingAs($nonMember)
            ->post(route('non-member.membership.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(1, MembershipApplication::query()->where('user_id', $nonMember->id)->count());
        $this->assertSame(2, MembershipDocument::query()->count());

        // Second submission MUST be blocked as duplicate
        $this->actingAs($nonMember)
            ->post(route('non-member.membership.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, MembershipApplication::query()->where('user_id', $nonMember->id)->count());

        // Admin Membership & PMES shows clear numbered steps, visible payment labels, and View Document buttons
        $this->actingAs($admin)
            ->get(route('admin.membership'))
            ->assertOk()
            ->assertSee('Step 1: Inspect Uploaded Documents')
            ->assertSee('View Document')
            ->assertSee('Step 2: PMES Seminar')
            ->assertSee('Step 3: Verify Office Payments')
            ->assertSee('Membership Fee')
            ->assertSee('Initial Share Capital')
            ->assertSee('Official Receipt (OR No.)')
            ->assertSee('Step 4: Final Approval');
    }
}
