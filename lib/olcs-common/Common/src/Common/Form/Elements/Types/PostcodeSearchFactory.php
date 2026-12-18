<?php

namespace Common\Form\Elements\Types;

use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;

class PostcodeSearchFactory implements FactoryInterface
{
    #[\Override]
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null): PostcodeSearch
    {
        return new PostcodeSearch($container->get('translator'));
    }
}
