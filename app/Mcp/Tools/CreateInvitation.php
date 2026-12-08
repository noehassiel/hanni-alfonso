<?php

namespace App\Mcp\Tools;

use App\Jobs\SendInvitationEmail;
use App\Mcp\Tools\Concerns\ManagesInvitations;
use App\Models\Invitation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create an invitation for a family or group. Returns the new invitation with its magic link. Set send_email to true to email the invitation right away.')]
class CreateInvitation extends Tool
{
    use ManagesInvitations;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'group_name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'max_guests' => 'nullable|integer|min:1|max:20',
            'guest_names' => 'nullable|array|max:20',
            'guest_names.*' => 'nullable|string|max:255',
            'personal_message' => 'nullable|string',
            'civil_ceremony' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
        ]);

        $guestNames = $validated['guest_names'] ?? [];
        $maxGuests = $validated['max_guests'] ?? max(count($guestNames), 1);

        if (count($guestNames) > $maxGuests) {
            return Response::error("There are more guest names than max_guests ({$maxGuests}).");
        }

        if (($validated['send_email'] ?? false) && empty($validated['email'])) {
            return Response::error('An email is required to send the invitation.');
        }

        $invitation = DB::transaction(function () use ($validated, $guestNames, $maxGuests) {
            $invitation = Invitation::create([
                'group_name' => $validated['group_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'max_guests' => $maxGuests,
                'personal_message' => $validated['personal_message'] ?? null,
                'civil_ceremony' => $validated['civil_ceremony'] ?? false,
                'access_code' => strtoupper(Str::random(8)),
                'magic_link_token' => Str::random(64),
            ]);

            $this->syncGuests($invitation, array_pad($guestNames, $maxGuests, null));

            return $invitation;
        });

        if ($validated['send_email'] ?? false) {
            SendInvitationEmail::dispatchSync($invitation);
            $invitation->update(['invitation_sent_at' => now()]);
        }

        return Response::json($this->invitationData($invitation->fresh()));
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'group_name' => $schema->string()->description('Name of the family or group, e.g. "Familia Pérez".')->required(),
            'email' => $schema->string()->description('Contact email, needed to send the invitation by email.'),
            'phone' => $schema->string()->description('Contact phone number.'),
            'max_guests' => $schema->integer()->min(1)->max(20)->description('Number of passes. Defaults to the number of guest names, or 1.'),
            'guest_names' => $schema->array()->items($schema->string())->description('Guest names in order; the first is the primary contact. Names may be left out and filled in by the guests when they RSVP.'),
            'personal_message' => $schema->string()->description('Optional personal message shown on the invitation.'),
            'civil_ceremony' => $schema->boolean()->description('Whether the group is also invited to the civil ceremony. Defaults to false.'),
            'send_email' => $schema->boolean()->description('Email the invitation right away. Defaults to false.'),
        ];
    }
}
