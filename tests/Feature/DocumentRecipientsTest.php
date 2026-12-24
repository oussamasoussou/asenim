<?php

namespace Tests\Feature;

use App\Models\BoardMember;
use App\Models\Documents;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Envoi de documents par l'administrateur : « Tous les membres » et/ou « Bureau exécutif ».
 */
class DocumentRecipientsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $permanent;
    private User $nonPermanent;
    private User $boardUser;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'admin', 'phone' => '0600000001']);
        $this->permanent = User::factory()->create(['type' => 'permanent', 'phone' => '0700000001']);
        $this->nonPermanent = User::factory()->create(['type' => 'non_permanent', 'phone' => '0700000002']);
        $this->boardUser = User::factory()->create(['type' => 'non_permanent', 'phone' => '0700000003']);

        // La migration a importé 3 membres du bureau : on relie le premier au compte « boardUser »
        BoardMember::ordered()->first()->update(['user_id' => $this->boardUser->id]);
    }

    private function send(array $recipients, string $name = 'Compte rendu'): Documents
    {
        $this->actingAs($this->admin)->post(route('documents.store'), [
            'file_name' => $name, 'member_type' => 'all_members',
            'file' => UploadedFile::fake()->create('cr.pdf', 50, 'application/pdf'),
        ] + $recipients)->assertRedirect(route('documents.non_archived'));

        return Documents::where('file_name', $name)->firstOrFail();
    }

    private function sees(User $user, string $name): bool
    {
        return str_contains($this->actingAs($user)->get(route('documents.non_archived'))->getContent(), $name);
    }

    public function test_admin_sees_the_two_checkboxes(): void
    {
        $this->actingAs($this->admin)->get(route('store-document'))->assertOk()
            ->assertSee('name="send_to_members"', false)->assertSee('name="send_to_board"', false)
            ->assertSee('Tous les membres')->assertSee('Bureau exécutif')->assertSee('1 membre relié');

        // Un membre ne choisit pas de destinataires : son document reste privé
        $this->actingAs($this->permanent)->get(route('store-document'))->assertOk()
            ->assertDontSee('name="send_to_board"', false)->assertSee('visible par vous et par les administrateurs');
    }

    public function test_send_to_all_members(): void
    {
        $doc = $this->send(['send_to_members' => '1', 'send_to_board' => '0'], 'Règlement intérieur');
        $this->assertTrue($doc->send_to_members);
        $this->assertFalse($doc->send_to_board);

        $this->assertTrue($this->sees($this->permanent, 'Règlement intérieur'));
        $this->assertTrue($this->sees($this->nonPermanent, 'Règlement intérieur'));
        $this->assertTrue($this->sees($this->boardUser, 'Règlement intérieur'));
        $this->actingAs($this->admin)->get(route('documents.non_archived'))->assertSee('Tous les membres');
    }

    public function test_send_to_board_only(): void
    {
        $this->send(['send_to_members' => '0', 'send_to_board' => '1'], 'Budget confidentiel');

        $this->assertTrue($this->sees($this->boardUser, 'Budget confidentiel'));
        $this->assertFalse($this->sees($this->permanent, 'Budget confidentiel'));
        $this->assertFalse($this->sees($this->nonPermanent, 'Budget confidentiel'));
        $this->actingAs($this->admin)->get(route('documents.non_archived'))->assertSee('Bureau exécutif');

        // Le tableau de bord respecte aussi la visibilité
        $this->actingAs($this->permanent)->get('/index')->assertDontSee('Budget confidentiel');
        $this->actingAs($this->boardUser)->get('/index')->assertSee('Budget confidentiel');
    }

    public function test_both_boxes_and_status_filter(): void
    {
        $this->actingAs($this->admin)->post(route('documents.store'), [
            'file_name' => 'Note aux permanents', 'member_type' => 'permanent',
            'send_to_members' => '1', 'send_to_board' => '1',
            'file' => UploadedFile::fake()->create('n.pdf', 20, 'application/pdf'),
        ])->assertSessionHas('success', 'Document publié et envoyé à tous les membres et au Bureau exécutif.');

        $this->assertTrue($this->sees($this->permanent, 'Note aux permanents'));       // statut permanent
        $this->assertFalse($this->sees($this->nonPermanent, 'Note aux permanents'));   // filtré par statut
        $this->assertTrue($this->sees($this->boardUser, 'Note aux permanents'));       // non permanent mais membre du bureau
    }

    public function test_at_least_one_recipient_is_required(): void
    {
        $this->actingAs($this->admin)->post(route('documents.store'), [
            'file_name' => 'Sans destinataire', 'member_type' => 'all_members',
            'send_to_members' => '0', 'send_to_board' => '0',
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['send_to_members' => 'Choisissez au moins un destinataire : tous les membres et/ou le Bureau exécutif.']);
        $this->assertDatabaseMissing('document', ['file_name' => 'Sans destinataire']);
    }

    public function test_admin_can_change_recipients_and_member_documents_stay_private(): void
    {
        $doc = $this->send(['send_to_members' => '1', 'send_to_board' => '0'], 'Procès-verbal');
        $this->actingAs($this->admin)->put(route('documents.update', $doc->id), [
            'file_name' => 'Procès-verbal', 'member_type' => 'all_members', 'send_to_members' => '0', 'send_to_board' => '1',
        ])->assertRedirect();
        $this->assertFalse($this->sees($this->permanent, 'Procès-verbal'));
        $this->assertTrue($this->sees($this->boardUser, 'Procès-verbal'));

        // Un membre ajoute un document : visible par lui et les administrateurs seulement
        $this->actingAs($this->permanent)->post(route('documents.store'), [
            'file_name' => 'Mon CV', 'member_type' => 'all_members', 'send_to_members' => '1', 'send_to_board' => '1',
            'file' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $cv = Documents::where('file_name', 'Mon CV')->firstOrFail();
        $this->assertTrue($cv->isPrivate()); // les cases sont ignorées pour un membre
        $this->assertTrue($this->sees($this->permanent, 'Mon CV'));
        $this->assertFalse($this->sees($this->nonPermanent, 'Mon CV'));
        $this->assertTrue($this->sees($this->admin, 'Mon CV'));
    }

    public function test_board_member_account_link(): void
    {
        $member = BoardMember::ordered()->skip(1)->first();

        $this->actingAs($this->admin)->get(route('board.edit', $member->id))->assertOk()
            ->assertSee('Compte relié')->assertSee($this->permanent->email)
            ->assertDontSee($this->boardUser->email); // déjà relié à un autre membre

        // Un compte ne peut être relié qu'à un seul membre
        $this->actingAs($this->admin)->put(route('board.update', $member->id), [
            'full_name' => $member->full_name, 'role' => $member->role, 'is_visible' => '1', 'user_id' => $this->boardUser->id,
        ])->assertSessionHasErrors(['user_id' => 'Ce compte est déjà relié à un autre membre du bureau.']);

        $this->actingAs($this->admin)->put(route('board.update', $member->id), [
            'full_name' => $member->full_name, 'role' => $member->role, 'is_visible' => '1', 'user_id' => $this->permanent->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->permanent->id, $member->fresh()->user_id);

        $this->actingAs($this->admin)->get(route('board.index'))->assertSee('Reçoit les documents du bureau')->assertSee('Non relié');
    }
}
