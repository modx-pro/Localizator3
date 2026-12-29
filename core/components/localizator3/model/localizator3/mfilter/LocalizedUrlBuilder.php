<?php

namespace localizator3\MFilter;

use MFilter\Services\Router\UrlBuilder;

/**
 * Относительный адрес фильтра с префиксом base_url.
 * Абсолютный адрес не трогаем: site_url уже содержит язык.
 */
class LocalizedUrlBuilder extends UrlBuilder
{
    public function build(array $filters, array $options = []): string
    {
        if (empty($options['absolute'])) {
            $uri = array_key_exists('baseUri', $options)
                ? (string) $options['baseUri']
                : $this->baseUri;
            $options['baseUri'] = FilterUrl::withBaseUrl($uri, (string) $this->modx->getOption('base_url'));
        }

        return parent::build($filters, $options);
    }
}
