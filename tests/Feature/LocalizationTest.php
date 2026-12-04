<?php

use App\Http\Middleware\LocalizationMiddleware;
use App\Models\Tenants\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\RefreshDatabaseWithTenant;

use function Pest\Laravel\actingAs;

uses(RefreshDatabaseWithTenant::class);

test('guest locale follows the configured application default', function () {
    config(['app.locale' => 'zh_CN']);

    $response = (new LocalizationMiddleware)->handle(
        Request::create('/member/login'),
        fn () => new Response('OK'),
    );

    expect($response->getContent())->toBe('OK')
        ->and(app()->getLocale())->toBe('zh_CN')
        ->and(__('filament-panels::pages/auth/login.heading'))->toBe('登录');
});

test('authenticated user locale follows their profile', function () {
    $user = User::first();
    $user->profile()->create([
        'locale' => 'zh_CN',
        'timezone' => 'Asia/Shanghai',
    ]);

    actingAs($user);
    config(['app.locale' => 'en']);

    (new LocalizationMiddleware)->handle(
        Request::create('/member'),
        fn () => new Response('OK'),
    );

    expect(app()->getLocale())->toBe('zh_CN')
        ->and(__('Cashier'))->toBe('收银')
        ->and(__('General Setting'))->toBe('通用设置');
});

test('tenant panel renders simplified chinese navigation', function () {
    $user = User::first();
    $user->profile()->create([
        'locale' => 'zh_CN',
        'timezone' => 'Asia/Shanghai',
    ]);

    actingAs($user)
        ->get('/member')
        ->assertOk()
        ->assertSee('销售历史')
        ->assertSee('库存')
        ->assertSee('报表');
});
