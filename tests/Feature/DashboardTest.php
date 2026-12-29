<?php

test('the dashboard route renders the home overview and water tank cards', function () {
    $response = $this->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('Home Overview')
        ->assertSee('Water Tanks')
        ->assertSee('Parking Drinking Water Tank')
        ->assertSee('Terrace Tank')
        ->assertSee('Parking Gardening Water Tank');
});

test('the dashboard clearly identifies its readings as illustrative preview data', function () {
    $response = $this->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertSee('Static preview:')
        ->assertSee('Illustrative preview')
        ->assertSee('Awaiting live data');
});
