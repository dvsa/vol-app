<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Permits\Common;

use Dvsa\Olcs\Api\Service\Permits\Common\PermitTypeConfig;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * PermitTypeConfigTest
 *
 * @author Jonathan Thomas <jonathan@opalise.co.uk>
 */
final class PermitTypeConfigTest extends MockeryTestCase
{
    public const string RESTRICTED_COUNTRIES_QUESTION_KEY = 'restricted.countries.question.key';

    public const array RESTRICTED_COUNTRY_IDS = ['ES', 'FR', 'DE'];

    private PermitTypeConfig $permitTypeConfig;

    public function setUp(): void
    {
        $this->permitTypeConfig = new PermitTypeConfig(
            self::RESTRICTED_COUNTRIES_QUESTION_KEY,
            self::RESTRICTED_COUNTRY_IDS
        );

        parent::setUp();
    }

    public function testGetRestrictedCountriesQuestionKey(): void
    {
        $this->assertSame(
            self::RESTRICTED_COUNTRIES_QUESTION_KEY,
            $this->permitTypeConfig->getRestrictedCountriesQuestionKey()
        );
    }

    public function testGetRestrictedCountryIds(): void
    {
        $this->assertSame(
            self::RESTRICTED_COUNTRY_IDS,
            $this->permitTypeConfig->getRestrictedCountryIds()
        );
    }
}
