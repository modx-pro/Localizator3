<?php

namespace localizator3\MFilter;

/**
 * Префикс языка и хвост адреса фильтра. Без MODX и mFilter, чтобы проверять правила отдельно.
 */
class FilterUrl
{
    public static function withBaseUrl(string $uri, string $baseUrl): string
    {
        $base = trim($baseUrl, '/');
        $uri = trim($uri, '/');
        if ($base === '' || $uri === '') {
            return $uri;
        }
        if ($uri === $base || str_starts_with($uri, $base . '/')) {
            return $uri;
        }

        return $base . '/' . $uri;
    }

    /**
     * Абсолютный адрес не дополняется: site_url уже содержит язык.
     */
    public static function applyBase(string $uri, string $baseUrl, bool $absolute): string
    {
        if ($absolute) {
            return trim($uri, '/');
        }

        return self::withBaseUrl($uri, $baseUrl);
    }

    /**
     * Часть пути после base_url и URI ресурса. Пустая строка, если хвоста нет.
     */
    public static function filterSuffix(string $requestPath, string $baseUrl, string $resourceUri): string
    {
        $path = trim((string) (parse_url($requestPath, PHP_URL_PATH) ?? $requestPath), '/');
        $base = trim($baseUrl, '/');
        $uri = trim($resourceUri, '/');

        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = $path === $base ? '' : substr($path, strlen($base) + 1);
        }
        if ($uri === '') {
            return $path === '' ? '' : $path . '/';
        }
        if ($path === $uri || !str_starts_with($path, $uri . '/')) {
            return '';
        }
        $tail = substr($path, strlen($uri) + 1);

        return $tail === '' ? '' : $tail . '/';
    }

    public static function forCurrentResource(int $pageId, int $currentId): bool
    {
        return $pageId > 0 && $pageId === $currentId;
    }

    /**
     * Ключи сегментов хвоста: `yacht_type--red/page--2/` даёт `yacht_type` и `page`.
     *
     * @return list<string>
     */
    public static function suffixFilterKeys(string $suffix): array
    {
        $keys = [];
        foreach (explode('/', trim($suffix, '/')) as $segment) {
            if ($segment === '') {
                continue;
            }
            if (preg_match('/^([A-Za-z0-9|_]+)--/', $segment, $match)
                || preg_match('/^([A-Za-z0-9|]+(?:_[A-Za-z0-9|]+)*)_([^_].*)$/', $segment, $match)
            ) {
                $keys[] = $match[1];
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function requestQuery(array $query, string $qVar = 'q', string $suffix = ''): array
    {
        unset($query[$qVar]);
        foreach (self::suffixFilterKeys($suffix) as $key) {
            unset($query[$key], $query[$key . '[]']);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function appendTail(string $url, string $suffix, array $query = []): string
    {
        $suffix = trim($suffix, '/');
        if ($suffix !== '') {
            $url = rtrim($url, '/') . '/' . $suffix . '/';
        }
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $url;
    }
}
