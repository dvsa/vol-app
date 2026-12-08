<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Bilateral\Metadata;

use Dvsa\Olcs\Api\Domain\Repository\IrhpPermitStock as IrhpPermitStockRepository;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitApplication;
use Dvsa\Olcs\Api\Entity\Permits\IrhpPermitStock;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\FieldsGeneratorInterface;
use Dvsa\Olcs\Api\Service\Permits\Bilateral\Metadata\PeriodGenerator;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use RuntimeException;

/**
 * PeriodGeneratorTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class PeriodGeneratorTest extends MockeryTestCase
{
    public const string BEHAVIOUR_NAME = 'behaviourName';

    public const int STOCK_ID = 99;

    private IrhpPermitStockRepository&m\MockInterface $irhpPermitStockRepo;

    private PeriodGenerator $periodGenerator;

    private FieldsGeneratorInterface&m\MockInterface $fieldsGenerator;

    #[\Override]
    public function setUp(): void
    {
        $this->irhpPermitStockRepo = m::mock(IrhpPermitStockRepository::class);

        $this->periodGenerator = new PeriodGenerator($this->irhpPermitStockRepo);

        $this->periodGenerator->registerFieldsGenerator(
            'someBehaviour',
            m::mock(FieldsGeneratorInterface::class)
        );

        $this->fieldsGenerator = m::mock(FieldsGeneratorInterface::class);
        $this->periodGenerator->registerFieldsGenerator(
            self::BEHAVIOUR_NAME,
            $this->fieldsGenerator
        );

        $this->periodGenerator->registerFieldsGenerator(
            'someBehaviour',
            $this->fieldsGenerator
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dpGenerate')]
    public function testGenerate(bool $hasIrhpPermitApplication): void
    {
        $irhpPermitApplication = $hasIrhpPermitApplication ? m::mock(IrhpPermitApplication::class) : null;

        $fieldsResponse = [
            'fieldsResponseKey1' => 'fieldsResponseValue1',
            'fieldsResponseKey2' => 'fieldsResponseValue2'
        ];

        $periodNameKey = 'period.name.key';

        $irhpPermitStock = m::mock(IrhpPermitStock::class);
        $irhpPermitStock->expects('getPeriodNameKey')->withNoArgs()
            ->andReturn($periodNameKey);

        $this->irhpPermitStockRepo->expects('fetchById')
            ->with(self::STOCK_ID)
            ->andReturn($irhpPermitStock);

        $this->fieldsGenerator->expects('generate')
            ->with($irhpPermitStock, $irhpPermitApplication)
            ->andReturn($fieldsResponse);

        $expected = [
            'id' => self::STOCK_ID,
            'key' => $periodNameKey,
            'fields' => $fieldsResponse
        ];

        $this->assertSame(
            $expected,
            $this->periodGenerator->generate(self::STOCK_ID, self::BEHAVIOUR_NAME, $irhpPermitApplication)
        );
    }

    public static function dpGenerate(): \Iterator
    {
        yield [true];
        yield [false];
    }

    public function testGenerateException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No fields generator found for behaviour name unknownBehaviour');

        $this->periodGenerator->generate(self::STOCK_ID, 'unknownBehaviour', m::mock(IrhpPermitApplication::class));
    }
}
