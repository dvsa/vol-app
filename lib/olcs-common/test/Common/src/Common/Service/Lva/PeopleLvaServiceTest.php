<?php

/**
 * People LVA Service tests
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */

declare(strict_types=1);

namespace CommonTest\Service\Printing;

use Common\Service\Helper\FormHelperService;
use Common\Service\Lva\PeopleLvaService;
use Common\Service\Table\TableBuilder;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery as m;
use Laminas\Form\Element;
use Laminas\Form\FieldsetInterface;
use Laminas\Form\Form;

/**
 * People LVA Service tests
 *
 * @author Nick Payne <nick.payne@valtech.co.uk>
 */
final class PeopleLvaServiceTest extends MockeryTestCase
{
    /** @var PeopleLvaService */
    private $sut;

    /** @var FormHelperService */
    private $formHelper;

    #[\Override]
    protected function setUp(): void
    {
        $this->formHelper = m::mock(FormHelperService::class);

        $this->sut = new PeopleLvaService($this->formHelper);
    }

    public function testLockPersonForm(): void
    {
        $mockTitleElement = m::Mock(Element::class);

        $fieldset = m::mock(FieldsetInterface::class);
        $fieldset->expects('has')
            ->with('title')
            ->andReturn(true);
        $fieldset->shouldReceive('has')->times(5)
            ->andReturn(false);
        $fieldset->expects('get')
            ->with('title')
            ->andReturn($mockTitleElement);

        /** @var Form|m\Mock $form */
        $form = m::mock(Form::class);
        $form->expects('get')
            ->with('data')
            ->andReturn($fieldset);
        $form->shouldReceive('setAttribute')
            ->with('locked', true)
            ->once()
            ->andReturnNull();

        $this->formHelper->shouldReceive('lockElement')
            ->with($mockTitleElement, 'people.org_t_rc.title.locked')
            ->once()
            ->andReturnNull()
            ->shouldReceive('disableElement')
            ->with($form, 'data->title')
            ->once()
            ->andReturnNull()
            ->shouldReceive('remove')
            ->with($form, 'form-actions->submit')
            ->once()
            ->andReturnNull();

        $this->sut->lockPersonForm($form, 'org_t_rc');
    }

    public function testLockPartnershipForm(): void
    {
        /** @var Form|m\Mock $form */
        $form = m::mock(Form::class);

        $table = m::mock(TableBuilder::class);
        $table->shouldReceive('removeActions')->withNoArgs()
            ->once()
            ->andReturnNull();
        $table->shouldReceive('removeColumn')
            ->with('select')
            ->once()
            ->andReturnNull();

        $this->sut->lockPartnershipForm($form, $table);
    }

    public function testLockOrganisationForm(): void
    {
        /** @var Form|m\Mock $form */
        $form = m::mock(Form::class);

        $table = m::mock(TableBuilder::class);
        $table->shouldReceive('removeActions')->withNoArgs()
            ->once()
            ->andReturnNull();
        $table->shouldReceive('removeColumn')
            ->with('select')->once()->andReturnNull();
        $table->shouldReceive('removeColumn')
            ->with('actionLinks')
            ->once()
            ->andReturnNull();

        $this->sut->lockOrganisationForm($form, $table);
    }
}
