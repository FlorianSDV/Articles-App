<?php

test('the health endpoint returns a successful response', function () {
    $response = $this->get('/up');

    $response->assertStatus(200);
});

test('the user endpoint requires authentication', function () {
    $response = $this->getJson('/api/user');

    $response->assertUnauthorized();
});
