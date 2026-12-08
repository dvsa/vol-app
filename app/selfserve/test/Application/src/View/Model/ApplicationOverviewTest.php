<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Application\View\Model;

use Dvsa\Olcs\Application\View\Model\ApplicationOverview;

final class ApplicationOverviewTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Test constructor with set variables
     */
    #[\PHPUnit\Framework\Attributes\Group('applicationOverview')]
    public function testSetVariables(): void
    {
        $data = [
            'id' => 1,
            'createdOn' => '2014-01-01',
            'status' => ['id' => 'status'],
            'submissionForm' => 'form',
            'receivedDate' => '2014-01-01',
            'targetCompletionDate' => '2014-01-01',
        ];
        $overview = new ApplicationOverview($data);
        $this->assertSame($overview->applicationId, 1);
        $this->assertSame($overview->createdOn, '01 January 2014');
        $this->assertSame($overview->status, 'status');
        $this->assertSame($overview->receivedDate, '2014-01-01');
        $this->assertSame($overview->completionDate, '2014-01-01');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('progressProvider')]
    public function testProgressCalculation($sections, $expectedX, $expectedY): void
    {
        $data = [
            'id'                   => 1,
            'idIndex'              => 'application',
            'createdOn'            => '2015-01-14',
            'status'               => ['id' => 'status'],
            'submissionForm'       => 'form',
            'receivedDate'         => '2015-01-14',
            'targetCompletionDate' => '2015-01-14',
            'licence'              => [
                'organisation' => [
                    'type' => [
                        'id' => 'org_typ_rc'
                    ]
                ]
            ]
        ];

        $overview = new ApplicationOverview($data, $sections);

        $variables = $overview->getVariables();
        $this->assertSame($expectedX, $variables['progressX']);
        $this->assertSame($expectedY, $variables['progressY']);
    }

    /**
     * @return (bool[][]|int)[][]
     *
     * @psalm-return array{'no sections': list{array<never, never>, 0, 0}, '1 section': list{array{type_of_licence: array{enabled: true, complete: false}}, 0, 1}, '2 sections': list{array{type_of_licence: array{enabled: true, complete: false}, business_type: array{enabled: true, complete: false}}, 0, 2}, '2 sections 1 complete': list{array{type_of_licence: array{enabled: true, complete: false}, business_type: array{enabled: true, complete: true}}, 1, 2}, 'all complete': list{array{type_of_licence: array{enabled: true, complete: true}, business_type: array{enabled: true, complete: true}, business_details: array{enabled: true, complete: true}}, 3, 3}}
     */
    public static function progressProvider(): array
    {
        return [
            'no sections' => [[], 0, 0],
            '1 section' => [
                [
                    'type_of_licence' => ['enabled' => true, 'complete' => false],
                ],
                0,
                1
            ],
            '2 sections' => [
                [
                    'type_of_licence' => ['enabled' => true, 'complete' => false],
                    'business_type'   => ['enabled' => true, 'complete' => false],
                ],
                0,
                2
            ],
            '2 sections 1 complete' => [
                [
                    'type_of_licence' => ['enabled' => true, 'complete' => false],
                    'business_type'   => ['enabled' => true, 'complete' => true],
                ],
                1,
                2
            ],
            'all complete' => [
                [
                    'type_of_licence'  => ['enabled' => true, 'complete' => true],
                    'business_type'    => ['enabled' => true, 'complete' => true],
                    'business_details' => ['enabled' => true, 'complete' => true],
                ],
                3,
                3
            ],
        ];
    }
}
