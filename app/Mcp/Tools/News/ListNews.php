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
#[Description('Elenca le news dell\'app mobile (dalla più recente), con stato bozza/programmata/pubblicata. Filtri opzionali per stato e testo nel titolo.')]
class ListNews extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:all,draft,scheduled,published'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = News::query()
            ->orderByRaw('published_at IS NULL DESC')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        match ($data['status'] ?? 'all') {
            'draft' => $query->whereNull('published_at'),
            'scheduled' => $query->where('published_at', '>', now()),
            'published' => $query->published(),
            default => null,
        };

        if (filled($data['search'] ?? null)) {
            $query->where('title', 'like', '%'.$data['search'].'%');
        }

        $page = $query->paginate($data['per_page'] ?? 20, page: $data['page'] ?? 1);

        return Response::json([
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'news' => $page->getCollection()->map(fn (News $news) => Presenter::news($news))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(['all', 'draft', 'scheduled', 'published'])->description('Filtro per stato (default: all).'),
            'search' => $schema->string()->description('Testo da cercare nel titolo (qualsiasi lingua).'),
            'page' => $schema->integer()->min(1)->description('Pagina (default 1).'),
            'per_page' => $schema->integer()->min(1)->max(50)->description('Elementi per pagina (default 20, max 50).'),
        ];
    }
}
