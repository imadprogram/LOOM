<?php

use App\Models\Annonce;
use App\Models\Category;
use App\Models\Image;
use App\Models\User;
use Illuminate\Support\ViewErrorBag;

function productPageData(int $count): array
{
    $seller = (new User(['first_name' => 'Yassine', 'last_name' => 'Ali']))
        ->forceFill(['id' => 8, 'created_at' => now()]);
    $images = collect()->times($count, fn ($i) => new Image(['file_path' => "annonces/photo-$i.jpg"]));
    $item = (new Annonce(['title' => 'Camera', 'category_id' => 1, 'user_id' => 8,
        'location' => 'Safi', 'description' => 'Silver body', 'price' => '420.00']))
        ->forceFill(['id' => 14, 'created_at' => now()])
        ->setRelation('category', new Category(['name' => 'Electronics']))
        ->setRelation('user', $seller)
        ->setRelation('images', $images);

    return ['annonce' => $item, 'similar' => collect(), 'cities' => collect(['Safi']),
        'errors' => new ViewErrorBag, 'unread' => false];
}

test('buyer sees gallery, seller actions and related listings', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Imad']))->forceFill(['id' => 2]));
    $data = productPageData(3);
    $related = clone $data['annonce'];
    $related->forceFill(['id' => 15, 'title' => 'Zoom lens']);
    $data['similar']->push($related);
    $this->view('product', $data)->assertSee('view-transition-name:listing-14')
        ->assertDontSee('view-transition-name:seller-chat')->assertSee('1 / 3')->assertSee('Photo 3')->assertSee('420 €')->assertSee('Yassine')
        ->assertSee('Zoom lens')->assertSee('view-transition-name:listing-15')
        ->assertSee(route('messages.index', ['user_id' => 8, 'annonce_id' => 14]))
        ->assertSee(route('report.product', 14))->assertDontSee('Edit listing');
});

test('owners can edit even without photos', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Yassine']))->forceFill(['id' => 8]));
    $this->view('product', productPageData(0))->assertSee('discover/placeholder.svg')
        ->assertSee(route('edit.listing', 14))->assertDontSee('Message seller')
        ->assertDontSee('Report listing')->assertDontSee('class="thumbs"', false);
});

test('single photo and admin controls omit redundant actions', function () {
    $this->withoutVite()->actingAs((new User(['first_name' => 'Admin']))->forceFill(['id' => 1, 'is_admin' => true]));
    $this->view('product', productPageData(1))->assertSee('photo-1.jpg')
        ->assertSee('Message seller')->assertDontSee('Report listing')->assertDontSee('class="thumbs"', false);
});
