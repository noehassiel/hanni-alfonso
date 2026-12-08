<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateInvitation;
use App\Mcp\Tools\GetInvitation;
use App\Mcp\Tools\ListInvitations;
use App\Mcp\Tools\RsvpSummary;
use App\Mcp\Tools\UpdateInvitation;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Wedding Invitations')]
#[Version('1.0.0')]
#[Instructions('Manages the wedding invitations and their RSVPs. Each invitation belongs to a family or group and has guests. Invitation status is "confirmed" (accepted), "declined" (will not attend), or "pending" (no answer yet); each guest\'s attending is true, false, or null (no answer). Use rsvp-summary for totals, list-invitations to see who accepted, declined, or has not answered, and create-invitation / update-invitation to make changes.')]
class InvitationsServer extends Server
{
    protected array $tools = [
        RsvpSummary::class,
        ListInvitations::class,
        GetInvitation::class,
        CreateInvitation::class,
        UpdateInvitation::class,
    ];
}
