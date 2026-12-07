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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use RuntimeException;

#[IsIdempotent]
#[Description('Modifica una news esistente (anche già pubblicata). Si aggiornano solo i campi e le lingue passati; una stringa vuota rimuove la traduzione di quella lingua (non quella italiana). Non cambia lo stato di pubblicazione: per quello usa publish-news / unpublish-news.')]
class UpdateNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            ...Translations::rules('title', required: false, max: 255),
            ...Translations::rules('content', required: false),
            'image_url' => ['sometimes', 'nullable', 'url:https'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);

        $news = News::find($data['id']);

        if (! $news) {
            return Response::error("News {$data['id']} non trovata.");
        }

        if (isset($data['title'])) {
            Translations::apply($news, 'title', $data['title']);
        }

        if (isset($data['content'])) {
            Translations::apply($news, 'content', $data['content'], Translations::richText(...));
        }

        if (filled($data['image_url'] ?? null)) {
            try {
                $news->image = RemoteFile::download($data['image_url'], 'news', 'jpg', ['image/']);
            } catch (RuntimeException $e) {
                return Response::error('Immagine: '.$e->getMessage());
            }
        } elseif ($data['remove_image'] ?? false) {
            $news->image = null;
        }

        $news->save();

        return Response::json(Presenter::news($news->fresh(), withContent: true));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('ID della news.')->required(),
            'title' => Translations::schema($schema, 'Nuovo titolo, solo per le lingue da cambiare.'),
            'content' => Translations::schema($schema, 'Nuovo contenuto in Markdown (o HTML), solo per le lingue da cambiare. Sostituisce l\'intero testo di quella lingua.'),
            'image_url' => $schema->string()->format('uri')->description('URL https di una nuova immagine di copertina.'),
            'remove_image' => $schema->boolean()->description('true per togliere l\'immagine (ignorato se passi image_url).'),
        ];
    }
}
