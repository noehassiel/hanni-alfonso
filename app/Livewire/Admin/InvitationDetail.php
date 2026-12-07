<?php

namespace App\Livewire\Admin;

use App\Jobs\SendInvitationEmail;
use App\Models\Invitation;
use Livewire\Component;

class InvitationDetail extends Component
{
    public Invitation $invitation;

    public function mount(Invitation $invitation)
    {
        $this->invitation = $invitation->load(['guests', 'notificationLogs']);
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
