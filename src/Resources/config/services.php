<?php

declare(strict_types=1);

use AlexandreBulete\DddSyliusBundle\Admin\DomainRefusalListener;
use AlexandreBulete\DddSyliusBundle\Admin\RefusalMessage;
use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuBuilder;
use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuGrouper;
use AlexandreBulete\DddSyliusBundle\Admin\Menu\ResourcePageVoter;
use AlexandreBulete\DddSyliusBundle\Admin\Twig\AdminViewExtension;
use AlexandreBulete\DddSyliusBundle\Admin\Twig\ContentChecksExtension;
use AlexandreBulete\DddSyliusBundle\Form\Extension\AffixExtension;
use AlexandreBulete\DddSyliusBundle\Form\Extension\SectionExtension;
use AlexandreBulete\DddSyliusBundle\Form\Extension\SwitchExtension;
use AlexandreBulete\DddSyliusBundle\Form\Type\CreatableChoiceType;
use AlexandreBulete\DddSyliusBundle\Form\Type\RatingType;
use AlexandreBulete\DddSyliusBundle\Form\Type\TranslationsType;
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;
use AlexandreBulete\DddSyliusBundle\Grid\RequestGridProviderDecorator;
use AlexandreBulete\DddSyliusBundle\Translation\TranslationStarter;
use Sylius\Resource\Grid\State\RequestGridProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(MenuBuilder::class);
    $services->set(MenuGrouper::class)
        ->args([param('ddd_sylius.menu.groups'), param('ddd_sylius.menu.other_label')]);
    $services->set(ResourcePageVoter::class)
        ->tag('knp_menu.voter');
    $services->set(AdminViewExtension::class);
    $services->set(ContentChecksExtension::class);
    $services->set(SectionExtension::class);
    $services->set(AffixExtension::class);
    $services->set(SwitchExtension::class);
    $services->set(RatingType::class);
    $services->set(TranslationsType::class);
    $services->set(CreatableChoiceType::class);
    $services->set(RefusalMessage::class);
    $services->set(DomainRefusalListener::class);
    $services->set(TranslationStarter::class);
    $services->set(GridPageResolver::class);

    $services->set(RequestGridProviderDecorator::class)
        ->decorate(RequestGridProvider::class)
        ->args([
            service('.inner'),
            service('sylius.grid.provider')->nullOnInvalid(),
        ]);
};

