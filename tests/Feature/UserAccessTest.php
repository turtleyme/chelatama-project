<?php

use App\Models\User;

test('administrator can manage user access page', function () {
    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
    ]);

    $response = $this->actingAs($admin)->get(route('users.index'));

    $response->assertOk();
    $response->assertSee('Hak Akses User');
});

test('staff can not access user management', function () {
    $staff = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => [],
    ]);

    $response = $this->actingAs($staff)->get(route('users.index'));

    $response->assertForbidden();
});

test('custom permission controls access outside role defaults', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_STAFF,
        'permissions' => ['payments.view'],
    ]);

    $this->actingAs($user)->get(route('payments.index'))->assertOk();
    $this->actingAs($user)->get(route('clients.index'))->assertForbidden();
});
