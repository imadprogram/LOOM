<?php

test('guest forms render the right fields and links', function (string $page, string $other, string $autocomplete) {
    $response = $this->get('/'.$page)->assertOk()
        ->assertSee('action="'.route('submit.'.$page).'"', false)
        ->assertSee('href="'.route($other).'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('autocomplete="'.$autocomplete.'"', false)
        ->assertSee('/landing/'.$page.'.webp');

    if ($page === 'signup') {
        $response->assertSee('name="firstName"', false)->assertSee('name="lastName"', false);
    } else {
        $response->assertDontSee('name="firstName"', false);
    }
})->with([['login', 'signup', 'current-password'], ['signup', 'login', 'new-password']]);

test('invalid credentials keep the email and display feedback', function (string $path) {
    $this->from($path)->post($path, ['email' => 'invalid'])
        ->assertRedirect($path)->assertSessionHasErrors(['email', 'password']);
    $this->get($path)->assertOk()->assertSee('value="invalid"', false)->assertSee('role="alert"', false);
})->with(['/login', '/signup']);
