<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Annonce;
use App\Models\Image;
use App\Models\Category;

class AnnonceController extends Controller
{
    public function publish(Request $request) {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['image' , 'max:10240'],
        ]);

        $annonce = Annonce::create([
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'price' => $validated['price'],
            'description' => $validated['description'],
            'location' => $validated['location'],
            'category_id' => $validated['category_id'],
        ]);

        if ($request->hasFile('images')) {
            foreach($request->file('images') as $file) {
                $path = $file->store('annonces', 'public');
                
                Image::create([
                    'annonce_id' => $annonce->id,
                    'file_path' => $path,
                ]);
            }
            
        }

        return redirect('/home')->with('status', 'Listing published.');
    }


    public function info($id)
    {
        $annonce = Annonce::with(['images', 'category', 'user'])->findOrFail($id);
        $active = Annonce::where('status', 'active');
        $cities = (clone $active)->distinct()->orderBy('location')->pluck('location');
        $unread = \App\Models\Message::where('receiver_id', auth()->id())
            ->where('is_read', false)->exists();
        $similar = $active->whereKeyNot($annonce->id)
            ->where('category_id', $annonce->category_id)
            ->with('images')->latest()->orderByDesc('id')->limit(4)->get();

        return view('product', compact('annonce', 'cities', 'unread', 'similar'));
    }

    public function markAsSold($id){
        $annonce = Annonce::where('user_id', auth()->id())->findOrFail($id);

        abort_if($annonce->status === 'suspended', 403);
        $annonce->update([
            'status' => 'sold'
        ]);

        return back()->with('status', 'Marked as sold.');
    }

    public function markAsActive($id){
        $annonce = Annonce::where('user_id', auth()->id())->findOrFail($id);

        if($annonce->status == "suspended"){
            return back()->with('error' , 'your product is suspended you Can NOT activate it!');
        }

        $annonce->update([
            'status' => 'active'
        ]);
        
        return back()->with('status', 'Listing is active again.');
    }


    public function delete($id){
        $annonce = Annonce::where('user_id', auth()->id())->findOrFail($id);

        $annonce->delete();

        return back()->with('status', 'Listing deleted.');
    }

    public function edit($id) {
        $annonce = Annonce::where('user_id', auth()->id())->findOrFail($id);
        $categories = Category::all();

        return view('edit', compact('annonce', 'categories'));
    }

    public function update(Request $request, $id) {
        $annonce = Annonce::where('user_id', auth()->id())->findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => ['image', 'max:10240'],
            'photos' => ['sometimes', 'array', 'max:5'],
            'photos.*' => ['required', 'string', 'distinct', 'regex:/^(old|new)-[0-9]+$/'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($annonce, $validated, $request) {
            $annonce->update(collect($validated)->except(['photos', 'images'])->all());
            if (!isset($validated['photos'])) {
                return;
            }
            $existing = $annonce->images()->lockForUpdate()->get();
            $paths = $existing->pluck('file_path', 'id');
            $uploads = $request->file('images', []);
            foreach ($validated['photos'] as $token) {
                [$kind, $key] = explode('-', $token);
                if ($kind === 'old' ? !$paths->has($key) : !isset($uploads[$key])) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['photos' => 'Reload the listing and check your photos.']);
                }
            }
            // The first image by ID is the cover. Reuse the existing slots in display order.
            foreach (array_values($validated['photos']) as $position => $token) {
                [$kind, $key] = explode('-', $token);
                $path = $kind === 'old' ? $paths[$key] : $uploads[$key]->store('annonces', 'public');
                $slot = $existing->get($position) ?? $annonce->images()->make();
                $slot->file_path = $path;
                $slot->save();
            }
            foreach ($existing->slice(count($validated['photos'])) as $unused) {
                $unused->delete();
            }
        });

        return redirect('/my-listings')->with('status', 'Listing updated.');
    }
}
