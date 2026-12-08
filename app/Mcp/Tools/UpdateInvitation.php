<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\ManagesInvitations;
use App\Models\Invitation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Edit an invitation. Only the fields you pass change. guest_names replaces the guest list in order (guests past the end are removed); changing max_guests alone adds empty guests or removes the last ones. status can record an RSVP received outside the website.')]
class UpdateInvitation extends Tool
{
    use ManagesInvitations;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'invitation_id' => 'required|integer',
            'group_name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|nullable|email',
            'phone' => 'sometimes|nullable|string|max:20',
            'max_guests' => 'sometimes|required|integer|min:1|max:20',
            'guest_names' => 'sometimes|required|array|min:1|max:20',
            'guest_names.*' => 'nullable|string|max:255',
            'personal_message' => 'sometimes|nullable|string',
            'civil_ceremony' => 'sometimes|required|boolean',
            'status' => 'sometimes|required|in:pending,confirmed,declined',
        ]);

        $invitation = Invitation::with('guests')->find($validated['invitation_id']);

        if (! $invitation) {
            return Response::error('Invitation not found.');
        }

        $guestNames = $validated['guest_names'] ?? null;

        if ($guestNames !== null && isset($validated['max_guests']) && count($guestNames) > $validated['max_guests']) {
            return Response::error("There are more guest names than max_guests ({$validated['max_guests']}).");
        }

        DB::transaction(function () use ($invitation, $validated, $guestNames) {
            $invitation->update(Arr::only($validated, [
                'group_name', 'email', 'phone', 'personal_message', 'civil_ceremony',
            ]));

            if ($guestNames !== null || isset($validated['max_guests'])) {
                $maxGuests = $validated['max_guests'] ?? count($guestNames);
                $names = $guestNames ?? $invitation->guests->pluck('name')->all();

                $this->syncGuests($invitation, array_pad(array_slice($names, 0, $maxGuests), $maxGuests, null));
                $invitation->update(['max_guests' => $maxGuests]);
            }

            match ($validated['status'] ?? null) {
                'confirmed' => $invitation->confirm(),
                'declined' => $invitation->decline(),
                'pending' => $invitation->update(['status' => 'pending', 'confirmed_at' => null]),
                default => null,
            };
        });

        return Response::json($this->invitationData($invitation->fresh()));
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invitation_id' => $schema->integer()->description('The invitation ID.')->required(),
            'group_name' => $schema->string()->description('Name of the family or group.'),
            'email' => $schema->string()->description('Contact email.'),
            'phone' => $schema->string()->description('Contact phone number.'),
            'max_guests' => $schema->integer()->min(1)->max(20)->description('Number of passes.'),
            'guest_names' => $schema->array()->items($schema->string())->description('Full guest list in order; the first is the primary contact.'),
            'personal_message' => $schema->string()->description('Personal message shown on the invitation.'),
            'civil_ceremony' => $schema->boolean()->description('Whether the group is also invited to the civil ceremony.'),
            'status' => $schema->string()->enum(['pending', 'confirmed', 'declined'])->description('Set the RSVP status manually.'),
        ];
    }
}
