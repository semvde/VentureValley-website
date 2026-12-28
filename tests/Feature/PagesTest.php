<?php

use App\Models\User;

test('static pages can be rendered', function (string $url, string $heading) {
    $this->get($url)->assertOk()->assertSee($heading);
})->with([
    'home' => ['/', 'Beleef de gaafste attracties voor jong en oud in VentureValley'],
    'bezoeken' => ['/bezoeken', 'Hoe bezoek ik de server?'],
    'privacybeleid' => ['/privacybeleid', 'Privacybeleid • VentureValley'],
    'parkreglement' => ['/parkreglement', 'Parkreglement • VentureValley'],
]);

test('only admins see the dashboard link on the website', function () {
    $link = 'href="'.route('admin.index').'"';

    $this->get('/')->assertDontSee($link, false);
    $this->actingAs(User::factory()->create())->get('/')->assertDontSee($link, false);
    $this->actingAs(admin())->get('/')->assertSee($link, false);
});

test('only admins can open the admin dashboard', function () {
    $this->get('/admin')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
    $this->actingAs(admin())->get('/admin')->assertOk()->assertSee('Dashboard');
});
