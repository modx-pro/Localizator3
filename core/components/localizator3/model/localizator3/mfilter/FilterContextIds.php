<?php

namespace localizator3\MFilter;

/**
 * Id ресурсов из контекста mFilter. У этой версии mFilter нет scopeIds.
 */
trait FilterContextIds
{
    /**
     * @param array<string, mixed> $context
     * @return list<int>
     */
    protected function contextIds(array $context): array
    {
        if (!empty($context['filtered_ids'])) {
            $ids = $context['filtered_ids'];
        } elseif (!empty($context['resource_ids'])) {
            $ids = $context['resource_ids'];
        } else {
            $ids = $this->getProductIdsByParents($context['parents'] ?? [], $context['secondary_ids'] ?? []);
        }

        return array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    }
}
