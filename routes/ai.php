<?php

use App\Http\Middleware\EnsureMcpToken;
use App\Mcp\Servers\InvitationsServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/invitations', InvitationsServer::class)
    ->middleware(EnsureMcpToken::class);

Mcp::local('invitations', InvitationsServer::class);
