<?php

namespace App\Mcp\Tools\News;

use App\Mcp\Support\Presenter;
use App\Mcp\Support\RemoteFile;
use App\Mcp\Support\Translations;
use App\Models\News;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use RuntimeException;

#[Description('Crea una news per l\'app mobile, sempre come BOZZA: per renderla visibile usa poi publish-news. Il contenuto si scrive in Markdown (o HTML). L\'immagine, opzionale, viene scaricata da un URL https; la miniatura è generata in automatico.')]
class CreateNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            ...Translations::rules('title', required: true, max: 255),
            ...Translations::rules('content', required: true),
            'image_url' => ['sometimes', 'nullable', 'url:https'],
        ]);

        $news = new News;
        Translations::apply($news, 'title', $data['title']);
        Translations::apply($news, 'content', $data['content'], Translations::richText(...));
        $news->published_at = null;

        if (filled($data['image_url'] ?? null)) {
            try {
                $news->image = RemoteFile::download($data['image_url'], 'news', 'jpg', ['image/']);
            } catch (RuntimeException $e) {
                return Response::error('Immagine: '.$e->getMessage());
            }
        }

        $news->save();

        return Response::json(Presenter::news($news->fresh(), withContent: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => Translations::schema($schema, 'Titolo della news per lingua (max 255 caratteri).')->required(),
            'content' => Translations::schema($schema, 'Contenuto della news per lingua, in Markdown (o HTML).')->required(),
            'image_url' => $schema->string()->format('uri')->description('URL https di un\'immagine (jpg, png, webp) da usare come copertina.'),
        ];
    }
}
