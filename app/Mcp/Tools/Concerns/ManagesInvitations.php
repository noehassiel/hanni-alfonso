<?php

namespace App\Mcp\Tools\Concerns;

use App\Models\Invitation;

trait ManagesInvitations
{
    /**
     * @return array<string, mixed>
     */
    protected function invitationData(Invitation $invitation): array
    {
        $invitation->loadMissing('guests');

        return [
            'id' => $invitation->id,
            'group_name' => $invitation->group_name,
            'status' => $invitation->status,
            'email' => $invitation->email,
            'phone' => $invitation->phone,
            'max_guests' => $invitation->max_guests,
            'civil_ceremony' => $invitation->civil_ceremony,
            'personal_message' => $invitation->personal_message,
            'access_code' => $invitation->access_code,
            'magic_link' => $invitation->magic_link,
            'responded_at' => $invitation->confirmed_at?->toIso8601String(),
            'invitation_sent_at' => $invitation->invitation_sent_at?->toIso8601String(),
            'last_accessed_at' => $invitation->last_accessed_at?->toIso8601String(),
            'guests' => $invitation->guests->map(fn ($guest) => [
                'name' => $guest->name,
                'is_primary' => $guest->is_primary,
                'attending' => $guest->attending,
                'dietary_restrictions' => $guest->dietary_restrictions,
            ])->all(),
        ];
    }

    /**
     * Make the invitation's guests match the given names, in order. The first guest is the primary one.
     *
     * @param  array<int, string|null>  $names
     */
    protected function syncGuests(Invitation $invitation, array $names): void
    {
        $existing = $invitation->guests()->get()->values();

        foreach (array_values($names) as $index => $name) {
            $attributes = [
                'name' => filled($name) ? $name : null,
                'is_primary' => $index === 0,
                'position' => $index + 1,
            ];

            if ($guest = $existing->get($index)) {
                $guest->update($attributes);
            } else {
                $invitation->guests()->create($attributes);
            }
        }

        $existing->slice(count($names))->each->delete();
    }
}
