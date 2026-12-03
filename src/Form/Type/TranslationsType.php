<?php

declare(strict_types=1);

namespace AlexandreBulete\DddSyliusBundle\Form\Type;

use AlexandreBulete\DddSyliusBundle\Translation\TranslatableResourceInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The translations card of a record's form: its versions, each linked to its
 * own form, and a button per language it is not written in yet. Unmapped: it
 * reads the parent form's resource (a TranslatableResourceInterface).
 *
 * A button posts to `translate_route` (parameters `id` and `locale`) with a
 * CSRF token for `csrf_id` in `_translate_token`: the action behind it is the
 * record's own, as starting a translation is a use case of its bundle.
 */
final class TranslationsType extends AbstractType
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $resource = $form->getParent()?->getData();
        $translatable = $resource instanceof TranslatableResourceInterface ? $resource : null;

        $view->vars['subject_id'] = $translatable?->translationSubjectId();
        $view->vars['versions'] = $translatable?->translationVersions() ?? [];
        $view->vars['missing_locales'] = $translatable?->missingLocales() ?? [];
        $view->vars['edit_route'] = $options['edit_route'];
        $view->vars['translate_route'] = $options['translate_route'];
        $view->vars['csrf_id'] = $options['csrf_id'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'required' => false,
            'label' => false,
        ]);
        $resolver->setRequired(['edit_route', 'translate_route', 'csrf_id']);
        $resolver->setAllowedTypes('edit_route', 'string');
        $resolver->setAllowedTypes('translate_route', 'string');
        $resolver->setAllowedTypes('csrf_id', 'string');
    }

    public function getBlockPrefix(): string
    {
        return 'ddd_translations';
    }
}
