<?php

declare(strict_types=1);

namespace CommonTest\Common\Form\Model\Form\Lva\Fieldset\TransportManager;

use Common\Form\Model\Form\Lva\Fieldset\TransportManager\Certificate;
use Common\Service\FormAnnotationBuilderFactory;
use Laminas\Filter\FilterPluginManager;
use Laminas\Form\FormElementManager;
use Laminas\Form\FormInterface;
use Laminas\ServiceManager\ServiceManager;
use Laminas\Validator\ValidatorPluginManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Certificate::class)]
final class CertificateTest extends TestCase
{
    #[DataProvider('postProvider')]
    public function testCertificateMustBeUploaded(array $post, array $expectedMessages): void
    {
        $form = self::form();
        $form->setData($post);

        $this->assertSame($expectedMessages === [], $form->isValid());
        $this->assertSame($expectedMessages, $form->getMessages());
    }

    /**
     * @return \Iterator<string, array{array<string, mixed>, array<string, array<string, string>>}>
     */
    public static function postProvider(): \Iterator
    {
        $missing = ['fileCount' => ['fileCountTooFew' => 'lva-tm-details-details-certificate-required']];
        $file = ['file-1' => ['id' => '1', 'version' => '1']];

        yield 'nothing uploaded' => [['fileCount' => ''], $missing];
        yield 'nothing uploaded, count rendered as zero' => [['fileCount' => '0'], $missing];
        yield 'uploaded' => [['fileCount' => '', 'list' => $file], []];
        yield 'ajax upload, which does not post the count' => [['upload' => 'Upload'], []];
    }

    private static function form(): FormInterface
    {
        $container = new ServiceManager();
        $container->setService('FormElementManager', new FormElementManager(new ServiceManager()));
        $container->setService('ValidatorManager', new ValidatorPluginManager(new ServiceManager()));
        $container->setService('FilterManager', new FilterPluginManager(new ServiceManager()));

        return (new FormAnnotationBuilderFactory())($container, 'FormAnnotationBuilder')
            ->createForm(Certificate::class);
    }
}
