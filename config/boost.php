<?php

declare(strict_types=1);

/*
 * Override parziale della config di Laravel Boost (le altre chiavi restano quelle del pacchetto).
 * Il deploy avviene tramite immagine Docker (Docker Hub), non Laravel Cloud.
 */
return [

    'guidelines' => [
        'exclude' => ['deployments'],
    ],

    // Solo Claude Code: le linee guida vanno direttamente in CLAUDE.md
    'agents' => [
        'claude_code' => [
            'guidelines_path' => 'CLAUDE.md',
        ],
    ],

];
