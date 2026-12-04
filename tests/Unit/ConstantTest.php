<?php

use App\Constants\StockType;

test('constants expose their values and human readable titles', function () {
    expect(StockType::getValues())->toBe([
        'in' => 'in',
        'manufacture' => 'manufacture',
        'repack' => 'repack',
    ])->and(StockType::all()->all())->toBe([
        'in' => 'In',
        'manufacture' => 'Manufacture',
        'repack' => 'Repack',
    ])->and(StockType::getTitle('in'))->toBe('In');
});

test('constant titles are localized without changing their stored values', function () {
    app()->setLocale('zh_CN');

    expect(StockType::all()->all())->toBe([
        'in' => '入库',
        'manufacture' => '生产',
        'repack' => '重新包装',
    ])->and(StockType::getValues())->toBe([
        'in' => 'in',
        'manufacture' => 'manufacture',
        'repack' => 'repack',
    ]);
});
