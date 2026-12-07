<?php

declare(strict_types=1);

namespace Dvsa\OlcsTest\Api\Service\Submission\Sections;

/**
 * Class PeopleTest
 * @author Shaun Lizzio <shaun@valtech.co.uk>
 */
final class PeopleTest extends AbstractSubmissionSectionTestCase
{
    protected $submissionSection = \Dvsa\Olcs\Api\Service\Submission\Sections\People::class;

    /**
     * Filter provider
     *
     * @return \Iterator<(int | string), mixed>
     */
    public static function sectionTestProvider(): \Iterator
    {
        $case = static fn () => static::getCase();

        $expectedResult = [
            'data' => [
                'tables' => [
                    'people' => [
                        1 => [
                            'id' => 1,
                            'title' => 'title-desc',
                            'forename' => 'fn1',
                            'familyName' => 'sn1',
                            'birthDate' => '01/01/1977',
                            'disqualificationStatus' => 'None'
                        ]
                    ]
                ]
            ]
        ];

        yield [$case, $expectedResult];

        $caseWithExplanation = static function () {
            $case = static::getCase();
            $case->getApplication()->setPeopleCompaniesHouseDetails('One director <b>resigned</b>');

            return $case;
        };

        $expectedResult['data']['text'] = 'Operator explanation of differences from Companies House: '
            . 'One director &lt;b&gt;resigned&lt;/b&gt;';

        yield [$caseWithExplanation, $expectedResult];
    }
}
