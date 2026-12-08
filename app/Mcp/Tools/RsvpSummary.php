<?php

namespace App\Mcp\Tools;

use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('RSVP totals: how many invitations are confirmed, declined, or still pending, and how many individual guests will attend, will not attend, or have not answered.')]
class RsvpSummary extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json([
            'invitations' => [
                'total' => Invitation::count(),
                'confirmed' => Invitation::confirmed()->count(),
                'declined' => Invitation::declined()->count(),
                'pending' => Invitation::pending()->count(),
            ],
            'guests' => [
                'total' => Guest::whereHas('invitation')->count(),
                'attending' => Guest::whereHas('invitation')->attending()->count(),
                'not_attending' => Guest::whereHas('invitation')->notAttending()->count(),
                'no_response' => Guest::whereHas('invitation')->whereNull('attending')->count(),
            ],
        ]);
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
