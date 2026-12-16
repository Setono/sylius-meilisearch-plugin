<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Unit\Document\Metadata;

use PHPUnit\Framework\TestCase;
use Setono\SyliusMeilisearchPlugin\Document\Metadata\Facet;

/**
 * @covers \Setono\SyliusMeilisearchPlugin\Document\Metadata\Facet
 */
final class FacetTest extends TestCase
{
    /**
     * @test
     */
    public function it_matches_any_value_by_default(): void
    {
        self::assertFalse((new Facet('feature', 'array'))->matchAllValues);
    }

    /**
     * @test
     *
     * @dataProvider provideTypes
     */
    public function it_only_matches_all_values_of_an_array_facet(string $type, bool $expected): void
    {
        self::assertSame($expected, (new Facet('feature', $type, matchAllValues: true))->matchAllValues);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideTypes(): iterable
    {
        yield 'array' => ['array', true];
        yield 'bool' => ['bool', false];
        yield 'float' => ['float', false];
        yield 'int' => ['int', false];
        yield 'string' => ['string', false];
    }
}
