<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Document\Metadata;

final class Facet
{
    /**
     * Whether a document must have every selected value to match, instead of at least one of them.
     * Only an array facet can have several values selected, so it is always false for the other types
     */
    public readonly bool $matchAllValues;

    /** @param string|null $sorter A FilterValuesSorterInterface service id, or (BC) a FQCN */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly int $position = 0,
        public readonly ?string $sorter = null,
        bool $matchAllValues = false,
    ) {
        $this->matchAllValues = $matchAllValues && 'array' === $type;
    }
}
