<?php

use App\Http\Middleware\EnsureUserCanAccessAdminPanel;
use App\Mcp\Servers\FreeClockServer;
use Laravel\Mcp\Facades\Mcp;

// Discovery OAuth 2.1 e registrazione dinamica dei client (Claude, ecc.) tramite Passport
Mcp::oauthRoutes();

// Server MCP per archivio firmware e news dell'app mobile
Mcp::web('/mcp', FreeClockServer::class)
    ->middleware(['auth:api', EnsureUserCanAccessAdminPanel::class]);
