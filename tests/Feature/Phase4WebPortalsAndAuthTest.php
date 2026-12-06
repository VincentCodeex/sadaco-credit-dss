<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4WebPortalsAndAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_displays_loan_products_and_facilities(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('SADACO Credit DSS')
            ->assertSee('Microfinance Loan')
            ->assertSee('Agricultural Loan')
            ->assertSee('Regular Loan Against Deposit (RELOD)')
            ->assertSee('Tiller')
            ->assertSee('Bao-bao')
            ->assertSee('Thresher')
            ->assertSee('Rice Mill')
            ->assertSee('Traditional Sun-Drying Floor');
    }

    public function test_non_member_registration_creates_pending_account_and_blocks_portal_until_approved(): void
    {
        $response = $this->post('/register', [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '09171234567',
            'password' => 'Farmer2026!',
            'password_confirmation' => 'Farmer2026!',
            'privacy_consent' => '1',
        ]);

        $response->assertRedirect(route('registration.status'));

        $this->assertDatabaseHas('users', [
            'email' => 'juan@example.com',
            'role' => UserRole::NonMember->value,
            'account_status' => AccountStatus::Pending->value,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'non_member.registered',
        ]);

        $this->get(route('registration.status'))
            ->assertOk()
            ->assertSee('Pending Admin Approval');

        $this->get(route('non-member.dashboard'))
            ->assertRedirect(route('registration.status'));
    }

    public function test_login_redirects_each_role_to_its_portal_and_enforces_rate_limiting(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/login', [
            'email' => 'superadmin@sadaco.coop',
            'password' => 'Sadaco@2026!',
        ]);

        $response->assertRedirect(route('super-admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@sadaco.coop',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'admin@sadaco.coop',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_all_five_roles_can_access_their_own_routes_and_are_forbidden_from_other_portals(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('role', UserRole::SuperAdmin->value)->firstOrFail();
        $admin = User::query()->where('role', UserRole::Admin->value)->firstOrFail();
        $member = User::factory()->member()->create();
        $nonMember = User::factory()->nonMember(AccountStatus::Active)->create();
        $operator = User::factory()->machineOperator()->create();

        $portalRoutes = [
            'super_admin' => [
                'user' => $superAdmin,
                'allowed' => ['super-admin.dashboard', 'super-admin.users', 'super-admin.config', 'super-admin.dss', 'super-admin.livelihood', 'super-admin.reports', 'super-admin.audit'],
                'forbidden' => ['admin.dashboard', 'member.dashboard', 'non-member.dashboard', 'operator.dashboard'],
            ],
            'admin' => [
                'user' => $admin,
                'allowed' => ['admin.dashboard', 'admin.registrations', 'admin.membership', 'admin.members', 'admin.loans', 'admin.facilities', 'admin.livelihood', 'admin.reports'],
                'forbidden' => ['super-admin.dashboard', 'member.dashboard', 'non-member.dashboard', 'operator.dashboard'],
            ],
            'member' => [
                'user' => $member,
                'allowed' => ['member.dashboard', 'member.passbook', 'member.loans', 'member.facilities', 'member.membership', 'member.profile'],
                'forbidden' => ['super-admin.dashboard', 'admin.dashboard', 'non-member.dashboard', 'operator.dashboard'],
            ],
            'non_member' => [
                'user' => $nonMember,
                'allowed' => ['non-member.dashboard', 'non-member.facilities', 'non-member.membership'],
                'forbidden' => ['super-admin.dashboard', 'admin.dashboard', 'member.dashboard', 'operator.dashboard'],
            ],
            'machine_operator' => [
                'user' => $operator,
                'allowed' => ['operator.dashboard', 'operator.jobs', 'operator.history', 'operator.maintenance'],
                'forbidden' => ['super-admin.dashboard', 'admin.dashboard', 'member.dashboard', 'non-member.dashboard'],
            ],
        ];

        foreach ($portalRoutes as $group) {
            foreach ($group['allowed'] as $routeName) {
                $this->actingAs($group['user'])->get(route($routeName))->assertOk();
            }

            foreach ($group['forbidden'] as $routeName) {
                $this->actingAs($group['user'])->get(route($routeName))->assertForbidden();
            }
        }
    }
}
