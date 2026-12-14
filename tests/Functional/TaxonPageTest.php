<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Functional;

final class TaxonPageTest extends FunctionalTestCase
{
    public function testItServesTheTaxonPageWithTheMeilisearchSearchPage(): void
    {
        // The slug contains a slash on purpose: it exercises the route's `.+(?<!/)` slug requirement
        self::$client->request('GET', '/en_US/taxons/category/jeans');

        self::assertResponseIsSuccessful();

        $content = (string) self::$client->getResponse()->getContent();

        // The Meilisearch search page markup, not Sylius' stock grid
        self::assertStringContainsString('id="search-form"', $content);
        self::assertStringContainsString('ssm-hits-count', $content);

        // The taxon was resolved from the slug: the Sylius taxon header is rendered
        self::assertMatchesRegularExpression('#<h1 class="ui monster section dividing header">\s*Jeans#', $content);

        // The takeover keeps the sylius_shop_product_index route name, so Sylius' data-route styling hooks still apply
        self::assertStringContainsString('data-route="sylius_shop_product_index"', $content);
    }

    public function testItDoesNotCarryTheTaxonIntoTheNextRequestOfTheSameKernel(): void
    {
        // Like a worker runtime (FrankenPHP's worker mode, RoadRunner), the kernel handles both requests
        // and only the services tagged kernel.reset are reset in between
        self::$client->disableReboot();

        self::$client->request('GET', '/en_US/taxons/category/jeans');
        self::assertResponseIsSuccessful();

        self::$client->request('GET', '/en_US/search', ['q' => 'shirt']);
        self::assertResponseIsSuccessful();

        $content = (string) self::$client->getResponse()->getContent();

        // Neither shown as the jeans taxon page nor filtered by it
        self::assertStringContainsString('<h1>Search results for "shirt"</h1>', $content);
        self::assertMatchesRegularExpression('#class="ssm-hits-count"[^>]*>[1-9]\d* results<#', $content);
    }
}
