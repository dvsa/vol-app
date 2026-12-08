<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\Validation\Handlers\Document;

use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\OlcsTest\Api\Domain\Validation\Handlers\AbstractHandlerTestCase;
use Mockery as m;
use Dvsa\Olcs\Api\Domain\Validation\Handlers\Document\CanCreateDocument;

#[\PHPUnit\Framework\Attributes\CoversClass(\Dvsa\Olcs\Api\Domain\Validation\Handlers\Document\CanCreateDocument::class)]
final class CanCreateDocumentTest extends AbstractHandlerTestCase
{
    /**
     * @var CanCreateDocument
     */
    protected $sut;

    public function setUp(): void
    {
        $this->sut = new CanCreateDocument();

        $this->sut->setAllowedExtensions(
            [
                CanCreateDocument::EXTENSIONS_KEY_EXTERNAL => 'pdf,RTF,jpG , EXT ',
                CanCreateDocument::EXTENSIONS_KEY_INTERNAL => 'pdf,RTF,jpG , INT ',
            ]
        );

        parent::setUp();
    }

    public function testIsValid(): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->twice()
            ->andReturn(false);
        $this->mockUser()->shouldReceive('isSystemUser')->withNoArgs()->twice()
            ->andReturn(false)
            ->getMock();

        /** @var CommandInterface|m\MockInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.pdf');
        $dto->shouldReceive('getLicence')->withNoArgs()->twice()->andReturn(176);
        $dto->shouldReceive('getApplication')->withNoArgs()->twice()->andReturn(276);
        $dto->shouldReceive('getCase')->withNoArgs()->twice()->andReturn(376);
        $dto->shouldReceive('getTransportManager')->withNoArgs()->twice()->andReturn(476);
        $dto->shouldReceive('getOperatingCentre')->withNoArgs()->twice()->andReturn(576);
        $dto->shouldReceive('getBusReg')->withNoArgs()->twice()->andReturn(676);
        $dto->shouldReceive('getIrfoOrganisation')->withNoArgs()->twice()->andReturn(776);
        $dto->shouldReceive('getSubmission')->withNoArgs()->twice()->andReturn(876);
        $dto->shouldReceive('getContinuationDetail')->withNoArgs()->twice()->andReturn(943);
        $dto->shouldReceive('getMessagingConversation')->withNoArgs()->times(3)->andReturn(1);

        $this->setIsValid('canAccessLicence', [176], true);
        $this->setIsValid('canAccessApplication', [276], true);
        $this->setIsValid('canAccessCase', [376], true);
        $this->setIsValid('canAccessTransportManager', [476], true);
        $this->setIsValid('canAccessOperatingCentre', [576], true);
        $this->setIsValid('canAccessBusReg', [676], true);
        $this->setIsValid('canAccessOrganisation', [776], true);
        $this->setIsValid('canAccessSubmission', [876], true);
        $this->setIsValid('canAccessContinuationDetail', [943], true);
        $this->setIsValid('canAccessConversation', [1], true);

        $this->assertTrue($this->sut->isValid($dto));
    }

    public function testIsValidEbsr(): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->twice()
            ->andReturn(false);
        $organisation = new \Dvsa\Olcs\Api\Entity\Organisation\Organisation();
        $organisation->setId(876);
        $mockUser = $this->mockUser();
        $mockUser->shouldReceive('isSystemUser')->withNoArgs()->twice()->andReturn(false);
        $organisationUsers = m::mock();
        $mockUser->expects('getOrganisationUsers')->withNoArgs()->andReturn($organisationUsers);
        $organisationUsers->shouldReceive('isEmpty')->with()->once()->andReturn(false);
        $mockUser->shouldReceive('getRelatedOrganisation')->with()->once()->andReturn($organisation);

        /** @var CommandInterface|m\MockInterface $dto */
        $dto = \Dvsa\Olcs\Transfer\Command\Document\Upload::create(
            [
                'filename' => 'foo.pdf',
                'isEbsrPack' => 1,
            ]
        );
        $this->setIsValid('canUploadEbsr', [876], true);

