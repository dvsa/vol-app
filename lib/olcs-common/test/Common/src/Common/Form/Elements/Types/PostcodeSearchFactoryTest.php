<?php

declare(strict_types=1);

namespace CommonTest\Common\Form\Elements\Types;

use Common\Form\Elements\Types\PostcodeSearch;
use Common\Form\Elements\Types\PostcodeSearchFactory;
use Laminas\Form\Form;
use Laminas\Form\FormElementManager;
use Laminas\I18n\Translator\TranslatorInterface;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;

final class PostcodeSearchFactoryTest extends TestCase
{
    public function testRegisteredFactoryInjectsTranslator(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturnMap([
            ['postcode.type.home', 'default', null, 'home'],
            ['postcode.input', 'default', null, '%s address postcode'],
            ['postcode.find', 'default', null, 'Find %s address'],
            ['postcode.manual_entry', 'default', null, 'Enter %s address manually'],
        ]);
        $container = new ServiceManager();
        $container->setService(TranslatorInterface::class, $translator);
        $config = require dirname(__DIR__, 7) . '/Common/config/module.config.php';
        self::assertSame(
            PostcodeSearchFactory::class,
            $config['form_elements']['factories'][PostcodeSearch::class]
        );
        $elements = new FormElementManager($container, $config['form_elements']);
        $search = $elements->get(PostcodeSearch::class);
        $search->setOption('address_type', 'postcode.type.home');
        $search->prepareElement(new Form());

        self::assertSame('Home address postcode', $search->get('postcode')->getLabel());
        self::assertSame('Find home address', $search->get('search')->getLabel());
        self::assertSame(
            ['postcode.error.not-available', 'Enter home address manually'],
            $search->get('manual-link')->getTokens()
        );
    }
}
