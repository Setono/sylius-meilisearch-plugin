<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Model;

use Sylius\Component\Resource\Model\ResourceInterface;
use Sylius\Component\Resource\Model\TimestampableInterface;
use Sylius\Component\Resource\Model\ToggleableInterface;

/**
 * The shared contract of the admin managed "index this product attribute/option" configuration.
 * The concrete resources are IndexableAttribute and IndexableOption
 */
interface IndexableSubjectInterface extends ResourceInterface, ToggleableInterface, TimestampableInterface
{
    public function getId(): ?int;

    /**
     * The code of the associated product attribute/option
     */
    public function getCode(): ?string;

    /**
     * @return list<string>
     */
    public function getIndexes(): array;

    public function addIndex(string $index): void;

    public function removeIndex(string $index): void;

    public function hasIndex(string $index): bool;

    public function isSearchable(): bool;

    public function setSearchable(bool $searchable): void;

    public function isFilterable(): bool;

    public function setFilterable(bool $filterable): void;

    public function isFacetable(): bool;

    public function setFacetable(bool $facetable): void;

    public function getFacetPosition(): int;

    public function setFacetPosition(int $facetPosition): void;

    /**
     * Whether a product must have every value selected in the facet to match, instead of at least one of them
     */
    public function isMatchAllValues(): bool;

    public function setMatchAllValues(bool $matchAllValues): void;
}