        $this->assertTrue($this->sut->isValid($dto));
    }

    public function testIsValidOnFalse(): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->twice()
            ->andReturn(false);
        $this->mockUser()->shouldReceive('isSystemUser')->withNoArgs()->twice()
            ->andReturn(false)
            ->getMock();

        /** @var CommandInterface|m\MockInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.pdf');
        $dto->shouldReceive('getLicence')->withNoArgs()->twice()->andReturn(176);
        $dto->shouldReceive('getApplication')->withNoArgs()->twice()->andReturn(276);
        $dto->shouldReceive('getCase')->withNoArgs()->twice()->andReturn(376);
        $dto->shouldReceive('getTransportManager')->withNoArgs()->twice()->andReturn(476);
        $dto->shouldReceive('getOperatingCentre')->withNoArgs()->twice()->andReturn(576);
        $dto->shouldReceive('getBusReg')->withNoArgs()->twice()->andReturn(676);
        $dto->shouldReceive('getIrfoOrganisation')->withNoArgs()->twice()->andReturn(776);
        $dto->shouldReceive('getSubmission')->withNoArgs()->twice()->andReturn(876);
        $dto->shouldReceive('getContinuationDetail')->withNoArgs()->twice()->andReturn(943);
        $dto->shouldReceive('getMessagingConversation')->withNoArgs()->times(3)->andReturn(1);

        $this->setIsValid('canAccessLicence', [176], true);
        $this->setIsValid('canAccessApplication', [276], true);
        $this->setIsValid('canAccessCase', [376], true);
        $this->setIsValid('canAccessTransportManager', [476], true);
        $this->setIsValid('canAccessOperatingCentre', [576], false);
        $this->setIsValid('canAccessBusReg', [676], true);
        $this->setIsValid('canAccessOrganisation', [776], true);
        $this->setIsValid('canAccessSubmission', [876], true);
        $this->setIsValid('canAccessContinuationDetail', [943], true);
        $this->setIsValid('canAccessConversation', [1], true);

        $this->assertFalse($this->sut->isValid($dto));
    }

    public function testIsValidNoChecks(): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->twice()
            ->andReturn(false);
        $this->mockUser()->shouldReceive('isSystemUser')->withNoArgs()->twice()->andReturn(false);

        /** @var CommandInterface|m\MockInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.pdf');
        $dto->expects('getLicence')->withNoArgs()->andReturn(null);
        $dto->expects('getApplication')->withNoArgs()->andReturn(null);
        $dto->expects('getCase')->withNoArgs()->andReturn(null);
        $dto->expects('getTransportManager')->withNoArgs()->andReturn(null);
        $dto->expects('getOperatingCentre')->withNoArgs()->andReturn(null);
        $dto->expects('getBusReg')->withNoArgs()->andReturn(null);
        $dto->expects('getIrfoOrganisation')->withNoArgs()->andReturn(null);
        $dto->expects('getSubmission')->withNoArgs()->andReturn(null);
        $dto->expects('getContinuationDetail')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getMessagingConversation')->withNoArgs()->twice()->andReturn(null);
        $dto->expects('getCorrelationId')->withNoArgs()->andReturn(null);

        $this->assertFalse($this->sut->isValid($dto));
    }

    public function testIsInternalUser(): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->twice()
            ->andReturn(true);
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.pdf');

        $this->assertTrue($this->sut->isValid($dto));
    }

    /**
     *
     * @param $valid
     * @param $extension
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestIsValidExtensionInternal')]
    public function testIsValidExtensionInternal(mixed $valid, mixed $extension): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)->andReturn(true);
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.' . $extension);

        if ($valid) {
            $this->assertTrue($this->sut->isValid($dto));
        } else {
            $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
            $this->sut->isValid($dto);
        }
    }

    public static function dataProviderTestIsValidExtensionInternal(): \Iterator
    {
        yield [true, 'jpg'];
        yield [true, 'JPG'];
        yield [true, 'JpG'];
        yield [true, 'rtf'];
        yield [true, 'pdf'];
        yield [false, 'GIF'];
        yield [false, 'gif'];
        yield [false, 'pd'];
        yield [false, 'pdfx'];
        // internal specific
        yield [true, 'INT'];
        // external specific
        yield [false, 'EXT'];
    }

    /**
     *
     * @param $valid
     * @param $extension
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dataProviderTestIsValidExtensionExternal')]
    public function testIsValidExtensionExternal(mixed $valid, mixed $extension): void
    {
        $this->auth->shouldReceive('isGranted')
            ->with(\Dvsa\Olcs\Api\Entity\User\Permission::INTERNAL_USER, null)
            ->andReturn(false);
        $this->mockUser()->shouldReceive('isSystemUser')->withNoArgs()->andReturn(false);

        /** @var CommandInterface|m\MockInterface $dto */
        $dto = m::mock(CommandInterface::class);
        $dto->shouldReceive('getFilename')->with()->once()->andReturn('foo.' . $extension);
        $dto->shouldReceive('getLicence')->withNoArgs()->andReturn(176);
        $dto->shouldReceive('getApplication')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getCase')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getTransportManager')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getOperatingCentre')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getBusReg')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getIrfoOrganisation')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getSubmission')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getContinuationDetail')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getMessagingConversation')->withNoArgs()->andReturn(null);
        $dto->shouldReceive('getCorrelationId')->withNoArgs()->andReturn(null);

        $this->setIsValid('canAccessLicence', [176], true);

        if ($valid) {
            $this->assertTrue($this->sut->isValid($dto));
        } else {
            $this->expectException(\Dvsa\Olcs\Api\Domain\Exception\ValidationException::class);
            $this->sut->isValid($dto);
        }
    }

    public static function dataProviderTestIsValidExtensionExternal(): \Iterator
    {
        yield [true, 'jpg'];
        yield [true, 'JPG'];
        yield [true, 'JpG'];
        yield [true, 'rtf'];
        yield [true, 'pdf'];
        yield [false, 'GIF'];
        yield [false, 'gif'];
        yield [false, 'pd'];
        yield [false, 'pdfx'];
        // internal specific
        yield [false, 'INT'];
        // external specific
        yield [true, 'EXT'];
    }
}
