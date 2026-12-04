<?php

use App\Models\Tenants\User;
use Tests\RefreshDatabaseWithTenant;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithTenant::class);

test('user can get the profile', function () {
    $user = User::first();

    $response = actingAs($user)->getJson('/api/auth/me');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'phone',
                'address',
                'photo',
                'locale',
                'roles',
                'created_at',
                'updated_at',
            ],
        ]);
});

test('user can update the profile', function () {
    $user = User::first();

    $response = actingAs($user)->putJson('/api/auth/me', [
        'name' => 'John Doe',
        'email' => 'updated@mail.com',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Profile updated successfully');

    $this->assertDatabaseHas('users', [
        'name' => 'John Doe',
        'email' => 'updated@mail.com',
    ]);
});

test('user can select simplified chinese as the profile locale', function () {
    $user = User::first();

    actingAs($user)->putJson('/api/auth/me', [
        'locale' => 'zh_CN',
    ])->assertOk();

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'locale' => 'zh_CN',
    ]);
});

test('user cannot select an unsupported profile locale', function () {
    $user = User::first();

    actingAs($user)->putJson('/api/auth/me', [
        'locale' => 'invalid_LOCALE',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('locale');
});

/* test('user can update the profile with photo', function () { */
/*     $user = User::first(); */
/**/
/*     $response = actingAs($user)->putJson('/api/auth/me', [ */
/*         'name' => 'John Doe', */
/*         'email' => 'updated@mail.com', */
/*         // 'photo_url' => 'https://picsum.photos/200.jpg', */
/*     ]); */
/**/
/*     $response->assertOk() */
/*         ->assertJsonPath('message', 'Profile updated successfully'); */
/* })->markTestSkipped('Need to mock the file upload'); */
