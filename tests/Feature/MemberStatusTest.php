<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Le statut (permanent / non permanent) ne peut être modifié que par un administrateur.
 */
class MemberStatusTest extends TestCase
{
    use RefreshDatabase;

    private function personal(User $user, string $type): array
    {
        return ['first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email, 'phone' => $user->phone, 'type' => $type];
    }

    public function test_member_sees_status_read_only(): void
    {
        $member = User::factory()->create(['type' => 'non_permanent', 'phone' => '0700000001', 'first_connection' => 1]);

        foreach ([route('users.editConnectedUser'), route('user.edit.personnel.membre.first')] as $url) {
            $this->actingAs($member)->get($url)->assertOk()
                ->assertDontSee('name="type"', false)
                ->assertSee('Non permanent')
                ->assertSee('Seul un administrateur peut modifier votre statut.');
        }
    }

    public function test_member_cannot_change_own_status_even_with_a_forged_request(): void
    {
        $member = User::factory()->create(['type' => 'non_permanent', 'phone' => '0700000001', 'first_connection' => 1]);

        // « Mon compte »
        $this->actingAs($member)->put(route('users.connected.update'), $this->personal($member, 'permanent'))->assertSessionHas('success');
        $this->assertSame('non_permanent', $member->fresh()->type);

        // Première connexion
        $this->actingAs($member)->put(route('user.update.personnel.membre.first'), $this->personal($member, 'permanent'))->assertRedirect();
        $this->assertSame('non_permanent', $member->fresh()->type);

        // Le reste du profil est bien enregistré
        $this->actingAs($member)->put(route('users.connected.update'), ['first_name' => 'nouveau'] + $this->personal($member, 'permanent'));
        $this->assertSame('NOUVEAU', $member->fresh()->first_name);
        $this->assertSame('non_permanent', $member->fresh()->type);

        // La fiche d'édition d'un autre utilisateur reste réservée aux admins
        $this->actingAs($member)->put(route('users.update', $member->id), $this->personal($member, 'permanent'))->assertRedirect(route('index'));
        $this->assertSame('non_permanent', $member->fresh()->type);
    }

    public function test_admin_can_change_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'type' => 'permanent', 'phone' => '0600000001']);
        $member = User::factory()->create(['type' => 'non_permanent', 'phone' => '0700000001']);

        $this->actingAs($admin)->get(route('users.edit', $member->id))->assertSee('name="type"', false);
        $this->actingAs($admin)->put(route('users.update', $member->id), $this->personal($member, 'permanent') + ['role' => 'membre'])->assertSessionHas('success');
        $this->assertSame('permanent', $member->fresh()->type);

        // Sur son propre compte aussi
        $this->actingAs($admin)->get(route('users.editConnectedUser'))->assertSee('name="type"', false);
        $this->actingAs($admin)->put(route('users.connected.update'), $this->personal($admin, 'non_permanent'));
        $this->assertSame('non_permanent', $admin->fresh()->type);

        // Valeur invalide refusée
        $this->actingAs($admin)->put(route('users.update', $member->id), $this->personal($member, 'n_importe_quoi') + ['role' => 'membre'])
            ->assertSessionHasErrors('type');
    }
}
