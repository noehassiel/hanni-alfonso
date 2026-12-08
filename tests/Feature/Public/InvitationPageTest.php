<?php

namespace Tests\Feature\Public;

use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvitationPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvitation(bool $civil): Invitation
    {
        $invitation = Invitation::create([
            'group_name' => 'Familia Test',
            'access_code' => strtoupper(Str::random(8)),
            'magic_link_token' => Str::random(64),
            'email' => 'test@example.com',
            'max_guests' => 1,
            'civil_ceremony' => $civil,
        ]);
        Guest::create(['invitation_id' => $invitation->id, 'name' => 'A', 'is_primary' => true, 'position' => 1]);

        return $invitation;
    }

    public function test_civil_guest_sees_civil_ceremony_in_itinerary(): void
    {
        $this->get(route('invitation.show', $this->makeInvitation(true)->magic_link_token))
            ->assertOk()
            ->assertSee('cronograma-civil.webp')
            ->assertSee('Diego')
            ->assertSee('Leonorilda Zenteno')
            ->assertDontSee('Hannia');
    }

    public function test_non_civil_guest_sees_cocktail_schedule(): void
    {
        $this->get(route('invitation.show', $this->makeInvitation(false)->magic_link_token))
            ->assertOk()
            ->assertDontSee('cronograma-civil.webp')
            ->assertSee('cronograma-cocktail.webp');
    }
}
