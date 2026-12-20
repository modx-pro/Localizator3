<?php

/**
 * Префикс base_url и хвост адреса фильтра. Без MySQL и без mFilter.
 *
 * php _build/test_mfilter_url.php
 */

require dirname(__DIR__) . '/core/components/localizator3/model/localizator3/mfilter/FilterUrl.php';

use localizator3\MFilter\FilterUrl;

$failed = 0;

function check(bool $ok, string $message): void
{
    global $failed;
    if ($ok) {
        echo "ok  {$message}\n";
        return;
    }
    $failed++;
    fwrite(STDERR, "fail {$message}\n");
}

check(FilterUrl::withBaseUrl('katalog', '/') === 'katalog', 'root base leaves the path');
check(FilterUrl::withBaseUrl('katalog', '/en/') === 'en/katalog', 'language base is prefixed once');
check(FilterUrl::withBaseUrl('en/katalog', '/en/') === 'en/katalog', 'prefixed path is not doubled');
check(FilterUrl::applyBase('katalog', '/en/', true) === 'katalog', 'absolute url skips the prefix');
check(FilterUrl::withBaseUrl('', '/en/') === '', 'empty uri stays empty');

check(
    FilterUrl::filterSuffix('/en/katalog/page--2/', '/en/', 'katalog/') === 'page--2/',
    'english page tail'
);
check(
    FilterUrl::filterSuffix('/katalog/yacht_type--parusnaya-yahta/page--2/', '/', 'katalog') === 'yacht_type--parusnaya-yahta/page--2/',
    'filter and page tail'
);
check(FilterUrl::filterSuffix('/katalog/', '/', 'katalog/') === '', 'catalog without a tail');
check(FilterUrl::filterSuffix('/en/other/', '/en/', 'katalog') === '', 'another path has no tail');

check(FilterUrl::withBaseUrl('catalog', '/en/') === 'en/catalog', 'another resource uri is prefixed once');
check(
    FilterUrl::filterSuffix('/en/catalog/page--2/', '/en/', 'catalog/') === 'page--2/',
    'tail uses the resource uri, not a fixed slug'
);
check(
    FilterUrl::filterSuffix('/fleet/yachts/yacht_type--motor-yacht/', '/', 'fleet/yachts/') === 'yacht_type--motor-yacht/',
    'nested resource uri keeps the filter tail'
);
check(FilterUrl::filterSuffix('/en/catalog/', '/en/', 'katalog') === '', 'a different uri has no tail');
check(
    FilterUrl::appendTail('https://host/en/catalog/', 'page--2/', []) === 'https://host/en/catalog/page--2/',
    'tail is appended to the current resource uri'
);

check(FilterUrl::forCurrentResource(4, 4) === true, 'current resource keeps the tail');
check(FilterUrl::forCurrentResource(8, 4) === false, 'another resource does not');
check(FilterUrl::forCurrentResource(0, 4) === false, 'empty id does not');

check(
    FilterUrl::appendTail('https://host/en/katalog/', 'page--2/', []) === 'https://host/en/katalog/page--2/',
    'tail is appended once'
);
check(
    FilterUrl::appendTail('https://host/katalog/', '', []) === 'https://host/katalog/',
    'empty tail leaves the url'
);
check(
    FilterUrl::appendTail('https://host/katalog/', '', ['utm' => '1']) === 'https://host/katalog/?utm=1',
    'empty tail keeps the query'
);
check(
    FilterUrl::requestQuery(['q' => 'katalog/page--2/', 'utm' => '1'], 'q') === ['utm' => '1'],
    'q is removed from the query'
);
check(
    FilterUrl::requestQuery(
        ['q' => 'katalog/yacht_type--parusnaya-yahta/', 'yacht_type' => 'Парусная яхта', 'utm' => '1'],
        'q',
        'yacht_type--parusnaya-yahta/'
    ) === ['utm' => '1'],
    'a filter key already present in the tail is removed from the query'
);
check(
    FilterUrl::suffixFilterKeys('yacht_type--parusnaya-yahta/page--2/') === ['yacht_type', 'page'],
    'tail segments expose their filter keys'
);

if ($failed > 0) {
    fwrite(STDERR, "{$failed} failed\n");
    exit(1);
}

echo "all passed\n";
