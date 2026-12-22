<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Functional\Twig;

use Setono\SyliusMeilisearchPlugin\Twig\AutocompleteRuntime;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

final class AutocompleteRuntimeTest extends KernelTestCase
{
    /**
     * @test
     *
     * @dataProvider provideTranslations
     *
     * @param array<string, string> $expected
     */
    public function it_renders_the_widget_texts_translated_in_the_current_locale(string $locale, array $expected): void
    {
        self::bootKernel(['environment' => 'test', 'debug' => true]);

        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale($locale);

        // the search path is generated for the shop's locale prefix, as a shop request would set it
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        $router->getContext()->setParameter('_locale', 'en_US');

        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $configuration = $twig->getRuntime(AutocompleteRuntime::class)->configuration();
        self::assertSame(1, preg_match('#<script type="application/json" id="ssm-autocomplete-configuration">(.*)</script>#s', $configuration, $matches));

        /** @var array{translations: array<string, string>} $decoded */
        $decoded = json_decode($matches[1], true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame($expected, $decoded['translations']);
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function provideTranslations(): iterable
    {
        yield 'English' => ['en', [
            'submitButtonTitle' => 'Search',
            'clearButtonTitle' => 'Clear search',
            'detachedCancelButtonText' => 'Cancel',
            'detachedSearchButtonTitle' => 'Search',
        ]];

        yield 'Norwegian' => ['no', [
            'submitButtonTitle' => 'Søk',
            'clearButtonTitle' => 'Tøm søkefeltet',
            'detachedCancelButtonText' => 'Avbryt',
            'detachedSearchButtonTitle' => 'Søk',
        ]];

        yield 'German' => ['de', [
            'submitButtonTitle' => 'Suchen',
            'clearButtonTitle' => 'Suche löschen',
            'detachedCancelButtonText' => 'Abbrechen',
            'detachedSearchButtonTitle' => 'Suchen',
        ]];
    }
}
