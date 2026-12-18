<?php

namespace Common\Form\Model\Form\Lva\Fieldset;

use Laminas\Form\Annotation as Form;

#[Form\Options([])]
class OperatingCentres
{
    #[Form\Attributes(['value' => ''])]
    #[Form\Type('Hidden')]
    public $version;

    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthHgvVehicles')]
    #[Form\Options(['label' => 'application_operating-centres_authorisation.data.totAuthHgvVehiclesFieldset.hgvs-label', 'hint' => 'markup-operating-centres-authorisation', 'hint-position' => 'below', 'hint-wrapper-element' => 'div', 'hint-for' => 'totAuthHgvVehicles', 'wrapperElement' => 'div', 'label-as-heading' => true])]
    public $totAuthHgvVehiclesFieldset;

    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthLgvVehicles')]
    #[Form\Options(['label' => 'application_operating-centres_authorisation.data.totAuthLgvVehiclesFieldset.label', 'wrapperElement' => 'div', 'label-as-heading' => true])]
    public $totAuthLgvVehiclesFieldset;

    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotAuthTrailers')]
    #[Form\Options(['label' => 'application_operating-centres_authorisation.data.totAuthTrailersFieldset.label', 'wrapperElement' => 'div', 'label-as-heading' => true])]
    public $totAuthTrailersFieldset;

    #[Form\ComposedObject('Common\Form\Model\Form\Lva\Fieldset\OperatingCentresTotCommunityLicences')]
    #[Form\Options(['label' => 'application_operating-centres_authorisation.data.totCommunityLicencesFieldset.label', 'wrapperElement' => 'div', 'label-as-heading' => true])]
    public $totCommunityLicencesFieldset;
}
