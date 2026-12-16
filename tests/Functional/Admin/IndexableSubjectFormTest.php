<?php

declare(strict_types=1);

namespace Setono\SyliusMeilisearchPlugin\Tests\Functional\Admin;

use Setono\SyliusMeilisearchPlugin\Form\Type\IndexableAttributeType;
use Setono\SyliusMeilisearchPlugin\Form\Type\IndexableOptionType;
use Setono\SyliusMeilisearchPlugin\Form\Type\IndexableSubjectType;
use Setono\SyliusMeilisearchPlugin\Model\IndexableAttribute;
use Setono\SyliusMeilisearchPlugin\Model\IndexableOption;
use Setono\SyliusMeilisearchPlugin\Model\IndexableSubject;
use Setono\SyliusMeilisearchPlugin\Tests\Functional\FunctionalTestCase;
use Sylius\Component\Core\Model\AdminUserInterface;
use Sylius\Component\Resource\Repository\RepositoryInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @covers \Setono\SyliusMeilisearchPlugin\Form\Type\IndexableSubjectType
 */
final class IndexableSubjectFormTest extends FunctionalTestCase
{
    /**
     * @test
     *
     * @dataProvider providePages
     */
    public function it_offers_to_match_all_values(string $path, string $fieldName): void
    {
        $repository = self::getContainer()->get('sylius.repository.admin_user');
        self::assertInstanceOf(RepositoryInterface::class, $repository);

        $adminUser = $repository->findOneBy([]);
        self::assertInstanceOf(AdminUserInterface::class, $adminUser);
        self::assertInstanceOf(UserInterface::class, $adminUser);

        self::$client->loginUser($adminUser, 'admin');

        $crawler = self::$client->request('GET', $path);
        self::assertResponseIsSuccessful();

        $checkbox = $crawler->filterXPath(sprintf('//input[@type="checkbox"][@name="%s"]', $fieldName));
        self::assertCount(1, $checkbox);
        self::assertNull($checkbox->attr('checked'));
        self::assertStringContainsString('Require all selected values', $crawler->text());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function providePages(): iterable
    {
        yield 'attribute' => ['/admin/indexable-attributes/new', 'indexable_attribute[matchAllValues]'];
        yield 'option' => ['/admin/indexable-options/new', 'indexable_option[matchAllValues]'];
    }

    /**
     * @test
     *
     * @dataProvider provideForms
     *
     * @param class-string<IndexableSubjectType> $formType
     */
    public function it_submits_whether_to_match_all_values(string $formType, IndexableSubject $row): void
    {
        $formFactory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $formFactory);

        $formFactory->create($formType, $row)->submit(['matchAllValues' => '1'], false);
        self::assertTrue($row->isMatchAllValues());

        $formFactory->create($formType, $row)->submit([]);
        self::assertFalse($row->isMatchAllValues());
    }

    /**
     * @return iterable<string, array{class-string<IndexableSubjectType>, IndexableSubject}>
     */
    public static function provideForms(): iterable
    {
        yield 'attribute' => [IndexableAttributeType::class, new IndexableAttribute()];
        yield 'option' => [IndexableOptionType::class, new IndexableOption()];
    }
}
