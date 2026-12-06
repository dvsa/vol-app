<?php

declare(strict_types=1);

/**
 * SubmissionSections Element Tests
 *
 * @author shaun.lizzio@valtech.co.uk>
 */

namespace OlcsTest\Form\Element;

use Olcs\Form\Element\SubmissionSections;
use Mockery\Adapter\Phpunit\MockeryTestCase as TestCase;
use Mockery as m;

/**
 * SubmissionSections Element Tests
 *
 * @author Shaun Lizzio <shaun.lizzio@valtech.co.uk>
 */
final class SubmissionSectionsTest extends TestCase
{
    public function testGetInputSpecification(): void
    {
        $sut = new SubmissionSections();
        $this->assertIsArray($sut->getInputSpecification());
        $this->assertArrayHasKey('name', $sut->getInputSpecification());
        $this->assertArrayHasKey('filters', $sut->getInputSpecification());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('getSubmissionSectionsProvider')]
    public function testSetValue(mixed $submissionType, mixed $submissionTypeSubmit, mixed $sections): void
    {
        $data = [
            'submissionType' => $submissionType,
            'submissionTypeSubmit' => $submissionTypeSubmit,
            'sections' => $sections
        ];
        $sut = new SubmissionSections();

        $mockSelect = m::mock(\Laminas\Form\Element\Select::class);
        $mockSelect->expects('setValue')->with($data['submissionType'])->andReturnNull();
        $sut->setSubmissionType($mockSelect);

        $mockMultiCheckbox = m::mock(\Laminas\Form\Element\MultiCheckbox::class);
        $mockMultiCheckbox->expects('setValue')->with(m::type('array'))->andReturnNull();
        $mockMultiCheckbox->shouldReceive('getValueOptions')
            ->withNoArgs()->andReturn(['operating-centres' => 'Operating centres']);
        $mockMultiCheckbox->shouldReceive('setValueOptions')->andReturnNull();

        $sut->setSections($mockMultiCheckbox);

        $sut->setValue($data);

        $this->assertEquals($sut->getSubmissionType(), $mockSelect);
        $this->assertEquals($sut->getSections(), $mockMultiCheckbox);
        $this->assertNotEmpty($sut->getSections());
    }

    public function testSetValueBusRegPreselectedSections(): void
    {
        $sut = new SubmissionSections();

        $mockSelect = m::mock(\Laminas\Form\Element\Select::class);
        $mockSelect->shouldReceive('setValue')->once()->with('submission_type_o_bus_reg')->andReturnNull();
        $sut->setSubmissionType($mockSelect);

        $mockMultiCheckbox = m::mock(\Laminas\Form\Element\MultiCheckbox::class);
        // getPreselectedSectionsForType() merges the mandatory sections in front of the
        // per-type list, and both name case-outline and people, so those two appear twice.
        $mockMultiCheckbox->shouldReceive('setValue')->once()->with(
            [
                'case-summary',
                'case-outline',
                'people',
                'outstanding-applications',
                'case-outline',
                'people',
                'annex',
                'bus-reg-app-details',
                'transport-authority-comments',
            ]
        )->andReturnNull();
        $sut->setSections($mockMultiCheckbox);

        $sut->setValue(['submissionType' => 'submission_type_o_bus_reg']);
    }

