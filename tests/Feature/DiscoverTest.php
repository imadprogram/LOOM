<?php

use App\Models\Annonce;
use App\Models\Category;
use App\Models\Image;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

test('discover requires a signed-in user', function () {
    $this->get('/home')->assertRedirect(route('login'));
});

test('discover renders demo photos, saved controls and product transition targets', function () {
    $this->withoutVite()->actingAs((new User(['first_name'=>'Imad']))->forceFill(['id'=>2]));
    $item = (new Annonce(['title'=>'Admin Premium Item 4', 'price'=>'199.50', 'location'=>'Safi']))
        ->forceFill(['id'=>9, 'created_at'=>now(), 'boosted_until'=>now()->addDay()])
        ->setRelation('images', collect());
    $category = (new Category(['name'=>'Electronics']))->forceFill(['id'=>1]);

    $this->view('home', [
        'errors'=>new Illuminate\Support\ViewErrorBag,
        'annonces'=>new LengthAwarePaginator([$item], 1, 20),
        'categories'=>collect([$category]),
        'cities'=>collect(['Safi']),
        'unread'=>true,
    ])->assertSee('discover/1.webp')->assertSee('view-transition-name:listing-9')
        ->assertSee('data-id="9"', false)->assertSee('Electronics')->assertSee('Featured')
        ->assertSee('199.50 €')->assertSee(route('product.details', 9));
});

test('uploaded photos take priority and missing covers get a placeholder', function () {
    $item = (new Annonce(['title'=>'Bicycle']))->setRelation('images', collect());
    expect($item->coverUrl())->toEndWith('/discover/placeholder.svg');
    $item->setRelation('images', collect([(new Image)->forceFill(['file_path'=>'annonces/bike.jpg'])]));
    expect($item->coverUrl())->toEndWith('/storage/annonces/bike.jpg');
});

test('discover offers a reset for empty results', function () {
    $this->withoutVite()->actingAs((new User(['first_name'=>'Imad']))->forceFill(['id'=>2]));
    $this->view('home', [
        'errors'=>new Illuminate\Support\ViewErrorBag,
        'annonces'=>new LengthAwarePaginator([], 0, 20),
        'categories'=>collect(),
        'cities'=>collect(),
        'unread'=>false,
    ])->assertSee('No listings found')->assertSee('Browse all items');
});

test('discover restores the selected city and price order from the URL', function () {
    request()->merge(['city' => 'Safi', 'sort' => 'low']);
    $this->withoutVite()->actingAs((new User(['first_name' => 'Imad']))->forceFill(['id' => 2]));
    $this->view('home', [
        'errors' => new Illuminate\Support\ViewErrorBag,
        'annonces' => new LengthAwarePaginator([], 0, 20),
        'categories' => collect(),
        'cities' => collect(['Rabat', 'Safi']),
        'unread' => false,
    ])->assertSee('value="Safi" aria-pressed="true"', false)
        ->assertSee('value="low" aria-pressed="true"', false)
        ->assertSee('name="city" form="browse" value="Safi"', false)
        ->assertSee('name="sort" form="browse" value="low"', false);
});
