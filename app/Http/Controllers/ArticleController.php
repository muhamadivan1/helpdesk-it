<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Basis pengetahuan: semua pengguna membaca artikel terbit,
 * teknisi & admin menulis dan mengelola.
 */
class ArticleController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $q = $request->string('q')->toString();

        $articles = Article::query()
            ->with('category:id,name')
            ->when(! $user->isStaff(), fn ($query) => $query->published())
            ->when($request->integer('category'), fn ($query, $c) => $query->where('category_id', $c))
            ->search($q)
            ->orderByDesc('is_published')->orderByDesc('views')
            ->paginate(12)->withQueryString()
            ->through(fn (Article $a) => [
                'title' => $a->title,
                'slug' => $a->slug,
                'excerpt' => Str::limit(strip_tags(Str::markdown($a->body)), 140),
                'category' => $a->category?->name,
                'views' => $a->views,
                'is_published' => $a->is_published,
                'updated_at' => $a->updated_at->toIso8601String(),
            ]);

        return Inertia::render('Knowledge/Index', [
            'articles' => $articles,
            'filters' => ['q' => $q, 'category' => $request->integer('category') ?: null],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Article $article): Response
    {
        abort_unless($article->is_published || $request->user()->isStaff(), 404);
        $article->increment('views');
        $article->load('category:id,name', 'author:id,name');

        return Inertia::render('Knowledge/Show', [
            'article' => [
                'title' => $article->title,
                'slug' => $article->slug,
                // Markdown dirender di server; HTML mentah dari penulis dibuang (cegah XSS)
                'html' => Str::markdown($article->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                'category' => $article->category?->name,
                'author' => $article->author->name,
                'views' => $article->views,
                'is_published' => $article->is_published,
                'updated_at' => $article->updated_at->toIso8601String(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Knowledge/Form', ['article' => null, 'categories' => Category::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $article = Article::create($request->validated() + ['author_id' => $request->user()->id]);

        return redirect()->route('kb.show', $article)->with('success', 'Artikel disimpan.');
    }

    public function edit(Article $article): Response
    {
        return Inertia::render('Knowledge/Form', [
            'article' => $article->only('title', 'slug', 'category_id', 'body', 'is_published'),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $article->update($request->validated());

        return redirect()->route('kb.show', $article)->with('success', 'Artikel diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('kb.index')->with('success', 'Artikel dihapus.');
    }
}
