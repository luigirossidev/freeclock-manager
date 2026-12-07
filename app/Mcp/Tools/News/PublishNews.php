<?php

namespace App\Mcp\Tools\News;

use App\Mcp\Support\Presenter;
use App\Models\News;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Pubblica una news nell\'app mobile: subito, oppure programmata a una data futura (published_at). Usala solo quando l\'utente chiede esplicitamente di pubblicare.')]
class PublishNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $news = News::find($data['id']);

        if (! $news) {
            return Response::error("News {$data['id']} non trovata.");
        }

        $news->published_at = filled($data['published_at'] ?? null)
            ? Carbon::parse($data['published_at'])->setTimezone(config('app.timezone'))
            : now();
        $news->save();

        return Response::json(Presenter::news($news->fresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID della news.')->required(),
            'published_at' => $schema->string()->format('date-time')->description('Data/ora ISO 8601 di pubblicazione. Omessa = adesso; nel futuro = programmata.'),
        ];
    }
}
