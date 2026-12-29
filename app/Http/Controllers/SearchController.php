<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function landing(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:255',
            'category' => 'nullable|integer|min:1',
            'all' => 'nullable|boolean',
        ]);

        $browsing = $request->anyFilled(['q', 'city', 'category']) || $request->boolean('all');
        if (! $request->user()) {
            if ($browsing) {
                return redirect()->guest(route('login'));
            }

            return view('welcome', [
                'cities' => collect(['Safi', 'Casablanca', 'Rabat', 'Agadir', 'Marrakech']),
                'categories' => collect(),
                'items' => collect(),
                'browsing' => false,
            ]);
        }

        $active = Annonce::where('status', 'active');
        $cities = (clone $active)->distinct()->orderBy('location')->pluck('location');
        if ($request->filled('city') && ! $cities->contains($filters['city'])) {
            $cities->push($filters['city']);
        }
        $categories = \App\Models\Category::orderBy('name')->get();
        if ($request->filled('q')) {
            $term = '%'.$filters['q'].'%';
            $active->where(fn ($query) => $query->whereLike('title', $term)
                ->orWhereLike('description', $term));
        }
        if ($request->filled('city')) {
            $active->where('location', $filters['city']);
        }
        if ($request->filled('category')) {
            $active->where('category_id', $filters['category']);
        }

        $active->with('images')->latest()->orderByDesc('id');
        $items = $browsing ? $active->simplePaginate(12)->withQueryString()->fragment('finds')
            : $active->limit(4)->get();

        return view('welcome', compact('items', 'cities', 'categories', 'browsing'));
    }

    public function search(Request $request)
    {
        $word = $request->input('q', '');
        $categoryId = $request->input('category', '');

        $result = [];
        $categories = \App\Models\Category::all();

        if (! empty($word) || ! empty($categoryId)) {
            $query = Annonce::where('status', 'active');

            if (! empty($word)) {
                $query->where(function ($q) use ($word) {
                    $q->where('title', 'LIKE', '%'.$word.'%')->orWhere('description', 'LIKE', '%'.$word.'%');
                });
            }

            if (! empty($categoryId)) {
                $query->where('category_id', $categoryId);
            }

            $result = $query->with(['user', 'images', 'category'])
                // CASE forces boosted (1) to show before normal/NULLs (0) in PostgreSQL
                ->orderByRaw('CASE WHEN boosted_until > NOW() THEN 1 ELSE 0 END DESC')
                ->latest()
                ->paginate(12);
        }

        return view('search', ['annonces' => $result, 'query' => $word, 'categories' => $categories, 'selectedCategory' => $categoryId]);
    }
}
