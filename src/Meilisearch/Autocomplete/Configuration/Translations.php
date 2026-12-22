<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Meilisearch\Autocomplete\Configuration;

/**
 * The texts autocomplete-js shows, named as its translations option names them, so autocomplete.js can pass them on
 * as they are. Without them autocomplete-js shows its English defaults ("Submit", "Clear") in every locale.
 *
 * @see https://www.algolia.com/doc/ui-libraries/autocomplete/api-reference/autocomplete-js/autocomplete/#param-translations
 */
final class Translations
{
    public function __construct(
        /** The submit button's title, which also names the search field for screen readers */
        public readonly string $submitButtonTitle,
        public readonly string $clearButtonTitle,
        public readonly string $detachedCancelButtonText,
        public readonly string $detachedSearchButtonTitle,
    ) {
    }
}
