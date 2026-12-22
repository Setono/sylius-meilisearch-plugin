<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Setono\SyliusMeilisearchPlugin\Meilisearch\Autocomplete\SourceResolverInterface;
use Setono\SyliusMeilisearchPlugin\Twig\AutocompleteRuntime;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @covers \Setono\SyliusMeilisearchPlugin\Twig\AutocompleteRuntime
 */
final class AutocompleteRuntimeTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @test
     */
    public function it_builds_the_configuration(): void
    {
        $translator = $this->prophesize(TranslatorInterface::class);
        $translator->trans('placeholder')->willReturn('Search...');
        $translator->trans('setono_sylius_meilisearch.autocomplete.see_all_results')->willReturn('See all results');
        $translator->trans('setono_sylius_meilisearch.ui.search')->willReturn('Search');
        $translator->trans('setono_sylius_meilisearch.autocomplete.clear_search')->willReturn('Clear search');
        $translator->trans('setono_sylius_meilisearch.autocomplete.cancel')->willReturn('Cancel');

        $urlGenerator = $this->prophesize(UrlGeneratorInterface::class);
        $urlGenerator->generate('setono_sylius_meilisearch_shop_search')->willReturn('/search');

        $runtime = new AutocompleteRuntime(
            $this->prophesize(SourceResolverInterface::class)->reveal(),
            $translator->reveal(),
            $urlGenerator->reveal(),
            'http://localhost:7700',
            'search-only-key',
            '#autocomplete',
            'placeholder',
            [],
            false,
        );

        $configuration = $runtime->configuration();

        self::assertStringContainsString('ssm-autocomplete-configuration', $configuration);
        self::assertStringContainsString('search-only-key', $configuration);
        self::assertStringContainsString('Search...', $configuration);
        self::assertStringContainsString('See all results', $configuration);
    }

    /**
     * @test
     */
    public function it_passes_the_translated_texts_under_the_names_autocomplete_js_gives_them(): void
    {
        $translator = $this->prophesize(TranslatorInterface::class);
        $translator->trans('placeholder')->willReturn('Søk...');
        $translator->trans('setono_sylius_meilisearch.autocomplete.see_all_results')->willReturn('Se alle resultater');
        $translator->trans('setono_sylius_meilisearch.ui.search')->willReturn('Søk');
        $translator->trans('setono_sylius_meilisearch.autocomplete.clear_search')->willReturn('Tøm søkefeltet');
        $translator->trans('setono_sylius_meilisearch.autocomplete.cancel')->willReturn('Avbryt');

        $urlGenerator = $this->prophesize(UrlGeneratorInterface::class);
        $urlGenerator->generate('setono_sylius_meilisearch_shop_search')->willReturn('/search');

        $runtime = new AutocompleteRuntime(
            $this->prophesize(SourceResolverInterface::class)->reveal(),
            $translator->reveal(),
            $urlGenerator->reveal(),
            'http://localhost:7700',
            'search-only-key',
            '#autocomplete',
            'placeholder',
            [],
            false,
        );

        self::assertSame([
            'submitButtonTitle' => 'Søk',
            'clearButtonTitle' => 'Tøm søkefeltet',
            'detachedCancelButtonText' => 'Avbryt',
            'detachedSearchButtonTitle' => 'Søk',
        ], self::decode($runtime->configuration())['translations']);
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $configuration): array
    {
        self::assertSame(1, preg_match('#<script type="application/json" id="ssm-autocomplete-configuration">(.*)</script>#s', $configuration, $matches));

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($matches[1], true, 512, \JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
