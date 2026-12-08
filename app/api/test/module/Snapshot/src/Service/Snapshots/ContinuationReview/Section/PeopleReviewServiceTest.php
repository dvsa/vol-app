<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Snapshot\Service\Snapshots\ContinuationReview\Section;

use Doctrine\Common\Collections\ArrayCollection;
use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\AbstractReviewServiceServices;
use Dvsa\Olcs\Snapshot\Service\Snapshots\ContinuationReview\Section\PeopleReviewService;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Dvsa\Olcs\Api\Entity\Licence\ContinuationDetail;
use Laminas\I18n\Translator\TranslatorInterface;
use Dvsa\Olcs\Api\Entity\Organisation\Organisation;

/**
 * People review service test
 *
 * @author Alex Peshkov <alex.peshkov@valtech.co.uk>
 */
final class PeopleReviewServiceTest extends MockeryTestCase
{
    /** @var PeopleReviewService review service */
    protected $sut;

    #[\Override]
    public function setUp(): void
    {
        $mockTranslator = m::mock(TranslatorInterface::class)
            ->shouldReceive('translate')->with('continuations.people-empty-table-message.org_t_rc')
            ->andReturnUsing(
                fn($arg) => $arg . '_translated'
            )
            ->getMock();

        $abstractReviewServiceServices = m::mock(AbstractReviewServiceServices::class);
        $abstractReviewServiceServices->expects('getTranslator')
            ->withNoArgs()
            ->andReturn($mockTranslator);

        $this->sut = new PeopleReviewService($abstractReviewServiceServices);
    }

    public function testGetConfigFromData(): void
    {
        $continuationDetail = new ContinuationDetail();

        $organisationPersons = new ArrayCollection();

        $organisationPerson1 = m::mock()
            ->shouldReceive('getPerson')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('getTitle')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getDescription')->withNoArgs()
                            ->andReturn('Mr')
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->shouldReceive('getForename')->withNoArgs()
                    ->andReturn('Foo')
                    ->once()
                    ->shouldReceive('getFamilyName')->withNoArgs()
                    ->andReturn('Bar')
                    ->once()
                    ->shouldReceive('getBirthDate')
                    ->with(true)
                    ->andReturn(new \DateTime('1980-02-01'))
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $organisationPerson2 = m::mock()
            ->shouldReceive('getPerson')->withNoArgs()
            ->andReturn(
                m::mock()
                    ->shouldReceive('getTitle')->withNoArgs()
                    ->andReturn(
                        m::mock()
                            ->shouldReceive('getDescription')->withNoArgs()
                            ->andReturn('Doctor')
                            ->once()
                            ->getMock()
                    )
                    ->once()
                    ->shouldReceive('getForename')->withNoArgs()
                    ->andReturn('Baz')
                    ->once()
                    ->shouldReceive('getFamilyName')->withNoArgs()
                    ->andReturn('Cake')
                    ->once()
                    ->shouldReceive('getBirthDate')
                    ->with(true)
                    ->andReturn(null)
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $organisationPersons->add($organisationPerson1);
        $organisationPersons->add($organisationPerson2);

        $mockLicence = m::mock(Licence::class)
            ->shouldReceive('getOrganisation')->withNoArgs()
            ->andReturn(
                m::mock(Organisation::class)
                    ->shouldReceive('getOrganisationPersons')->withNoArgs()
                    ->andReturn($organisationPersons)
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $continuationDetail->setLicence($mockLicence);

        $expected = [
            [
                ['value' => 'continuations.people-section.table.name', 'header' => true],
                ['value' => 'continuations.people-section.table.date-of-birth', 'header' => true]
            ],
            [
                ['value' => 'Doctor Baz Cake'],
                ['value' => '']
            ],
            [
                ['value' => 'Mr Foo Bar'],
                ['value' => '01/02/1980']
            ]
        ];

        $this->assertSame($expected, $this->sut->getConfigFromData($continuationDetail));
    }

    public function testGetConfigFromDataNoPersons(): void
    {
        $continuationDetail = new ContinuationDetail();

        $organisationPersons = new ArrayCollection();

        $mockLicence = m::mock(Licence::class)
            ->shouldReceive('getOrganisation')->withNoArgs()
            ->andReturn(
                m::mock(Organisation::class)
                    ->shouldReceive('getOrganisationPersons')->withNoArgs()
                    ->andReturn($organisationPersons)
                    ->once()
                    ->shouldReceive('getType')->withNoArgs()
                    ->andReturn(
                        m::mock()
                        ->shouldReceive('getId')->withNoArgs()
                        ->andReturn('org_t_rc')
                        ->once()
                        ->getMock()
                    )
                    ->once()
                    ->getMock()
            )
            ->once()
            ->getMock();

        $continuationDetail->setLicence($mockLicence);

        $this->assertSame(
            ['emptyTableMessage' => 'continuations.people-empty-table-message.org_t_rc_translated'],
            $this->sut->getConfigFromData($continuationDetail)
        );
    }
}
