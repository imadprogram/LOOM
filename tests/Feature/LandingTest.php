<?php

test('guests see the animated landing page with sample categories', function () {
    $this->get('/')->assertOk()
        ->assertSeeText('Secondhand.')
        ->assertSeeText('First choice.')
        ->assertSeeText('Headphones')
        ->assertSee('/landing/loom.js');
});

test('guest searches resume after sign in', function () {
    $this->get('/?q=camera&city=Safi')
        ->assertRedirect(route('login'))
        ->assertSessionHas('url.intended', url('/').'/?city=Safi&q=camera');
});
