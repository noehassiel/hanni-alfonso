<?php

namespace App\Mcp\Tools;

use App\Mcp\Tools\Concerns\ManagesInvitations;
use App\Models\Invitation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one invitation by its ID or access code, with its guests, RSVP answers, and magic link.')]
class GetInvitation extends Tool
{
    use ManagesInvitations;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'invitation_id' => 'required_without:access_code|nullable|integer',
            'access_code' => 'required_without:invitation_id|nullable|string',
        ]);

        $invitation = isset($validated['invitation_id'])
            ? Invitation::find($validated['invitation_id'])
            : Invitation::where('access_code', strtoupper($validated['access_code']))->first();

        if (! $invitation) {
            return Response::error('Invitation not found.');
        }

        return Response::json($this->invitationData($invitation));
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invitation_id' => $schema->integer()->description('The invitation ID.'),
            'access_code' => $schema->string()->description('The invitation access code, used when the ID is unknown.'),
        ];
    }
}
