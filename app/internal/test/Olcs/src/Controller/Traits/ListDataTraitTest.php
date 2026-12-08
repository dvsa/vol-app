<?php

declare(strict_types=1);

namespace OlcsTest\Controller\Traits;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use OlcsTest\Controller\Traits\Stub\StubListDataTrait;
use Common\Service\Cqrs\Response;

#[\PHPUnit\Framework\Attributes\CoversTrait(\Olcs\Controller\Traits\ListDataTrait::class)]
final class ListDataTraitTest extends MockeryTestCase
{
    private StubListDataTrait $sut;
    private Response&m\MockInterface $mockResponse;

    #[\Override]
    public function setUp(): void
    {
        $this->mockResponse = m::mock(\Common\Service\Cqrs\Response::class);

        $this->sut = new \OlcsTest\Controller\Traits\Stub\StubListDataTrait();
        $this->sut->setHandleQueryResponse($this->mockResponse);
    }

    public function testGetListDataEnforcementArea(): void
    {
        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(true);
        $this->mockResponse->expects('getResult')->withNoArgs()->andReturn(
            [
                'trafficAreaEnforcementAreas' => [
                    ['enforcementArea' => ['id' => 'V15', 'name' => 'Foo']],
                    ['enforcementArea' => ['id' => 'X16', 'name' => 'Bar']],
                ]
            ]
        );

        $result = $this->sut->getListDataEnforcementArea('X', 'Option1');

        $this->assertSame(['' => 'Option1', 'V15' => 'Foo', 'X16' => 'Bar'], $result);
    }

    public function testGetListDataEnforcementAreaError(): void
    {
        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(false);

        $result = $this->sut->getListDataEnforcementArea('X');

        $this->assertSame([], $result);
    }

    public function testGetListDataOptionsApiErr(): void
    {
        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(false);

        $this->assertSame([], $this->sut->getListDataUser());
    }

    public function testGetListDataOptions(): void
    {
        $respResult = [
            'results' => [
                [
                    'id' => 'unit_Id1',
                    'loginId' => 'unit_Val1',
                ],
            ],
        ];

        $this->mockResponse
            ->shouldReceive('isOk')->withNoArgs()->once()->andReturn(true)
            ->shouldReceive('getResult')->withNoArgs()->once()->andReturn($respResult);

        $actual = $this->sut->getListDataUser(null, ['unit_Key' => 'unit_Val']);

        $this->assertSame([
            'unit_Key' => 'unit_Val',
            'unit_Id1' => 'unit_Val1',
        ], $actual);
    }

    /**
     * Old and new letters run side by side: every template keeps its own old letter entry, and
     * each letter type gets one [New] entry at the top.
     */
    public function testLinkedTemplatesListBothOldLettersAndOneNewEntryPerLetterType(): void
    {
        $this->mockResponse->shouldReceive('getResult')->withNoArgs()->twice()->andReturn(
            ['isEnabled' => true],
            ['results' => [
                ['id' => 7, 'description' => 'GV - 1st request for supporting docs',
                    'letterType' => ['id' => 7, 'name' => 'First and Finals GB']],
                ['id' => 8, 'description' => 'GV - final request for supporting docs',
                    'letterType' => ['id' => 7, 'name' => 'First and Finals GB']],
                ['id' => 12, 'description' => 'A legacy RTF template'],
            ]]
        );
        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(true);

        $result = $this->sut->getListDataDocTemplates(9, 31, 'Please select');

        $this->assertSame(
            [
                '' => 'Please select',
                'new-7' => '[New] First and Finals GB',
                12 => 'A legacy RTF template',
                7 => 'GV - 1st request for supporting docs',
                8 => 'GV - final request for supporting docs',
            ],
            $result
        );
    }

    public function testDocTemplatesAreUntouchedWhenTheFeatureIsOff(): void
    {
        $this->mockResponse->shouldReceive('getResult')->withNoArgs()->twice()->andReturn(
            ['isEnabled' => false],
            ['results' => [
                ['id' => 7, 'description' => 'GV - 1st request',
                    'letterType' => ['id' => 7, 'name' => 'First and Finals GB']],
                ['id' => 8, 'description' => 'GV - final request',
                    'letterType' => ['id' => 7, 'name' => 'First and Finals GB']],
            ]]
        );
        $this->mockResponse->expects('isOk')->withNoArgs()->andReturn(true);

        $result = $this->sut->getListDataDocTemplates(9, 31);

        $this->assertSame([7 => 'GV - 1st request', 8 => 'GV - final request'], $result);
    }
}
