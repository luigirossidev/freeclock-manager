<?php

namespace Tests\Feature;

use App\Mcp\Servers\FreeClockServer;
use App\Mcp\Tools\Firmware\CreateFirmware;
use App\Mcp\Tools\Firmware\GetFirmware;
use App\Mcp\Tools\Firmware\ListDeviceCodes;
use App\Mcp\Tools\Firmware\ListFirmware;
use App\Mcp\Tools\Firmware\SetFirmwareActive;
use App\Mcp\Tools\Firmware\SetFirmwareFile;
use App\Mcp\Tools\Firmware\UpdateFirmware;
use App\Mcp\Tools\News\CreateNews;
use App\Mcp\Tools\News\GetNews;
use App\Mcp\Tools\News\ListNews;
use App\Mcp\Tools\News\PublishNews;
use App\Mcp\Tools\News\UnpublishNews;
use App\Mcp\Tools\News\UpdateNews;
use App\Models\DeviceCode;
use App\Models\FirmwareRelease;
use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['freeclock.admin_email_domain' => '@freeclock.test']);
        $this->user = User::factory()->create(['email' => 'admin@freeclock.test']);

        Storage::fake('public');
        Http::fake([
            'https://files.test/image.png' => Http::response($this->pngBytes(), 200),
            'https://files.test/firmware.bin' => Http::response(str_repeat("\x00\xE9", 512), 200),
            'https://files.test/missing.bin' => Http::response('', 404),
        ]);
    }

    public function test_server_exposes_news_and_firmware_tools_without_delete(): void
    {
        FreeClockServer::actingAs($this->user)->tools()->assertRegistered([
            ListNews::class, GetNews::class, CreateNews::class, UpdateNews::class, PublishNews::class, UnpublishNews::class,
            ListFirmware::class, GetFirmware::class, CreateFirmware::class, UpdateFirmware::class, SetFirmwareFile::class,
            SetFirmwareActive::class, ListDeviceCodes::class,
        ]);

        $names = collect((new \ReflectionClass(FreeClockServer::class))->getDefaultProperties()['tools'])
            ->map(fn (string $tool) => app($tool)->name());
        $this->assertEmpty($names->filter(fn (string $name) => str_contains($name, 'delete')));
    }

    public function test_news_lifecycle(): void
    {
        $response = FreeClockServer::actingAs($this->user)->tool(CreateNews::class, [
            'title' => ['it' => 'Nuovo firmware disponibile', 'en' => 'New firmware available'],
            'content' => ['it' => "## Novità\n\nOra con **sveglia** <script>alert(1)</script>", 'en' => 'Now with an **alarm**'],
            'image_url' => 'https://files.test/image.png',
        ]);
        $response->assertOk()->assertSee(['"status":"draft"', 'Nuovo firmware disponibile']);

        $news = News::latest('id')->firstOrFail();
        $this->assertNull($news->published_at);
        $this->assertStringContainsString('<h2>Novità</h2>', $news->getTranslation('content', 'it'));
        $this->assertStringContainsString('<strong>sveglia</strong>', $news->getTranslation('content', 'it'));
        $this->assertStringNotContainsString('<script', $news->getTranslation('content', 'it'));
        $this->assertStringStartsWith('news/', $news->image);
        Storage::disk('public')->assertExists($news->image);
        $this->assertNotNull($news->thumbnail, 'Il thumbnail deve essere generato dall\'observer');

        // modifica parziale: aggiunge lo spagnolo, rimuove l'inglese, l'italiano resta
        FreeClockServer::actingAs($this->user)->tool(UpdateNews::class, [
            'id' => $news->id,
            'title' => ['es' => 'Nuevo firmware disponible', 'en' => ''],
        ])->assertOk();
        $this->assertSame(
            ['it' => 'Nuovo firmware disponibile', 'es' => 'Nuevo firmware disponible'],
            $news->fresh()->getTranslations('title'),
        );

        // programmata
        FreeClockServer::actingAs($this->user)->tool(PublishNews::class, [
            'id' => $news->id, 'published_at' => now()->addDay()->toIso8601String(),
        ])->assertOk()->assertSee('"status":"scheduled"');

        // pubblicata subito, visibile nelle API dell'app
        FreeClockServer::actingAs($this->user)->tool(PublishNews::class, ['id' => $news->id])
            ->assertOk()->assertSee('"status":"published"');
        $this->getJson('/api/news?lang=es')->assertJsonPath('data.0.title', 'Nuevo firmware disponible');

        FreeClockServer::actingAs($this->user)->tool(ListNews::class, ['status' => 'published'])
            ->assertOk()->assertSee('"total":1');
        FreeClockServer::actingAs($this->user)->tool(GetNews::class, ['id' => $news->id])
            ->assertOk()->assertSee('content_html');

        // ritirata in bozza
        FreeClockServer::actingAs($this->user)->tool(UnpublishNews::class, ['id' => $news->id])
            ->assertOk()->assertSee('"status":"draft"');
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
    }

    public function test_create_news_requires_italian(): void
    {
        FreeClockServer::actingAs($this->user)->tool(CreateNews::class, [
            'title' => ['en' => 'Only English'],
            'content' => ['en' => 'Text'],
        ])->assertHasErrors();

        $this->assertSame(0, News::count());
    }

    public function test_firmware_release_lifecycle(): void
    {
        DeviceCode::factory()->create(['code' => 'FC01']);
        DeviceCode::factory()->create(['code' => 'FC02']);

        // bozza senza file: solo i dettagli del rilascio
        FreeClockServer::actingAs($this->user)->tool(CreateFirmware::class, [
            'name' => ['it' => 'FreeClock v2'],
            'version' => 2,
            'notes' => ['it' => '- Corretto bug orario'],
        ])->assertOk()->assertSee(['"is_active":false', '"files":[]']);

        $release = FirmwareRelease::firstOrFail();
        $this->assertStringContainsString('<li>Corretto bug orario</li>', $release->getTranslation('notes', 'it'));

        // senza file non si può pubblicare
        FreeClockServer::actingAs($this->user)->tool(SetFirmwareActive::class, ['id' => $release->id, 'active' => true])
            ->assertHasErrors();
        $this->assertFalse($release->fresh()->is_active);

        // device code non registrato
        FreeClockServer::actingAs($this->user)->tool(SetFirmwareFile::class, [
            'id' => $release->id, 'device_code' => 'XX99', 'bin_url' => 'https://files.test/firmware.bin',
        ])->assertHasErrors(['FC01, FC02']);

        // download fallito: nessun file associato
        FreeClockServer::actingAs($this->user)->tool(SetFirmwareFile::class, [
            'id' => $release->id, 'device_code' => 'FC01', 'bin_url' => 'https://files.test/missing.bin',
        ])->assertHasErrors();
        $this->assertSame(0, $release->files()->count());

        FreeClockServer::actingAs($this->user)->tool(SetFirmwareFile::class, [
            'id' => $release->id, 'device_code' => 'FC01', 'bin_url' => 'https://files.test/firmware.bin',
        ])->assertOk()->assertSee('"device_code":"FC01"');

        // un secondo file per lo stesso device code sostituisce il precedente
        $previousBin = $release->files()->value('bin_file');
        FreeClockServer::actingAs($this->user)->tool(SetFirmwareFile::class, [
            'id' => $release->id, 'device_code' => 'FC01', 'bin_url' => 'https://files.test/firmware.bin',
        ])->assertOk();
        $this->assertSame(1, $release->files()->count());
        $this->assertNotSame($previousBin, $release->files()->value('bin_file'));
        Storage::disk('public')->assertMissing($previousBin);
        Storage::disk('public')->assertExists($release->files()->value('bin_file'));

        // non ancora distribuito via OTA
        $this->get('/api/fw/ver?device=FC01')->assertSee('No firmware found');

        FreeClockServer::actingAs($this->user)->tool(SetFirmwareActive::class, ['id' => $release->id, 'active' => true])
            ->assertOk()->assertSee('"ota_version_now_served":{"FC01":2}');
        $this->get('/api/fw/ver?device=FC01')->assertSee('2');
        $this->get('/api/fw/ver?device=FC02')->assertSee('No firmware found');

        FreeClockServer::actingAs($this->user)->tool(UpdateFirmware::class, [
            'id' => $release->id, 'name' => ['en' => 'FreeClock v2 EN'],
        ])->assertOk();
        $this->assertSame('FreeClock v2 EN', $release->fresh()->getTranslation('name', 'en'));

        FreeClockServer::actingAs($this->user)->tool(ListFirmware::class, ['device_code' => 'FC01'])
            ->assertOk()->assertSee('"total":1');
        FreeClockServer::actingAs($this->user)->tool(ListFirmware::class, ['device_code' => 'FC02'])
            ->assertOk()->assertSee('"total":0');
        FreeClockServer::actingAs($this->user)->tool(GetFirmware::class, ['id' => $release->id])
            ->assertOk()->assertSee('notes_html');
        FreeClockServer::actingAs($this->user)->tool(ListDeviceCodes::class)
            ->assertOk()->assertSee(['FC01', 'FC02']);
    }

    public function test_create_firmware_with_files_and_duplicate_version(): void
    {
        DeviceCode::factory()->create(['code' => 'FC01']);
        DeviceCode::factory()->create(['code' => 'FC02']);

        FreeClockServer::actingAs($this->user)->tool(CreateFirmware::class, [
            'name' => ['it' => 'FreeClock v3'],
            'version' => 3,
            'files' => [
                ['device_code' => 'FC01', 'bin_url' => 'https://files.test/firmware.bin'],
                ['device_code' => 'FC02', 'bin_url' => 'https://files.test/firmware.bin'],
            ],
        ])->assertOk()->assertSee(['"device_code":"FC01"', '"device_code":"FC02"', '"is_active":false']);

        // versione già esistente
        FreeClockServer::actingAs($this->user)->tool(CreateFirmware::class, [
            'name' => ['it' => 'Doppione'], 'version' => 3,
        ])->assertHasErrors();

        // un download fallito annulla tutto il rilascio e rimuove i file già scaricati
        FreeClockServer::actingAs($this->user)->tool(CreateFirmware::class, [
            'name' => ['it' => 'Rotto'], 'version' => 4,
            'files' => [
                ['device_code' => 'FC01', 'bin_url' => 'https://files.test/firmware.bin'],
                ['device_code' => 'FC02', 'bin_url' => 'https://files.test/missing.bin'],
            ],
        ])->assertHasErrors();

        $this->assertSame(1, FirmwareRelease::count());
        $this->assertCount(2, Storage::disk('public')->files('firmware'));
    }

    public function test_http_endpoint_requires_oauth_token(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => []])
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate');
    }

    public function test_full_oauth_flow(): void
    {
        $token = $this->obtainAccessToken($this->user);

        $headers = ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json, text/event-stream'];

        $init = $this->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'test', 'version' => '1']],
        ], $headers);
        $init->assertOk()->assertJsonPath('result.serverInfo.name', 'FreeClock Manager');

        $sessionHeaders = $headers + array_filter(['MCP-Session-Id' => $init->headers->get('MCP-Session-Id')]);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], $sessionHeaders)
            ->assertOk()
            ->assertJsonFragment(['name' => 'publish-news']);

    }

    public function test_user_outside_admin_domain_is_forbidden(): void
    {
        // token OAuth valido, ma l'utente non può accedere al pannello admin
        $outsider = User::factory()->create(['email' => 'someone@other.test']);
        $outsiderToken = $this->obtainAccessToken($outsider);

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => []], [
            'Authorization' => "Bearer {$outsiderToken}", 'Accept' => 'application/json, text/event-stream',
        ])->assertForbidden();
    }

    /**
     * Simula ciò che fa un client MCP (es. Claude): registrazione dinamica, consenso, scambio del codice PKCE.
     */
    private function obtainAccessToken(User $user): string
    {
        $redirect = 'https://claude.ai/api/mcp/auth_callback';

        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'Claude', 'redirect_uris' => [$redirect],
        ])->assertSuccessful()->json('client_id');

        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        // login nel pannello (guard web), come farebbe l'utente nel browser
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $this->actingAs($user, 'web');
        $this->get('/oauth/authorize?'.http_build_query([
            'client_id' => $clientId, 'redirect_uri' => $redirect, 'response_type' => 'code',
            'scope' => 'mcp:use', 'state' => 'xyz', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
        ]))->assertOk();

        $approve = $this->post('/oauth/authorize', [
            'state' => 'xyz', 'client_id' => $clientId, 'auth_token' => session('authToken'),
        ]);
        parse_str(parse_url($approve->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query, 'Il consenso deve restituire un authorization code');

        $token = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code', 'client_id' => $clientId, 'redirect_uri' => $redirect,
            'code_verifier' => $verifier, 'code' => $query['code'],
        ])->assertOk()->json('access_token');

        // le richieste successive devono autenticarsi solo col token
        auth()->forgetGuards();
        $this->flushSession();

        return $token;
    }

    private function pngBytes(): string
    {
        $image = imagecreatetruecolor(600, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 160, 0));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
