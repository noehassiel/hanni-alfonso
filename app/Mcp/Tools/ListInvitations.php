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
#[Description('List invitations with their guests and RSVP answers. Filter by status to see who accepted (confirmed), who declined (declined), or who has not answered yet (pending). Optionally search by group name, email, or guest name.')]
class ListInvitations extends Tool
{
    use ManagesInvitations;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'status' => 'nullable|in:all,pending,confirmed,declined',
            'search' => 'nullable|string|max:255',
        ]);

        $status = $validated['status'] ?? 'all';
        $search = $validated['search'] ?? null;

        $invitations = Invitation::with('guests')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->whereLike('group_name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereHas('guests', fn ($guests) => $guests->whereLike('name', "%{$search}%"));
            }))
            ->orderBy('group_name')
            ->get();

        return Response::json([
            'count' => $invitations->count(),
            'invitations' => $invitations->map(fn (Invitation $invitation) => $this->invitationData($invitation))->all(),
        ]);
    }

    /**
     * @return array<string, JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->enum(['all', 'pending', 'confirmed', 'declined'])
                ->description('confirmed = accepted, declined = will not attend, pending = no answer yet. Defaults to all.'),
            'search' => $schema->string()
                ->description('Text to match against the group name, email, or a guest name.'),
        ];
    }
}
