<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Functional\DataProvider;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Setono\SyliusMeilisearchPlugin\Config\IndexRegistryInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @covers \Setono\SyliusMeilisearchPlugin\DataProvider\DefaultIndexableDataProvider
 */
final class DefaultIndexableDataProviderTest extends KernelTestCase
{
    /**
     * containsId() must agree with getIds() (it is the single source of truth for both the batch and
     * incremental indexing paths), and it must honour the query-builder filters — disabling a product
     * (which the "enabled" subscriber filters on) has to make containsId() return false.
     *
     * @test
     */
    public function it_reflects_the_query_builder_filters_for_a_single_id(): void
    {
        self::bootKernel(['environment' => 'test', 'debug' => true]);
        $container = self::getContainer();

        /** @var IndexRegistryInterface $indexRegistry */
        $indexRegistry = $container->get('setono_sylius_meilisearch.config.index_registry');
        $index = $indexRegistry->get('products');

        $dataProvider = $index->dataProvider();
        $entityClass = $index->entities[0];

        // getIds() returns an iterable (not necessarily a Traversable), so collect it by hand instead of
        // using iterator_to_array(), which only accepts iterable from PHP 8.2 onwards
        $ids = [];
        foreach ($dataProvider->getIds($entityClass, $index) as $providedId) {
            $ids[] = $providedId;
        }

        self::assertNotEmpty($ids, 'Expected the fixtures to contain at least one indexable product');
        $id = $ids[0];
        self::assertIsInt($id);

        // getIds() yielded it, so containsId() must too — this is the invariant that keeps a full
        // reindex and an incremental update in agreement.
        self::assertTrue($dataProvider->containsId($entityClass, $index, $id));

        $manager = $this->getManager($container->get('doctrine'), $entityClass);

        // Disable the product straight in the database (a DQL bulk update bypasses the Doctrine lifecycle
        // listener, so this does not dispatch any indexing message) and assert the "enabled" query-builder
        // filter now excludes it from the membership check.
        $this->setEnabled($manager, $entityClass, $id, false);

        try {
            self::assertFalse($dataProvider->containsId($entityClass, $index, $id));
        } finally {
            $this->setEnabled($manager, $entityClass, $id, true);
        }
    }

    /**
     * The products are joined to their variants by the stock filter, so a product with several variants
     * must still be yielded once.
     *
     * @test
     */
    public function it_yields_the_id_of_every_contained_entity_once(): void
    {
        self::bootKernel(['environment' => 'test', 'debug' => true]);
        $container = self::getContainer();

        /** @var IndexRegistryInterface $indexRegistry */
        $indexRegistry = $container->get('setono_sylius_meilisearch.config.index_registry');
        $index = $indexRegistry->get('products');

        $dataProvider = $index->dataProvider();
        $entityClass = $index->entities[0];
        $manager = $this->getManager($container->get('doctrine'), $entityClass);

        $disabledId = $this->getFirstEntityId($manager, $entityClass);
        $this->setEnabled($manager, $entityClass, $disabledId, false);

        try {
            $ids = [];
            foreach ($dataProvider->getIds($entityClass, $index) as $providedId) {
                $ids[] = $providedId;
            }

            $expected = [];
            foreach ($manager->getRepository($entityClass)->findAll() as $entity) {
                $entityId = $entity->getId();
                self::assertNotNull($entityId);

                if ($dataProvider->containsId($entityClass, $index, $entityId)) {
                    $expected[] = $entityId;
                }
            }

            sort($ids);
            sort($expected);

            self::assertNotContains($disabledId, $ids);
            self::assertSame($expected, $ids);
        } finally {
            $this->setEnabled($manager, $entityClass, $disabledId, true);
        }
    }

    /**
     * @param class-string $entityClass
     */
    private function getFirstEntityId(EntityManagerInterface $manager, string $entityClass): int
    {
        $id = $manager->createQuery(sprintf('SELECT MIN(o.id) FROM %s o', $entityClass))->getSingleScalarResult();
        self::assertIsNumeric($id);

        return (int) $id;
    }

    /**
     * @param class-string $entityClass
     */
    private function setEnabled(EntityManagerInterface $manager, string $entityClass, int $id, bool $enabled): void
    {
        $manager->createQuery(sprintf('UPDATE %s o SET o.enabled = :enabled WHERE o.id = :id', $entityClass))
            ->setParameter('enabled', $enabled)
            ->setParameter('id', $id)
            ->execute()
        ;
    }

    /**
     * @param class-string $entityClass
     */
    private function getManager(mixed $registry, string $entityClass): EntityManagerInterface
    {
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $manager = $registry->getManagerForClass($entityClass);
        self::assertInstanceOf(EntityManagerInterface::class, $manager);

        return $manager;
    }
}
