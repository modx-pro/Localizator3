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
     * @param array<string, mixed> $query
     */
    public static function requestQuery(array $query, string $qVar = 'q'): array
    {
        unset($query[$qVar]);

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
