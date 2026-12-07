<?php

namespace App\Mcp\Tools\News;

use App\Mcp\Support\Presenter;
use App\Models\News;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Ritira una news pubblicata o programmata riportandola in bozza: sparisce dall\'app mobile ma non viene eliminata.')]
class UnpublishNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $news = News::find($data['id']);

        if (! $news) {
            return Response::error("News {$data['id']} non trovata.");
        }

        $news->published_at = null;
        $news->save();

        return Response::json(Presenter::news($news->fresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID della news.')->required(),
        ];
    }
}
