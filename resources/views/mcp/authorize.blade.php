<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Autorizza {{ $client->name }} – {{ config('app.name') }}</title>
    {{-- Pagina di consenso OAuth per i client MCP: stili inline, nessuna dipendenza da Vite o CDN esterne --}}
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f4f4f5; --card: #ffffff; --text: #18181b; --muted: #71717a; --border: #e4e4e7;
            --primary: #f59e0b; --primary-hover: #d97706; --primary-text: #18181b; --soft: #fafafa;
        }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #09090b; --card: #18181b; --text: #fafafa; --muted: #a1a1aa; --border: #27272a; --soft: #111113; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem;
               background: var(--bg); color: var(--text); font: 15px/1.5 ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        .card { width: 100%; max-width: 26rem; background: var(--card); border: 1px solid var(--border); border-radius: .75rem;
                padding: 1.75rem; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .icon { display: flex; justify-content: center; margin-bottom: 1rem; color: var(--primary); }
        .icon img { width: 3rem; height: 3rem; object-fit: contain; border-radius: .375rem; }
        h1 { margin: 0 0 .5rem; font-size: 1.35rem; text-align: center; }
        p { margin: 0; }
        .muted { color: var(--muted); font-size: .875rem; text-align: center; }
        .redirect { margin-top: .5rem; font-size: .75rem; word-break: break-all; }
        .box { margin: 1.25rem 0; padding: .9rem 1rem; border: 1px solid var(--border); border-radius: .5rem; background: var(--soft); }
        .box .label { color: var(--muted); font-size: .8rem; }
        .box .value { font-weight: 600; }
        ul { margin: .5rem 0 0; padding-left: 1.1rem; color: var(--muted); font-size: .875rem; }
        .actions { display: flex; gap: .75rem; }
        .actions form { flex: 1; margin: 0; }
        button { width: 100%; height: 2.6rem; border-radius: .5rem; font: inherit; font-weight: 600; cursor: pointer; }
        .secondary { background: transparent; color: var(--text); border: 1px solid var(--border); }
        .secondary:hover { background: var(--soft); }
        .primary { background: var(--primary); color: var(--primary-text); border: 1px solid var(--primary); }
        .primary:hover { background: var(--primary-hover); }
        button:disabled { opacity: .6; cursor: default; }
    </style>
</head>
<body>
<main class="card">
    <div class="icon">
        @if ($client->logo_uri ?? null)
            <img src="{{ $client->logo_uri }}" alt="{{ $client->name }}">
        @else
            <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.618 5.984A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.031 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        @endif
    </div>

    <h1>Autorizzare {{ $client->name }}?</h1>
    <p class="muted">L'applicazione potrà gestire, a tuo nome, l'archivio firmware e le news dell'app mobile di {{ config('app.name') }}.</p>

    @php($redirectUri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null))
    @if ($redirectUri)
        <p class="muted redirect">Verrai reindirizzato a: {{ $redirectUri }}</p>
    @endif

    <div class="box">
        <div class="label">Accesso effettuato come</div>
        <div class="value">{{ $user->email }}</div>
        <ul>
            <li>leggere, creare e modificare news e firmware</li>
            <li>pubblicare o ritirare news e firmware</li>
            <li>non può eliminare nulla (solo dal pannello admin)</li>
        </ul>
    </div>

    <div class="actions">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="secondary">Annulla</button>
        </form>

        <form method="POST" action="{{ route('passport.authorizations.approve') }}" id="authorizeForm">
            @csrf
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="primary" id="authorizeButton">Autorizza</button>
        </form>
    </div>
</main>

<script>
    document.getElementById('authorizeForm').addEventListener('submit', function () {
        var button = document.getElementById('authorizeButton');
        button.disabled = true;
        button.textContent = 'Autorizzazione…';
    });
</script>
</body>
</html>
