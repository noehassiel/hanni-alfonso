<?php

namespace Tests\Feature\Mcp;

use App\Jobs\SendInvitationEmail;
use App\Mcp\Servers\InvitationsServer;
use App\Mcp\Tools\CreateInvitation;
use App\Mcp\Tools\ListInvitations;
use App\Mcp\Tools\RsvpSummary;
use App\Mcp\Tools\UpdateInvitation;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;

class InvitationsServerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $privateKey);

        config([
            'passport.private_key' => $privateKey,
            'passport.public_key' => openssl_pkey_get_details($key)['key'],
        ]);
    }

    /**
     * @param  array<int, bool|null>  $attending
     */
    private function makeInvitation(string $groupName, string $status, array $attending): Invitation
    {
        $invitation = Invitation::create([
            'group_name' => $groupName,
            'access_code' => strtoupper(Str::random(8)),
            'magic_link_token' => Str::random(64),
            'max_guests' => count($attending),
            'status' => $status,
        ]);

        foreach ($attending as $index => $isAttending) {
            Guest::create([
                'invitation_id' => $invitation->id,
                'name' => "{$groupName} Invitado ".($index + 1),
                'is_primary' => $index === 0,
                'attending' => $isAttending,
                'position' => $index + 1,
            ]);
        }

        return $invitation;
    }

    public function test_summary_counts_invitations_and_guests_by_answer(): void
    {
        $this->makeInvitation('Familia Uno', 'confirmed', [true, true, false]);
        $this->makeInvitation('Familia Dos', 'declined', [false]);
        $this->makeInvitation('Familia Tres', 'pending', [null, null]);

        InvitationsServer::tool(RsvpSummary::class)
            ->assertOk()
            ->assertSee([
                '"confirmed":1',
                '"declined":1',
                '"pending":1',
                '"attending":2',
                '"not_attending":2',
                '"no_response":2',
            ]);
    }

    public function test_list_filters_by_status_and_searches_guest_names(): void
    {
        $this->makeInvitation('Familia Uno', 'confirmed', [true]);
        $this->makeInvitation('Familia Dos', 'pending', [null]);

        InvitationsServer::tool(ListInvitations::class, ['status' => 'pending'])
            ->assertOk()
            ->assertSee('Familia Dos')
            ->assertDontSee('Familia Uno');

        InvitationsServer::tool(ListInvitations::class, ['search' => 'familia uno invitado'])
            ->assertOk()
            ->assertSee('Familia Uno')
            ->assertDontSee('Familia Dos');
    }

    public function test_create_invitation_pads_guests_to_max_guests_and_sends_email(): void
    {
        Bus::fake();

        InvitationsServer::tool(CreateInvitation::class, [
            'group_name' => 'Familia Nueva',
            'email' => 'nueva@example.com',
            'max_guests' => 3,
            'guest_names' => ['Ana', 'Luis'],
            'send_email' => true,
        ])->assertOk()->assertSee('Familia Nueva');

        $invitation = Invitation::where('group_name', 'Familia Nueva')->firstOrFail();

        $this->assertSame('pending', $invitation->fresh()->status);
        $this->assertNotNull($invitation->invitation_sent_at);
        $this->assertSame(['Ana', 'Luis', null], $invitation->guests->pluck('name')->all());
        $this->assertSame([true, false, false], $invitation->guests->pluck('is_primary')->all());
        Bus::assertDispatchedSync(SendInvitationEmail::class);
    }

    public function test_create_invitation_rejects_more_names_than_passes(): void
    {
        InvitationsServer::tool(CreateInvitation::class, [
            'group_name' => 'Familia Grande',
            'max_guests' => 1,
            'guest_names' => ['Ana', 'Luis'],
        ])->assertHasErrors();

        $this->assertSame(0, Invitation::count());
    }

    public function test_update_invitation_resizes_guests_and_sets_status(): void
    {
        $invitation = $this->makeInvitation('Familia Uno', 'pending', [null, null, null]);

        InvitationsServer::tool(UpdateInvitation::class, [
            'invitation_id' => $invitation->id,
            'group_name' => 'Familia Uno Editada',
            'max_guests' => 2,
            'status' => 'declined',
        ])->assertOk();

        $invitation->refresh();

        $this->assertSame('Familia Uno Editada', $invitation->group_name);
        $this->assertSame(2, $invitation->max_guests);
        $this->assertSame('declined', $invitation->status);
        $this->assertNotNull($invitation->confirmed_at);
        $this->assertSame(['Familia Uno Invitado 1', 'Familia Uno Invitado 2'], $invitation->guests->pluck('name')->all());

        InvitationsServer::tool(UpdateInvitation::class, [
            'invitation_id' => $invitation->id,
            'guest_names' => ['Ana', 'Luis', 'Sofía'],
        ])->assertOk();

        $invitation->refresh();

        $this->assertSame(3, $invitation->max_guests);
        $this->assertSame(['Ana', 'Luis', 'Sofía'], $invitation->guests->pluck('name')->all());
    }

    public function test_http_endpoint_requires_an_admin_oauth_token(): void
    {
        $initialize = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => [],
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ];

        $this->postJson('/mcp/invitations', $initialize)
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');

        Passport::actingAs(User::factory()->create());
        $this->postJson('/mcp/invitations', $initialize)->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        Passport::actingAs($admin);
        $this->postJson('/mcp/invitations', $initialize)
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Wedding Invitations');
    }

    public function test_oauth_discovery_and_authorization_go_through_admin_login(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJsonPath('registration_endpoint', url('/oauth/register'));

        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => ['https://claude.ai/api/mcp/auth_callback'],
        ])->assertOk()->json('client_id');

        $authorizeUrl = '/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
            'response_type' => 'code',
            'scope' => 'mcp:use',
            'code_challenge' => str_repeat('a', 43),
            'code_challenge_method' => 'S256',
        ]);

        $this->get($authorizeUrl)->assertRedirect(route('admin.login'));

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin, 'admin')
            ->get($authorizeUrl)
            ->assertOk()
            ->assertSee(['Autorizar a Claude', 'Usar el servidor MCP de invitaciones']);
    }
}
