<?php

use Illuminate\Support\Arr;

test('simplified chinese is a supported locale', function () {
    expect(config('app.supported_locales'))->toHaveKey('zh_CN', '简体中文');
});

test('simplified chinese covers every application translation key', function () {
    $english = json_decode(file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
    $indonesian = json_decode(file_get_contents(base_path('lang/id.json')), true, 512, JSON_THROW_ON_ERROR);
    $chinese = json_decode(file_get_contents(base_path('lang/zh_CN.json')), true, 512, JSON_THROW_ON_ERROR);

    expect(array_diff_key(array_replace($english, $indonesian), $chinese))->toBeEmpty()
        ->and($chinese)->toHaveKey('You do not have permission to access the web app');
});

test('simplified chinese does not copy english application text', function () {
    $english = json_decode(file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
    $chinese = json_decode(file_get_contents(base_path('lang/zh_CN.json')), true, 512, JSON_THROW_ON_ERROR);
    $languageNeutralKeys = ['OK', 'Sku', 'SKU', 'POS V2'];
    $untranslated = [];

    foreach ($english as $key => $value) {
        if (! in_array($key, $languageNeutralKeys, true) && ($chinese[$key] ?? null) === $value) {
            $untranslated[$key] = $value;
        }
    }

    expect($untranslated)->toBe([]);
});

test('simplified chinese preserves translation placeholders', function () {
    $english = json_decode(file_get_contents(base_path('lang/en.json')), true, 512, JSON_THROW_ON_ERROR);
    $chinese = json_decode(file_get_contents(base_path('lang/zh_CN.json')), true, 512, JSON_THROW_ON_ERROR);

    foreach ($english as $key => $unused) {
        if (! array_key_exists($key, $chinese)) {
            continue;
        }

        preg_match_all('/:[A-Za-z_][A-Za-z0-9_]*|\{[A-Z_]+\}/', $key, $sourceMatches);
        preg_match_all('/:[A-Za-z_][A-Za-z0-9_]*|\{[A-Z_]+\}/', $chinese[$key], $translationMatches);

        $sourcePlaceholders = array_unique($sourceMatches[0]);
        $translationPlaceholders = array_unique($translationMatches[0]);
        sort($sourcePlaceholders);
        sort($translationPlaceholders);

        expect($translationPlaceholders)->toBe($sourcePlaceholders, "Placeholder mismatch in [{$key}]");
    }
});

test('simplified chinese php groups cover every english translation key', function () {
    $missing = [];

    foreach (glob(lang_path('en/*.php')) as $file) {
        $group = basename($file);
        $english = Arr::dot(include $file);
        $chinese = Arr::dot(include lang_path('zh_CN/'.$group));

        foreach (array_diff_key($english, $chinese) as $key => $unused) {
            $missing[] = "{$group}:{$key}";
        }
    }

    expect($missing)->toBe([]);
});

test('simplified chinese php groups preserve english placeholders', function () {
    foreach (glob(lang_path('en/*.php')) as $file) {
        $group = basename($file);
        $english = Arr::dot(include $file);
        $chinese = Arr::dot(include lang_path('zh_CN/'.$group));

        foreach ($english as $key => $value) {
            if (! isset($chinese[$key]) || ! is_string($value)) {
                continue;
            }

            preg_match_all('/:[A-Za-z_][A-Za-z0-9_]*/', $value, $sourceMatches);
            preg_match_all('/:[A-Za-z_][A-Za-z0-9_]*/', $chinese[$key], $translationMatches);

            $sourcePlaceholders = array_unique($sourceMatches[0]);
            $translationPlaceholders = array_unique($translationMatches[0]);
            sort($sourcePlaceholders);
            sort($translationPlaceholders);

            expect($translationPlaceholders)->toBe($sourcePlaceholders, "Placeholder mismatch in [{$group}:{$key}]");
        }
    }
});
