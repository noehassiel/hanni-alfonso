<?php

namespace App\Livewire\Admin;

use App\Jobs\SendInvitationEmail;
use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class InvitationDetail extends Component
{
    public Invitation $invitation;

    public bool $editing = false;

    /** @var array{group_name: string, email: string, phone: string, max_guests: int, civil_ceremony: string, personal_message: string, status: string} */
    public array $form = [];

    /** @var array<int, array{id: int|null, name: string, attending: string}> */
    public array $guestRows = [];

    public function mount(Invitation $invitation)
    {
        $this->invitation = $invitation->load(['guests', 'notificationLogs']);
    }

    public function startEditing(): void
    {
        $this->form = [
            'group_name' => $this->invitation->group_name,
            'email' => $this->invitation->email ?? '',
            'phone' => $this->invitation->phone ?? '',
            'max_guests' => $this->invitation->max_guests,
            'civil_ceremony' => $this->invitation->civil_ceremony ? '1' : '0',
            'personal_message' => $this->invitation->personal_message ?? '',
            'status' => $this->invitation->status,
        ];

        $this->guestRows = $this->invitation->guests->map(fn (Guest $guest) => [
            'id' => $guest->id,
            'name' => $guest->name ?? '',
            'attending' => $guest->attending === null ? '' : ($guest->attending ? '1' : '0'),
        ])->values()->all();

        $this->resetValidation();
        $this->editing = true;
    }

    public function cancelEditing(): void
    {
        $this->resetValidation();
        $this->editing = false;
    }

    public function updatedFormMaxGuests(): void
    {
        $targetCount = max(1, min(20, (int) $this->form['max_guests']));

        while (count($this->guestRows) < $targetCount) {
            $this->guestRows[] = ['id' => null, 'name' => '', 'attending' => ''];
        }

        $this->guestRows = array_slice($this->guestRows, 0, $targetCount);
    }

    public function save(): void
    {
        $this->validate([
            'form.group_name' => 'required|string|max:255',
            'form.email' => 'nullable|email',
            'form.phone' => 'nullable|string|max:20',
            'form.max_guests' => 'required|integer|min:1|max:20',
            'form.civil_ceremony' => 'required|boolean',
            'form.personal_message' => 'nullable|string',
            'form.status' => 'required|in:pending,confirmed,declined',
            'guestRows' => 'required|array|size:'.(int) $this->form['max_guests'],
            'guestRows.*.name' => 'nullable|string|max:255',
            'guestRows.*.attending' => 'nullable|in:0,1',
        ]);

        $status = $this->form['status'];

        DB::transaction(function () use ($status) {
            $statusChanged = $status !== $this->invitation->status;

            $this->invitation->update([
                'group_name' => $this->form['group_name'],
                'email' => $this->form['email'] ?: null,
                'phone' => $this->form['phone'] ?: null,
                'max_guests' => (int) $this->form['max_guests'],
                'civil_ceremony' => (bool) $this->form['civil_ceremony'],
                'personal_message' => $this->form['personal_message'] ?: null,
                'status' => $status,
                'confirmed_at' => match (true) {
                    $status === 'pending' => null,
                    $statusChanged => now(),
                    default => $this->invitation->confirmed_at,
                },
            ]);

            $keptGuestIds = [];

            foreach ($this->guestRows as $index => $row) {
                $attending = match (true) {
                    $status === 'pending' => null,
                    $status === 'declined' => false,
                    default => $row['attending'] === '' ? null : (bool) $row['attending'],
                };

                $guest = $row['id']
                    ? $this->invitation->guests()->findOrFail($row['id'])
                    : new Guest(['invitation_id' => $this->invitation->id]);

                $guest->fill([
                    'name' => $row['name'] ?: null,
                    'attending' => $attending,
                    'is_primary' => $index === 0,
                    'position' => $index + 1,
                ])->save();

                $keptGuestIds[] = $guest->id;
            }

            $this->invitation->guests()->whereNotIn('id', $keptGuestIds)->delete();
        });

        $this->invitation->refresh()->load(['guests', 'notificationLogs']);
        $this->editing = false;

        $this->dispatch('notify', type: 'success', content: 'Invitación actualizada.');
    }

    public function deleteInvitation()
    {
        $this->invitation->delete();

        session()->flash('notify', ['type' => 'success', 'content' => 'Invitación eliminada.']);

        return redirect()->to(route('admin.dashboard'));
    }

    public function sendInvitation()
    {
        if (! $this->invitation->email) {
            $this->dispatch('notify', type: 'error', content: 'Esta invitación no tiene correo registrado.');

            return;
        }

        SendInvitationEmail::dispatchSync($this->invitation);
        $this->invitation->update(['invitation_sent_at' => now()]);

        $this->dispatch('notify', type: 'success', content: 'Invitación enviada exitosamente!');
        $this->invitation->refresh();
    }

    public function resendInvitation()
    {
        $this->sendInvitation();
    }

    public function copyMagicLink(): void
    {
        $this->dispatch('copy-to-clipboard', text: $this->invitation->magic_link);
        $this->dispatch('notify', type: 'success', content: 'Magic link copiado!');
    }

    public function copyWhatsappMessage(): void
    {
        $this->dispatch('copy-to-clipboard', text: $this->getWhatsappMessage());
        $this->dispatch('notify', type: 'success', content: 'Mensaje de WhatsApp copiado!');
    }

    public function getWhatsappMessage(): string
    {
        $link = $this->invitation->magic_link;

        return "¡Hola! 🤍\n\n"
            ."Con mucha emoción te compartimos la invitación a la boda de Diego & Elizabeth. ✨\n\n"
            ."En el enlace al final de este mensaje encontrarás todos los detalles que los novios han preparado para este día tan especial.\n\n"
            ."Tu confirmación de asistencia es indispensable para ayudarnos a cuidar cada detalle de la celebración. Nos encantaría contar con tu presencia, pero sabemos que en ocasiones los compromisos o las circunstancias pueden impedirlo. Si no te es posible acompañarnos, lo comprendemos con mucho cariño y agradecemos que nos lo hagas saber con anticipación.\n\n"
            ."Te recordamos también que los pases son personales y no transferibles. Agradecemos mucho tu comprensión y apoyo. 🤍\n\n"
            ."Diego & Elizabeth están muy felices de compartir este momento contigo y esperan poder contar con tu presencia.\n\n"
            ."{$link}\n\n"
            ."Con cariño,\n"
            .'Coordinación de eventos | Boda Diego & Elizabeth';
    }

    public function render()
    {
        return view('livewire.admin.invitation-detail');
    }
}
