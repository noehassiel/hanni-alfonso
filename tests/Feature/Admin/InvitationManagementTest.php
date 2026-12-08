<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\InvitationDetail;
use App\Livewire\Admin\InvitationsList;
use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class InvitationManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, bool|null>  $attendance
     */
    private function makeInvitation(string $status, array $attendance): Invitation
    {
        $invitation = Invitation::create([
            'group_name' => 'Familia '.Str::random(4),
            'access_code' => strtoupper(Str::random(8)),
            'magic_link_token' => Str::random(64),
            'max_guests' => count($attendance),
            'status' => $status,
            'confirmed_at' => $status === 'pending' ? null : now()->subDay(),
        ]);

        foreach ($attendance as $index => $attending) {
            Guest::create([
                'invitation_id' => $invitation->id,
                'name' => 'Invitado '.($index + 1),
                'is_primary' => $index === 0,
                'attending' => $attending,
                'position' => $index + 1,
            ]);
        }

        return $invitation->fresh();
    }

    public function test_deleting_from_list_removes_invitation_from_stats(): void
    {
        $confirmed = $this->makeInvitation('confirmed', [true, true]);
        $this->makeInvitation('pending', [null, null]);

        Livewire::test(InvitationsList::class)
            ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 2 && $stats['total_guests_confirmed'] === 2)
            ->call('deleteInvitation', $confirmed->id)
            ->assertViewHas('stats', fn (array $stats) => $stats['total'] === 1
                && $stats['confirmed'] === 0
                && $stats['pending'] === 1
                && $stats['total_guests_confirmed'] === 0)
            ->assertDontSee($confirmed->group_name);

        $this->assertSoftDeleted($confirmed);
        $this->get(route('invitation.show', $confirmed->magic_link_token))->assertNotFound();
    }

    public function test_deleting_from_detail_redirects_to_dashboard(): void
    {
        $invitation = $this->makeInvitation('pending', [null]);

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation])
            ->call('deleteInvitation')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSoftDeleted($invitation);
    }

    public function test_editing_updates_details_guests_and_attendance(): void
    {
        $invitation = $this->makeInvitation('pending', [null, null]);

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation])
            ->call('startEditing')
            ->assertSet('form.max_guests', 2)
            ->set('form.group_name', 'Familia Editada')
            ->set('form.email', 'nuevo@example.com')
            ->set('form.max_guests', 3)
            ->assertCount('guestRows', 3)
            ->set('form.status', 'confirmed')
            ->set('guestRows.0.attending', '1')
            ->set('guestRows.1.attending', '0')
            ->set('guestRows.2.name', 'Nuevo Acompañante')
            ->set('guestRows.2.attending', '1')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editing', false);

        $invitation->refresh();
        $this->assertSame('Familia Editada', $invitation->group_name);
        $this->assertSame('nuevo@example.com', $invitation->email);
        $this->assertSame(3, $invitation->max_guests);
        $this->assertSame('confirmed', $invitation->status);
        $this->assertNotNull($invitation->confirmed_at);
        $this->assertSame([true, false, true], $invitation->guests->pluck('attending')->all());
        $this->assertSame('Nuevo Acompañante', $invitation->guests[2]->name);

        Livewire::test(InvitationsList::class)
            ->assertViewHas('stats', fn (array $stats) => $stats['confirmed'] === 1
                && $stats['pending'] === 0
                && $stats['total_guests_confirmed'] === 2);
    }

    public function test_reducing_guests_deletes_trailing_guests(): void
    {
        $invitation = $this->makeInvitation('confirmed', [true, true, true]);
        $firstGuestId = $invitation->guests[0]->id;

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation])
            ->call('startEditing')
            ->set('form.max_guests', 1)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$firstGuestId], $invitation->guests()->pluck('id')->all());
        $this->assertSame(1, $invitation->fresh()->confirmed_guests_count);
    }

    public function test_changing_status_to_declined_or_pending_resets_attendance(): void
    {
        $invitation = $this->makeInvitation('confirmed', [true, true]);

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation])
            ->call('startEditing')
            ->set('form.status', 'declined')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([false, false], $invitation->guests()->pluck('attending')->all());

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation->fresh()])
            ->call('startEditing')
            ->set('form.status', 'pending')
            ->call('save')
            ->assertHasNoErrors();

        $invitation->refresh();
        $this->assertNull($invitation->confirmed_at);
        $this->assertSame([null, null], $invitation->guests()->pluck('attending')->all());
    }

    public function test_editing_validates_required_fields(): void
    {
        $invitation = $this->makeInvitation('pending', [null]);

        Livewire::test(InvitationDetail::class, ['invitation' => $invitation])
            ->call('startEditing')
            ->set('form.group_name', '')
            ->set('form.email', 'no-es-email')
            ->call('save')
            ->assertHasErrors(['form.group_name', 'form.email'])
            ->assertSet('editing', true);
    }
}
