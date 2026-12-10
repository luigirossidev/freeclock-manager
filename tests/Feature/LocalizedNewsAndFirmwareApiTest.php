<?php

namespace Tests\Feature;

use App\Models\DeviceCode;
use App\Models\FirmwareFile;
use App\Models\FirmwareRelease;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalizedNewsAndFirmwareApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string|null, 1: string}>
     */
    public static function languageProvider(): array
    {
        return [
            'italiano' => ['it', 'it'],
            'inglese' => ['en', 'en'],
            'spagnolo' => ['es', 'es'],
            'spagnolo regionale' => ['es-ES', 'es'],
            'lingua non supportata' => ['fr', 'it'],
            'nessuna lingua' => [null, 'it'],
        ];
    }

    #[DataProvider('languageProvider')]
    public function test_news_are_returned_in_the_requested_language(?string $lang, string $expectedLocale): void
    {
        $news = $this->createNews([
            'it' => 'Notizia',
            'en' => 'News',
            'es' => 'Noticia',
        ]);

        $this->getJson(route('api.news.index', ['lang' => $lang]))
            ->assertOk()
            ->assertJsonPath('data.0.title', $news->getTranslation('title', $expectedLocale))
            ->assertJsonPath('data.0.summary', 'Testo '.$expectedLocale);

        $this->getJson(route('api.news.show', ['id' => $news->id, 'lang' => $lang]))
            ->assertOk()
            ->assertJsonPath('title', $news->getTranslation('title', $expectedLocale))
            ->assertJsonPath('content', '<p>Testo '.$expectedLocale.'</p>');
    }

    public function test_news_without_spanish_translation_fall_back_to_italian(): void
    {
        $news = $this->createNews(['it' => 'Notizia', 'en' => 'News']);

        $this->getJson(route('api.news.show', ['id' => $news->id, 'lang' => 'es']))
            ->assertOk()
            ->assertJsonPath('title', 'Notizia');
    }

    #[DataProvider('languageProvider')]
    public function test_firmware_notes_are_returned_in_the_requested_language(?string $lang, string $expectedLocale): void
    {
        $release = FirmwareRelease::factory()->published()->create([
            'name' => ['it' => 'Orologio', 'en' => 'Clock', 'es' => 'Reloj'],
            'version' => 120,
            'notes' => ['it' => 'Novità', 'en' => 'What\'s new', 'es' => 'Novedades'],
        ]);
        FirmwareFile::factory()->for($release, 'release')->for(DeviceCode::factory()->state(['code' => 'FC01']))->create();

        $this->getJson('/api/fw/ver_mobile?'.http_build_query(['device' => 'FC01', 'lang' => $lang]))
            ->assertOk()
            ->assertExactJson([
                'latest' => 120,
                'notes' => $release->getTranslation('notes', $expectedLocale),
            ]);
    }

    /**
     * @param  array<string, string>  $titles
     */
    private function createNews(array $titles): News
    {
        $contents = collect($titles)->mapWithKeys(fn (string $title, string $locale) => [$locale => '<p>Testo '.$locale.'</p>'])->all();

        return News::create([
            'title' => $titles,
            'content' => $contents,
            'published_at' => now()->subDay(),
        ]);
    }
}
