<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationPoliciesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email, string $role): User
    {
        $user = User::create([
            'nombre' => 'Persona',
            'apellido' => 'Prueba',
            'cedula' => 'V-'.str_pad((string) (User::count() + 1), 8, '0', STR_PAD_LEFT),
            'email' => $email,
            'password' => 'Password123!',
        ]);
        $user->assignRole($role);

        return $user->fresh();
    }

    public function test_campaign_policy_limits_mutations_to_staff_and_public_view_to_citizens(): void
    {
        $citizen = $this->user('citizen@example.test', 'ciudadano');
        $director = $this->user('director@example.test', 'director');
        $campaign = new Campaign(['estado' => 'publicada']);
        $draft = new Campaign(['estado' => 'borrador']);

        $this->assertTrue($citizen->can('viewAny', Campaign::class));
        $this->assertTrue($citizen->can('view', $campaign));
        $this->assertFalse($citizen->can('view', $draft));
        $this->assertFalse($citizen->can('create', Campaign::class));
        $this->assertTrue($director->can('create', Campaign::class));
        $this->assertTrue($director->can('update', $campaign));
    }

    public function test_support_ticket_policy_limits_citizen_access_to_their_own_ticket(): void
    {
        $owner = $this->user('owner@example.test', 'ciudadano');
        $other = $this->user('other@example.test', 'ciudadano');
        $director = $this->user('director@example.test', 'director');
        $ticket = new SupportTicket(['user_id' => $owner->id]);

        $this->assertTrue($owner->can('view', $ticket));
        $this->assertFalse($other->can('view', $ticket));
        $this->assertTrue($director->can('reply', $ticket));
        $this->assertFalse($owner->can('reply', $ticket));
    }

    public function test_user_policy_allows_self_profile_edits_and_restricts_administration(): void
    {
        $citizen = $this->user('citizen@example.test', 'ciudadano');
        $admin = $this->user('admin@example.test', 'administrador');

        $this->assertTrue($citizen->can('view', $citizen));
        $this->assertTrue($citizen->can('update', $citizen));
        $this->assertFalse($citizen->can('viewAny', User::class));
        $this->assertFalse($citizen->can('update', $admin));
        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('changeStatus', $citizen));
    }
}
