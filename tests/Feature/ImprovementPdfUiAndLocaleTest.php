<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\MembershipApplicationStatus;
use App\Enums\UserRole;
use App\Models\MembershipApplication;
use App\Models\User;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImprovementPdfUiAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_and_registration_include_password_visibility_toggles_and_language_switcher(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('Bisaya')
            ->assertSee('Filipino')
            ->assertSee('Tagalog');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false)
            ->assertSee('Bisaya')
            ->assertSee('Filipino')
            ->assertSee('Tagalog');
    }

    public function test_non_member_facilities_clarifies_slot_ratios_and_shows_form_labels(): void
    {
        $this->seed(FacilitySeeder::class);

        $nonMember = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);

        $this->actingAs($nonMember)
            ->get(route('non-member.facilities'))
            ->assertOk()
            ->assertSee('remaining available slots out of total daily capacity')
            ->assertSee('Select Facility / Equipment')
            ->assertSee('Preferred Schedule Date')
            ->assertSee('Farm / Operating Location')
            ->assertSee('Estimated Quantity (Trips / Sacks / Hectares)');
    }

    public function test_non_member_membership_shows_required_documents_checklist_and_upload_buttons(): void
    {
        $this->seed(SystemSettingsSeeder::class);

        $nonMember = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);

        // Before submitting an application: shows initial form with 4 individual document boxes
        $this->actingAs($nonMember)
            ->get(route('non-member.membership'))
            ->assertOk()
            ->assertSee('Required Supporting Documents')
            ->assertSee('Valid Government ID')
            ->assertSee('Barangay Clearance')
            ->assertSee('2x2 ID Photo')
            ->assertSee('Signed Subscription Agreement')
            ->assertSee('Attach File')
            ->assertDontSee("(f.name).join(', ')", false);

        // After submitting an application: hides duplicate form & shows per-document upload status
        MembershipApplication::query()->create([
            'user_id' => $nonMember->id,
            'application_no' => 'MEM-2026-TEST01',
            'status' => MembershipApplicationStatus::Submitted,
        ]);

        $this->actingAs($nonMember)
            ->get(route('non-member.membership'))
            ->assertOk()
            ->assertSee('MEM-2026-TEST01')
            ->assertSee('Attach File')
            ->assertSee('Upload Document');
    }

    public function test_language_switcher_translates_interface_to_bisaya_filipino_and_tagalog(): void
    {
        $this->seed(FacilitySeeder::class);
        $this->seed(SystemSettingsSeeder::class);

        $nonMember = User::factory()->create([
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Active,
        ]);

        // Bisaya (ceb)
        $this->get(route('locale.set', ['locale' => 'ceb']))->assertRedirect();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sulod sa Portal')
            ->assertSee('Magparehistro');

        $this->actingAs($nonMember)
            ->get(route('non-member.facilities'))
            ->assertOk()
            ->assertSee('Pag-reserba og Pasilidad')
            ->assertSee('Pilia ang Pasilidad / Makinarya');

        // Filipino (fil)
        $this->get(route('locale.set', ['locale' => 'fil']))->assertRedirect();
        $this->actingAs($nonMember)
            ->get(route('non-member.membership'))
            ->assertOk()
            ->assertSee('Mga Kinakailangang Dokumento')
            ->assertSee('Maglakip ng File');

        // Tagalog (tl)
        $this->get(route('locale.set', ['locale' => 'tl']))->assertRedirect();
        $this->actingAs($nonMember)
            ->get(route('non-member.facilities'))
            ->assertOk()
            ->assertSee('Mag-book ng Pasilidad')
            ->assertSee('Piliin ang Pasilidad o Makinarya');

        // Reset back to English (en)
        $this->get(route('locale.set', ['locale' => 'en']))->assertRedirect();
        $this->actingAs($nonMember)
            ->get(route('non-member.facilities'))
            ->assertOk()
            ->assertSee('Book a Facility');
    }
}
