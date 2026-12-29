@push('market-head')
    <script defer src="/discover/editor.js"></script>
@endpush
<div class="editor">
    <form id="listing-form" class="fields" action="{{ $annonce ? route('update.listing',$annonce->id) : route('publish.item') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($annonce) @method('PUT') @endif
        <div>
            <div class="line"><b>Photos</b><small id="photo-count"></small></div>
            <div id="photos">
                @foreach($annonce?->images ?? [] as $image)
                    <img data-existing="{{ $image->id }}" src="{{ asset('storage/'.$image->file_path) }}" alt="">
                @endforeach
            </div>
            <input id="upload" type="file" name="images[]" accept="image/*" multiple aria-label="Choose photos">
            <small id="photo-help" aria-live="polite">Add up to 5 photos. Drag to reorder or use the arrow keys.</small>
        </div>
        <label>Title<input required name="title" maxlength="255" value="{{ old('title',$annonce?->title) }}" placeholder="What are you selling?"></label>
        <div class="pair">
            <label>Category<select name="category_id" required>
                <option value="">Choose a category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id',$annonce?->category_id)==$category->id)>{{ $category->name }}</option>
                @endforeach
            </select></label>
            <label>Price (€)<input name="price" type="number" min="0" step="0.01" required value="{{ old('price',$annonce?->price) }}" placeholder="0.00"></label>
        </div>
        <label>Description<textarea name="description" required rows="3" placeholder="Describe the condition and what’s included.">{{ old('description',$annonce?->description) }}</textarea></label>
        <label>Location<input name="location" required maxlength="255" list="places" value="{{ old('location',$annonce?->location) }}" placeholder="City"></label>
        <datalist id="places">
            @foreach($cities->merge(['Safi','Rabat','Agadir','Casablanca','Marrakech'])->unique() as $city)<option value="{{ $city }}"></option>@endforeach
        </datalist>
        <div class="line publish"><button class="pill solid">{{ $annonce ? 'Save changes' : 'Publish listing →' }}</button><a href="{{ $annonce ? '/my-listings' : '/home' }}">Cancel</a></div>
    </form>
    <aside class="preview">
        <h2>Live preview <span>✦</span></h2>
        <div class="sheet">
            <div class="photo">
                <img src="{{ $annonce?->coverUrl() ?? '/discover/placeholder.svg' }}" alt="Listing cover">
                <span class="preview-heart"><x-discover-icon name="heart"/></span>
            </div>
            <div class="caption"><h2>Your listing</h2><b>0 €</b></div>
            <small><x-discover-icon name="pin"/><span>Your city</span> · {{ $annonce ? 'Preview' : 'Just now' }}</small>
        </div>
        <p>This is how your item will appear on Discover.</p>
    </aside>
</div>
