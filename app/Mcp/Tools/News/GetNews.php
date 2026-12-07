<?php

namespace App\Mcp\Tools\News;

use App\Mcp\Support\Presenter;
use App\Models\News;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Restituisce una news completa: titolo e contenuto (HTML) in tutte le lingue, stato, data di pubblicazione e immagine.')]
class GetNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $news = News::find($data['id']);

        if (! $news) {
            return Response::error("News {$data['id']} non trovata.");
        }

        return Response::json(Presenter::news($news, withContent: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID della news.')->required(),
        ];
    }
}
