<?php

test('the home page leads to the dashboard', function () {
    $this->get(route('home'))->assertRedirect('/dashboard');
});

test('the public cannot create accounts', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});
