<?php

use App\Models\Annonce;
use App\Models\Category;
use App\Models\Image;
use App\Models\Report;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;

test('studio pages render real actions with shared navigation', function ($page, $heading, $action) {
    $user = (new User(['first_name'=>'Imad','last_name'=>'Elmasoudy','email'=>'imad@example.com']))
        ->forceFill(['id'=>2, 'created_at'=>now()]);
    $this->withoutVite()->actingAs($user);
    $category = (new Category(['name'=>'Cameras']))->forceFill(['id'=>1]);
    $photo = (new Image(['file_path'=>'annonces/test.jpg']))->forceFill(['id'=>7]);
    $item = (new Annonce(['title'=>'Test camera','price'=>95,'status'=>'active','category_id'=>1,'location'=>'Safi']))
        ->forceFill(['id'=>3,'created_at'=>now()])->setRelation('images',collect([$photo]))
        ->setRelation('user',$user)->setRelation('category',$category);
    $report = (new Report(['status'=>'pending','reason'=>'Check photo','user_id'=>2]))->forceFill(['id'=>4,'created_at'=>now()])
        ->setRelation('annonce',$item)->setRelation('user',$user);
    $this->view($page, [
        'errors'=>new ViewErrorBag, 'cities'=>collect(['Safi']), 'unread'=>false,
        'categories'=>collect([$category]),'listings'=>collect([$item]),'annonce'=>$page==='edit' ? $item : null,
        'users'=>$page==='adminStats' ? 1 : new LengthAwarePaginator([$user],1,10),
        'annonces'=>new LengthAwarePaginator([$item],1,10), 'reports'=>new LengthAwarePaginator([$report],1,10),
        'newestMembers'=>[$user],'newestAnnonces'=>[$item],'activeListings'=>1,'activeBoosts'=>0,'soldListings'=>0,
    ])->assertSeeText($heading)->assertSee($action)->assertSee('confirm-action')->assertSee('studio.css');
})->with([
    ['listings','Test camera','/my-listings/3/edit'],
    ['profile','Personal details','/profile/password'],
    ['sell','Publish listing','/sell/item'],
    ['edit','Save changes','annonces/test.jpg'],
    ['adminStats','Newest members','/admin/users'],
    ['adminUsers','Suspend','/admin/users/ban/2'],
    ['adminAnnonces','Test camera','/admin/annonces/deactivate/3'],
    ['adminReports','Check photo','/admin/reports/4'],
]);

test('suspended account page and empty inventory are usable',function () {
    $this->get('/banned')->assertOk()->assertSeeText('suspended.')->assertSee('Back to Loom');
    $this->withoutVite()->actingAs((new User(['first_name'=>'Imad']))->forceFill(['id'=>2]));
    $this->view('listings', ['errors'=>new ViewErrorBag, 'cities'=>collect(), 'unread'=>false,'listings'=>collect()])
        ->assertSeeText('No listings yet')->assertSee('/sell');
});

test('old search links keep their filters on Discover', function () {
    $this->actingAs((new User)->forceFill(['id'=>2]));
    $this->get('/search?q=chair&category=2')->assertRedirect(route('discover',['q'=>'chair','category'=>2]));
});
