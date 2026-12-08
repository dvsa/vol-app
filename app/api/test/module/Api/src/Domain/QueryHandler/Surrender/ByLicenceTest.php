<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Domain\QueryHandler\Surrender;

use Dvsa\OlcsTest\Api\Domain\QueryHandler\QueryHandlerTestCase;
use Dvsa\Olcs\Api\Domain\QueryHandler\Result;
use Dvsa\Olcs\Api\Domain\QueryHandler\Surrender\ByLicence as QryHandler;
use Dvsa\Olcs\Api\Domain\Repository\GoodsDisc as GoodsDiscRepo;
use Dvsa\Olcs\Api\Domain\Repository\PsvDisc as PsvDiscRepo;
use Dvsa\Olcs\Api\Domain\Repository\Surrender as SurrenderRepo;
use Dvsa\Olcs\Api\Domain\Repository\SystemParameter as SystemParameterRepo;
use Dvsa\Olcs\Api\Domain\Util\DateTime\DateTime;
use Dvsa\Olcs\Api\Entity\Surrender;
use Dvsa\Olcs\Transfer\Query\Surrender\ByLicence;
use Mockery as m;
use Dvsa\Olcs\Api\Entity\Licence\Licence;

final class ByLicenceTest extends QueryHandlerTestCase
{
    public function setUp(): void
    {
        $this->sut = new QryHandler();
        $this->mockRepo('Surrender', SurrenderRepo::class);
        $this->mockRepo('SystemParameter', SystemParameterRepo::class);
        $this->mockRepo('GoodsDisc', GoodsDiscRepo::class);
        $this->mockRepo('PsvDisc', PsvDiscRepo::class);
        parent::setUp();
    }

    public function testQueryHandle(): void
    {
        $query = ByLicence::create(['id' => 1]);

        $surrender = m::mock(Surrender::class);
        $licence = m::mock(Licence::class);
        $surrender->shouldReceive('getLicence')->withNoArgs()->twice()->andReturn($licence);
        $correspondenceCd = m::mock();
        $licence->expects('getCorrespondenceCd')->withNoArgs()->andReturn($correspondenceCd);
        $address = m::mock();
        $correspondenceCd->expects('getAddress')->withNoArgs()->andReturn($address);
        $address->expects('getLastModifiedOn')->withNoArgs()->andReturn(new DateTime());
        $licenceType = m::mock();
        $licence->expects('getLicenceType')->withNoArgs()->andReturn($licenceType);
        $licenceType->expects('getId')->withNoArgs()->andReturn('ltyp_si');
        $this->repoMap['Surrender']->shouldAllowMockingMethod('fetchOneByLicence')->expects(
            'fetchOneByLicence'
        )->with(1, 1)->andReturn($surrender);

        $this->repoMap['SystemParameter']->expects(
            'getDisableGdsVerifySignatures'
        )->withNoArgs()->andReturn(true);

        $this->repoMap['GoodsDisc']->expects('countForLicence')->with($query->getId())
            ->andReturn(9);

        $this->repoMap['PsvDisc']->expects('countForLicence')->with($query->getId())
            ->andReturn(7);

        $expected = new Result(
            $surrender,
            [
                'licence' => [
                    'correspondenceCd' => [
                        'address' => [
                            'countryCode',
                        ],
                        'phoneContacts' => [
                            'phoneContactType',
                        ]
                    ],
                    'organisation'
                ],
                'status',
                'licenceDocumentStatus',
                'communityLicenceDocumentStatus',
                'digitalSignature',
                'signatureType'
            ],
            [
                'disableSignatures' => true,
                'goodsDiscsOnLicence' => 9,
                'psvDiscsOnLicence' => 7,
                'addressLastModified' => new DateTime(),
                'isInternationalLicence' => true

            ]
        );
        $this->assertEquals($expected, $this->sut->handleQuery($query));
    }
}
