<?php

use Inertia\Testing\AssertableInertia as Assert;

test('the application returns the welcome inertia page with configured timezone', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Welcome')
        ->where('timezone', 'Asia/Jakarta')
        ->has('appName')
    );
});
