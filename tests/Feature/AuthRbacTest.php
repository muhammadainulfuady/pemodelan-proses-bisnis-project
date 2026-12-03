<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\FreshSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FreshSeeder::class);
    }

    public function test_each_role_can_login_and_redirect_to_its_dashboard(): void
    {
        $roleRoutes = [
            'mahasiswa@utm.ac.id' => route('mahasiswa.dashboard'),
            'dpa.tif@utm.ac.id' => route('akademik.dashboard'),
            'kaprodi.tif@utm.ac.id' => route('akademik.dashboard'),
            'dekan.ft@utm.ac.id' => route('akademik.dashboard'),
            'bakk@utm.ac.id' => route('bakk.dashboard'),
            'admin@utm.ac.id' => route('admin.dashboard'),
        ];

        foreach ($roleRoutes as $email => $expectedUrl) {
            $response = $this->post(route('login.submit'), [
                'email' => $email,
                'password' => 'password',
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->get(route('dashboard'))->assertRedirect($expectedUrl);
            $this->get($expectedUrl)->assertStatus(200);

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $response = $this->post(route('login.submit'), [
            'email' => 'mahasiswa@utm.ac.id',
            'password' => 'salah-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_middleware_enforces_rbac_boundaries(): void
    {
        $mahasiswa = User::where('email', 'mahasiswa@utm.ac.id')->firstOrFail();
        $dpa = User::where('email', 'dpa.tif@utm.ac.id')->firstOrFail();
        $bakk = User::where('email', 'bakk@utm.ac.id')->firstOrFail();

        $this->actingAs($mahasiswa)->get(route('akademik.dashboard'))->assertStatus(403);
        $this->actingAs($mahasiswa)->get(route('bakk.dashboard'))->assertStatus(403);
        $this->actingAs($mahasiswa)->get(route('admin.dashboard'))->assertStatus(403);

        $this->actingAs($dpa)->get(route('mahasiswa.dashboard'))->assertStatus(403);
        $this->actingAs($dpa)->get(route('bakk.dashboard'))->assertStatus(403);
        $this->actingAs($dpa)->get(route('admin.dashboard'))->assertStatus(403);

        $this->actingAs($bakk)->get(route('admin.dashboard'))->assertStatus(403);
    }

    public function test_one_click_role_switcher_switches_authenticated_session(): void
    {
        $mahasiswa = User::where('email', 'mahasiswa@utm.ac.id')->firstOrFail();
        $dpa = User::where('email', 'dpa.tif@utm.ac.id')->firstOrFail();

        $this->post(route('switch-role', $mahasiswa))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($mahasiswa);

        $this->post(route('switch-role', $dpa))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($dpa);
    }
}