    /**
     * Tests prepare submissionSections element for Non-TM
     */
    public function testPrepareElementNonTm(): void
    {

        $name = 'test';

        $sut = new SubmissionSections();

        $mockSelect = m::mock(\Laminas\Form\Element\Select::class);
        $mockSelect->expects('setName')->with($name . '[submissionType]')->andReturnNull();

        $sut->setSubmissionType($mockSelect);

        $mockTm = m::mock(\Laminas\Form\Element\Hidden::class);
        $mockTm->expects('setName')->with($name . '[transportManager]')->andReturnNull();
        $mockTm->expects('getValue')->withNoArgs()->andReturnNull();

        $sut->setTransportManager($mockTm);

        $mockMultiCheckbox = m::mock(\Laminas\Form\Element\MultiCheckbox::class);
        $mockMultiCheckbox->expects(
            'getValueOptions'
        )->withNoArgs()->andReturn(
            [
                'case-summary' => 'Case Summary',
                'introduction' => 'Case Introduction',
                'people' => 'People',
                'case-outline' => 'Cases',
                'most-serious-infringement' => 'Most serious infringment',
                'outstanding-applications' => 'Outstanding applications'
            ]
        );
        $mockMultiCheckbox->expects('setValueOptions')->andReturnNull();
        $mockMultiCheckbox->expects('setOptions')->with(['label_position' => 'append'])->andReturnNull();
        $mockMultiCheckbox->expects('setName')->with($name . '[sections]')->andReturnNull();

        $sut->setSections($mockMultiCheckbox);

        $mockSubmitButton = m::mock(\Laminas\Form\Element\Button::class);
        $mockSubmitButton->expects('setName')->with($name . '[submissionTypeSubmit]')->andReturnNull();

        $sut->setSubmissionTypeSubmit($mockSubmitButton);

        $sut->setName($name);

        $mockForm = new \Laminas\Form\Form();

        $sut->prepareElement($mockForm);

        $this->assertNotEmpty($sut->getSections());
        $this->assertNotEmpty($sut->getSubmissionType());
    }

    /**
     * Tests prepare submissionSections element for TM
     */
    public function testPrepareElementForTm(): void
    {
        $name = 'test';
        $transportManagerId = 3;

        $sut = new SubmissionSections();

        $mockSelect = m::mock(\Laminas\Form\Element\Select::class);
        $mockSelect->expects('setName')->with($name . '[submissionType]')->andReturnNull();

        $sut->setSubmissionType($mockSelect);

        $mockTm = m::mock(\Laminas\Form\Element\Hidden::class);
        $mockTm->expects('setName')->with($name . '[transportManager]')->andReturnNull();
        $mockTm->expects('getValue')->withNoArgs()->andReturn($transportManagerId);

        $sut->setTransportManager($mockTm);

        $mockMultiCheckbox = m::mock(\Laminas\Form\Element\MultiCheckbox::class);
        $mockMultiCheckbox->expects(
            'getValueOptions'
        )->withNoArgs()->andReturn(
            [
                'case-summary' => 'Case Summary',
                'introduction' => 'Case Introduction',
                'people' => 'People',
                'case-outline' => 'Cases',
                'outstanding-applications' => 'Outstanding applications'
            ]
        );
        $mockMultiCheckbox->expects('setValueOptions')
            ->with(['case-outline' => ['label' => 'Cases', 'selected' => 'selected', 'disabled' => true]])
            ->andReturnNull();
        $mockMultiCheckbox->expects('setOptions')->with(['label_position' => 'append'])->andReturnNull();
        $mockMultiCheckbox->expects('setName')->with($name . '[sections]')->andReturnNull();

        $sut->setSections($mockMultiCheckbox);

        $mockSubmitButton = m::mock(\Laminas\Form\Element\Button::class);
        $mockSubmitButton->expects('setName')->with($name . '[submissionTypeSubmit]')->andReturnNull();

        $sut->setSubmissionTypeSubmit($mockSubmitButton);

        $sut->setName($name);

        $mockForm = new \Laminas\Form\Form();

        $sut->prepareElement($mockForm);

        $this->assertNotEmpty($sut->getSections());
        $this->assertNotEmpty($sut->getSubmissionType());
    }

    public static function getSubmissionSectionsProvider(): \Iterator
    {
        yield [
            'sub_type1',
            null,
            [
                'section 1',
                'section 2'
            ]
        ];
        yield [
            'sub_type2',
            null,
            []
        ];
        yield [
            'submission_type_o_tm',
            null,
            null
        ];
        yield [
            'submission_type_o_bus_reg',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_clo_fep',
            'pressed',
            [
                'waive-fee-late-fee'
            ]
        ];
        yield [
            'submission_type_o_clo_g',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_clo_psv',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_env',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_irfo',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_mlh_clo',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_mlh_otc',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_otc',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_tm',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_schedule_41',
            'pressed',
            [
                'operating-centres'
            ]
        ];
        yield [
            'submission_type_o_impounding',
            'pressed',
            [
                'statements'
            ]
        ];
        yield [
            'submission_type_o_ni_tru',
            'pressed',
            [
                'statements'
            ]
        ];
        yield [
            'UNKNOWN_submission_type',
            'pressed',
            [
                'statements'
            ]
        ];
    }
}
