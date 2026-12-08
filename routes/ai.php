<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Mcp\Servers\InvitationsServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp/invitations', InvitationsServer::class)
    ->middleware(['auth:api', EnsureUserIsAdmin::class]);

Mcp::local('invitations', InvitationsServer::class);
