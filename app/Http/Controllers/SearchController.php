<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function discover(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer|min:1',
            'city' => 'nullable|string|max:255',
            'min' => 'nullable|numeric|min:0',
            'max' => 'nullable|numeric|min:0',
            'sort' => 'nullable|in:newest,low,high',
            'saved' => ['nullable', 'string', 'max:8000', 'regex:/^\d+(,\d+)*$/'],
        ]);

        $query = Annonce::where('status', 'active');
        $cities = (clone $query)->distinct()->orderBy('location')->pluck('location');
        $categories = \App\Models\Category::orderBy('id')->get();
        $unread = \App\Models\Message::where('receiver_id', $request->user()->id)
            ->where('is_read', false)->exists();

        if ($request->filled('q')) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->whereLike('title', $term)->orWhereLike('description', $term));
        }
        if ($request->filled('saved')) {
            $query->whereIntegerInRaw('id', explode(',', $filters['saved']));
        }
        if ($request->filled('category')) {
            $query->where('category_id', $filters['category']);
        }
        if ($request->filled('city')) {
            $query->where('location', $filters['city']);
        }
        if ($request->filled('min')) {
            $query->where('price', '>=', $filters['min']);
        }
        if ($request->filled('max')) {
            $query->where('price', '<=', $filters['max']);
        }
        if (in_array($filters['sort'] ?? null, ['low', 'high'])) {
            $query->orderBy('price', $filters['sort'] === 'low' ? 'asc' : 'desc');
        } else {
            $query->orderByRaw('CASE WHEN boosted_until > CURRENT_TIMESTAMP THEN 1 ELSE 0 END DESC');
        }

        $annonces = $query->with('images')->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        return view('home', compact('annonces', 'cities', 'categories', 'unread'));
    }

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
        return redirect()->route('discover', $request->only(['q', 'city', 'category', 'sort', 'min', 'max', 'page']));
    }
}
