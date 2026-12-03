<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Tests\Form;

use AlexandreBulete\DddSyliusBundle\Form\Type\TranslationsType;
use AlexandreBulete\DddSyliusBundle\Translation\TranslatableResourceInterface;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationVersion;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;

final class TranslationsTypeTest extends TestCase
{
    private FormFactoryInterface $forms;

    protected function setUp(): void
    {
        $this->forms = Forms::createFormFactoryBuilder()->addType(new TranslationsType())->getFormFactory();
    }

    #[Test]
    public function theCardShowsTheVersionsOfTheResourceBeingEdited(): void
    {
        $versions = [
            new TranslationVersion('id-fr', 'fr', 'Crédits', true, false),
            new TranslationVersion('id-en', 'en', 'Credits', false, true),
        ];
        $view = $this->view(new TranslatableStub('id-en', $versions, ['pt_BR']));

        self::assertSame('id-en', $view->vars['subject_id']);
        self::assertSame($versions, $view->vars['versions']);
        self::assertSame(['pt_BR'], $view->vars['missing_locales']);
        self::assertSame('x_admin_x_update', $view->vars['edit_route']);
        self::assertSame('x_admin_x_translate', $view->vars['translate_route']);
        self::assertSame('x_translate', $view->vars['csrf_id']);
    }

    #[Test]
    public function anyOtherResourceShowsAnEmptyCard(): void
    {
        $view = $this->view(new \stdClass());

        self::assertNull($view->vars['subject_id']);
        self::assertSame([], $view->vars['versions']);
        self::assertSame([], $view->vars['missing_locales']);
    }

    private function view(object $resource): FormView
    {
        $form = $this->forms->createBuilder(FormType::class, $resource, ['data_class' => null])
            ->add('versions', TranslationsType::class, [
                'edit_route' => 'x_admin_x_update',
                'translate_route' => 'x_admin_x_translate',
                'csrf_id' => 'x_translate',
            ])
            ->getForm();

        $versions = $form->createView()->children['versions'] ?? null;
        self::assertInstanceOf(FormView::class, $versions);

        return $versions;
    }
}

/**
 * @internal
 */
final readonly class TranslatableStub implements TranslatableResourceInterface
{
    /**
     * @param list<TranslationVersion> $versions
     * @param list<string>             $missing
     */
    public function __construct(
        private ?string $id,
        private array $versions,
        private array $missing,
    ) {}

    public function translationSubjectId(): ?string
    {
        return $this->id;
    }

    public function translationVersions(): array
    {
        return $this->versions;
    }

    public function missingLocales(): array
    {
        return $this->missing;
    }
}
