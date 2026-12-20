<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Category::with('defaultAgent:id,name')->withCount('tickets')->orderBy('name')->get()
                ->map(fn (Category $c) => $c->only('id', 'name', 'description', 'default_agent_id', 'is_active', 'tickets_count') + [
                    'default_agent' => $c->defaultAgent?->name,
                ]),
            'agents' => User::assignable()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tickets()->exists()) {
            return back()->with('error', 'Kategori sudah dipakai tiket. Nonaktifkan saja.');
        }
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', Rule::unique('categories')->ignore($category)],
            'description' => ['nullable', 'string', 'max:255'],
            'default_agent_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['agent', 'admin'])],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nama', 'default_agent_id' => 'teknisi default']);
    }
}
