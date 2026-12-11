<?php

declare(strict_types=1);

namespace Dvsa\Olcs\Api\Entity\Application;

use Dvsa\Olcs\Api\Domain\QueryHandler\BundleSerializableInterface;
use JsonSerializable;
use Dvsa\Olcs\Api\Entity\Traits\BundleSerializableTrait;
use Dvsa\Olcs\Api\Entity\Traits\ProcessDateTrait;
use Dvsa\Olcs\Api\Entity\Traits\ClearPropertiesWithCollectionsTrait;
use Dvsa\Olcs\Api\Entity\Traits\CreatedOnTrait;
use Dvsa\Olcs\Api\Entity\Traits\ModifiedOnTrait;
use Dvsa\Olcs\Api\Entity\Traits\SoftDeletableTrait;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * AbstractApplication Abstract Entity
 *
 * Auto-Generated
 * @source OLCS-Entity-Generator-v2
 */
#[ORM\Table(name: 'application')]
#[ORM\Index(name: 'fk_application_grant_authority_ref_data_id', columns: ['grant_authority'])]
#[ORM\Index(name: 'fk_application_vehicle_type_ref_data_id', columns: ['vehicle_type'])]
#[ORM\Index(name: 'ix_application_applied_via', columns: ['applied_via'])]
#[ORM\Index(name: 'ix_application_created_by', columns: ['created_by'])]
#[ORM\Index(name: 'ix_application_digital_signature_id', columns: ['digital_signature_id'])]
#[ORM\Index(name: 'ix_application_goods_or_psv', columns: ['goods_or_psv'])]
#[ORM\Index(name: 'ix_application_interim_status', columns: ['interim_status'])]
#[ORM\Index(name: 'ix_application_last_modified_by', columns: ['last_modified_by'])]
#[ORM\Index(name: 'ix_application_licence_id', columns: ['licence_id'])]
#[ORM\Index(name: 'ix_application_licence_type', columns: ['licence_type'])]
#[ORM\Index(name: 'ix_application_psv_which_vehicle_sizes', columns: ['psv_which_vehicle_sizes'])]
#[ORM\Index(name: 'ix_application_signature_type', columns: ['signature_type'])]
#[ORM\Index(name: 'ix_application_status', columns: ['status'])]
#[ORM\Index(name: 'ix_application_variation_type', columns: ['variation_type'])]
#[ORM\Index(name: 'ix_application_withdrawn_reason', columns: ['withdrawn_reason'])]
#[ORM\MappedSuperclass]
#[ORM\HasLifecycleCallbacks]
#[Gedmo\SoftDeleteable(fieldName: 'deletedDate', timeAware: true)]
abstract class AbstractApplication implements BundleSerializableInterface, JsonSerializable, \Stringable
{
    use BundleSerializableTrait;
    use ProcessDateTrait;
    use ClearPropertiesWithCollectionsTrait;
    use CreatedOnTrait;
    use ModifiedOnTrait;
    use SoftDeletableTrait;

    /**
     * Primary key.  Auto incremented if numeric.
     *
     * @var int
     */
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id', nullable: false, options: ['unsigned' => true])]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    protected $id;

    /**
     * Licence can have many applications, even several being processed at the same time
     *
     * @var \Dvsa\Olcs\Api\Entity\Licence\Licence
     */
    #[ORM\JoinColumn(name: 'licence_id', referencedColumnName: 'id', nullable: false)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\Licence\Licence::class, inversedBy: 'applications', fetch: 'LAZY', cascade: ['persist'])]
    protected $licence;

    /**
     * Applications, once submitted, are new. Can then be granted or not. Normally become valid.
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData
     */
    #[ORM\JoinColumn(name: 'status', referencedColumnName: 'id', nullable: false)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $status;

    /**
     * VariationType
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'variation_type', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $variationType;

    /**
     * PSV Vehicle size
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'psv_which_vehicle_sizes', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $psvWhichVehicleSizes;

    /**
     * Restricted, Standard International etc.
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'licence_type', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $licenceType;

    /**
     * Application for a good or passenger service vehicle licence.
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'goods_or_psv', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $goodsOrPsv;

    /**
     * VehicleType
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'vehicle_type', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $vehicleType;

    /**
     * The authority under which an application was granted
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'grant_authority', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $grantAuthority;

    /**
     * Reason for withdrawing application. Reference data.
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'withdrawn_reason', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $withdrawnReason;

    /**
     * Interim licence status.
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'interim_status', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $interimStatus;

    /**
     * AppliedVia
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData
     */
    #[ORM\JoinColumn(name: 'applied_via', referencedColumnName: 'id', nullable: false)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $appliedVia;

    /**
     * Created by
     *
     * @var \Dvsa\Olcs\Api\Entity\User\User|null
     */
    #[ORM\JoinColumn(name: 'created_by', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\User\User::class, fetch: 'LAZY')]
    #[Gedmo\Blameable(on: 'create')]
    protected $createdBy;

    /**
     * Last modified by
     *
     * @var \Dvsa\Olcs\Api\Entity\User\User|null
     */
    #[ORM\JoinColumn(name: 'last_modified_by', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\User\User::class, fetch: 'LAZY')]
    #[Gedmo\Blameable(on: 'update')]
    protected $lastModifiedBy;

    /**
     * SignatureType
     *
     * @var \Dvsa\Olcs\Api\Entity\System\RefData|null
     */
    #[ORM\JoinColumn(name: 'signature_type', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\System\RefData::class, fetch: 'LAZY')]
    protected $signatureType;

    /**
     * DigitalSignature
     *
     * @var \Dvsa\Olcs\Api\Entity\DigitalSignature|null
     */
    #[ORM\JoinColumn(name: 'digital_signature_id', referencedColumnName: 'id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: \Dvsa\Olcs\Api\Entity\DigitalSignature::class, fetch: 'LAZY')]
    protected $digitalSignature;

    /**
     * New or variation application. 0 for new, 1 for variation
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'is_variation', nullable: false)]
    protected $isVariation = 0;

    /**
     * Stores user has elected to enter vehicles. Affects application screenflow. Show screen to enter vehicles or not.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'has_entered_reg', nullable: true)]
    protected $hasEnteredReg;

    /**
     * Applicant wants to be authorised for this number of trailers.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'tot_auth_trailers', nullable: true, options: ['unsigned' => true])]
    protected $totAuthTrailers;

    /**
     * Applicant wants to be authorised for this number of vehicles for goods. Will be sum of the psv columns for psv.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'tot_auth_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $totAuthVehicles;

    /**
     * Applicant wants to be authorised for this number of HGV vehicles for goods
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'tot_auth_hgv_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $totAuthHgvVehicles;

    /**
     * Applicant wants to be authorised for this number of LGV vehicles for goods
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'tot_auth_lgv_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $totAuthLgvVehicles;

    /**
     * Number of EU community licences required
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'tot_community_licences', nullable: true, options: ['unsigned' => true])]
    protected $totCommunityLicences;

    /**
     * User confirms they have read LGV undertakings and declarations and will comply
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'lgv_declaration_confirmation', nullable: false, options: ['default' => 0])]
    protected $lgvDeclarationConfirmation = 0;

    /**
     * Any person in application has ever been declared bankrupt
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'bankrupt', nullable: true)]
    protected $bankrupt;

    /**
     * Any person in application has ever been involved in a company that went into administration
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'administration', nullable: true)]
    protected $administration;

    /**
     * Any person in application has ever been disqualified as a director or manager of a company
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'disqualified', nullable: true)]
    protected $disqualified;

    /**
     * Operator has been liquidated
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'liquidation', nullable: true)]
    protected $liquidation;

    /**
     * Any person in application has ever been involved in a company that went into receivership
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'receivership', nullable: true)]
    protected $receivership;

    /**
     * User has confirmed that any futire insolvency will be communicated to the TC
     *
     * @var string
     */
    #[ORM\Column(type: 'yesno', name: 'insolvency_confirmation', nullable: false, options: ['default' => 0])]
    protected $insolvencyConfirmation = 0;

    /**
     * Details of previous bankrupcy, insolvency, administration, receivership of people linked to application
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'insolvency_details', length: 4000, nullable: true)]
    protected $insolvencyDetails;

    /**
     * Operator explanation of differences between people on the application and Companies House
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'people_companies_house_details', length: 4000, nullable: true)]
    protected $peopleCompaniesHouseDetails;

    /**
     * User confirms they have read safety information in application and will comply
     *
     * @var string
     */
    #[ORM\Column(type: 'yesno', name: 'safety_confirmation', nullable: false, options: ['default' => 0])]
    protected $safetyConfirmation = 0;

    /**
     * User confirms they have read undertakings and declarations and will comply
     *
     * @var string
     */
    #[ORM\Column(type: 'yesno', name: 'declaration_confirmation', nullable: false, options: ['default' => 0])]
    protected $declarationConfirmation = 0;

    /**
     * noTmConfirmation
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'no_tm_confirmation', nullable: true)]
    protected $noTmConfirmation;

    /**
     * User specifies whether they have uploaded financial evidence or will send by post
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'financial_evidence_uploaded', nullable: true)]
    protected $financialEvidenceUploaded;

    /**
     * Small vehicle evidence uploaded
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'small_vehicle_evidence_uploaded', nullable: true, options: ['unsigned' => true])]
    protected $smallVehicleEvidenceUploaded;

    /**
     * Occupation evidence uploaded
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'occupation_evidence_uploaded', nullable: true, options: ['unsigned' => true])]
    protected $occupationEvidenceUploaded;

    /**
     * Knowledge experience evidence uploaded
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'knowledge_experience_evidence_uploaded', nullable: true, options: ['unsigned' => true])]
    protected $knowledgeExperienceEvidenceUploaded;

    /**
     * knowledgeExperienceOlat
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'knowledge_experience_olat', nullable: true)]
    protected $knowledgeExperienceOlat;

    /**
     * Submitted date.  Was date_entered in OLBS
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'received_date', nullable: true)]
    protected $receivedDate;

    /**
     * SLA for application to be processed.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'target_completion_date', nullable: true)]
    protected $targetCompletionDate;

    /**
     * Date application granted.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'granted_date', nullable: true)]
    protected $grantedDate;

    /**
     * Date application refused.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'refused_date', nullable: true)]
    protected $refusedDate;

    /**
     * Date application withdrawn.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'withdrawn_date', nullable: true)]
    protected $withdrawnDate;

    /**
     * History section. Ay person linked to application currently holds a licence
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_has_licence', nullable: true)]
    protected $prevHasLicence;

    /**
     * History section. Any person linked to application has previously held a licence
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_had_licence', nullable: true)]
    protected $prevHadLicence;

    /**
     * History section. Any person linked to application has previously been refused a licence in the EU
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_been_refused', nullable: true)]
    protected $prevBeenRefused;

    /**
     * History section. Any person linked to application has previously been on a licence revoked in the EU
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_been_revoked', nullable: true)]
    protected $prevBeenRevoked;

    /**
     * History section. Any person linked to application has previously been to a public enquiry before a TC
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_been_at_pi', nullable: true)]
    protected $prevBeenAtPi;

    /**
     * History section. Any person linked to application has previously been disqualified by any TC
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_been_disqualified_tc', nullable: true)]
    protected $prevBeenDisqualifiedTc;

    /**
     * History section. In last 12 months any person or operator linked to the application has purchased a company or shares of  that has or had a licence
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_purchased_assets', nullable: true)]
    protected $prevPurchasedAssets;

    /**
     * Override out of objection date
     *
     * @var string
     */
    #[ORM\Column(type: 'yesno', name: 'override_ooo', nullable: false, options: ['default' => 0])]
    protected $overrideOoo = 0;

    /**
     * Anyone linked to app has been convicted or linked to a company that was convicted
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'prev_conviction', nullable: true)]
    protected $prevConviction;

    /**
     * User confirmation that any convictions that occur during application process will be communicated to TC.
     *
     * @var string
     */
    #[ORM\Column(type: 'yesno', name: 'convictions_confirmation', nullable: false, options: ['default' => 0])]
    protected $convictionsConfirmation = 0;

    /**
     * The psv operator intends to operate small vehicles English and Welsh operators only.Section 15B PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_operate_small_vhl', nullable: true)]
    protected $psvOperateSmallVhl;

    /**
     * Small vehicle notes. Section 15B PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'psv_small_vhl_notes', length: 4000, nullable: true)]
    protected $psvSmallVhlNotes;

    /**
     * User confirmation That if they operate small vehicles they agree to the conditions in the application ui form. Section 15D PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_small_vhl_confirmation', nullable: true)]
    protected $psvSmallVhlConfirmation;

    /**
     * Confirm vehicles with 8 passenger seats or less will not be operated on the licence. Section 15E PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_no_small_vhl_confirmation', nullable: true)]
    protected $psvNoSmallVhlConfirmation;

    /**
     * User confirms compliance for restricted psv medium vehicle legislation. Section 8 of PSV 421 form
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_medium_vhl_confirmation', nullable: true)]
    protected $psvMediumVhlConfirmation;

    /**
     * Notes by applicant on psv restriced medium vehicles.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'psv_medium_vhl_notes', length: 1000, nullable: true)]
    protected $psvMediumVhlNotes;

    /**
     * Are any vehicles on licence limos or novelty.Section 15F PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_limousines', nullable: true)]
    protected $psvLimousines;

    /**
     * If no limos on licence user confirms they will not put any on licence. Section 15F PSV421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_no_limousine_confirmation', nullable: true)]
    protected $psvNoLimousineConfirmation;

    /**
     * Licence is only for limos and no other vehicle types. Section 15G PSV 421
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_only_limousines_confirmation', nullable: true)]
    protected $psvOnlyLimousinesConfirmation;

    /**
     * psvIncomeRecordsConfirmation
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_income_records_confirmation', nullable: true, options: ['unsigned' => true])]
    protected $psvIncomeRecordsConfirmation;

    /**
     * psvOccupationRecordsConfirmation
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'psv_occupation_records_confirmation', nullable: true, options: ['unsigned' => true])]
    protected $psvOccupationRecordsConfirmation;

    /**
     * Psv total vehicle small
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'psv_total_vehicle_small', nullable: true, options: ['unsigned' => true])]
    protected $psvTotalVehicleSmall;

    /**
     * Psv total vehicle large
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'psv_total_vehicle_large', nullable: true, options: ['unsigned' => true])]
    protected $psvTotalVehicleLarge;

    /**
     * Date interim licence is to start.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'date', name: 'interim_start', nullable: true)]
    protected $interimStart;

    /**
     * Date interim licence is to end.
     *
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'date', name: 'interim_end', nullable: true)]
    protected $interimEnd;

    /**
     * Number of vehicles authorised on interim licence.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'interim_auth_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $interimAuthVehicles;

    /**
     * Number of HGV vehicles authorised on interim licence.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'interim_auth_hgv_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $interimAuthHgvVehicles;

    /**
     * Number of LGV vehicles authorised on interim licence.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'interim_auth_lgv_vehicles', nullable: true, options: ['unsigned' => true])]
    protected $interimAuthLgvVehicles;

    /**
     * Number of trailers authorised on interim licence.
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'interim_auth_trailers', nullable: true, options: ['unsigned' => true])]
    protected $interimAuthTrailers;

    /**
     * Reason an interim licence is required.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'interim_reason', length: 1000, nullable: true)]
    protected $interimReason;

    /**
     * User confirmation that maintenance agreements are suitable and guidence notes read.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'is_maintenance_suitable', nullable: true)]
    protected $isMaintenanceSuitable;

    /**
     * Auth signature
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'auth_signature', nullable: false, options: ['default' => 0])]
    protected $authSignature = 0;

    /**
     * Licence is to be for Northern Ireland
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'ni_flag', nullable: true)]
    protected $niFlag;

    /**
     * When application granted schedule an inspection email
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'request_inspection', nullable: true, options: ['unsigned' => true])]
    protected $requestInspection;

    /**
     * Comment to add to inspection email
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'request_inspection_comment', length: 300, nullable: true)]
    protected $requestInspectionComment;

    /**
     * Delay in months after app is granted before inspection request email sent
     *
     * @var int|null
     */
    #[ORM\Column(type: 'smallint', name: 'request_inspection_delay', nullable: true, options: ['unsigned' => true])]
    protected $requestInspectionDelay;

    /**
     * Version
     *
     * @var int
     */
    #[ORM\Column(type: 'smallint', name: 'version', nullable: false, options: ['default' => 1, 'unsigned' => true])]
    #[ORM\Version]
    protected $version = 1;

    /**
     * applicationReferredToPi
     *
     * @var string|null
     */
    #[ORM\Column(type: 'yesnonull', name: 'application_referred_to_pi', nullable: true)]
    protected $applicationReferredToPi;

    /**
     * Was auto granted
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'was_auto_granted', nullable: false, options: ['default' => 0])]
    protected $wasAutoGranted = 0;

    /**
     * ApplicationCompletion
     *
     * @var \Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion|null
     */
    #[ORM\OneToOne(targetEntity: \Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion::class, mappedBy: 'application', cascade: ['persist'])]
    protected $applicationCompletion;

    /**
     * OperatingCentres
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Application\ApplicationOperatingCentre>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Application\ApplicationOperatingCentre::class, mappedBy: 'application')]
    protected $operatingCentres;

    /**
     * ApplicationOrganisationPersons
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Application\ApplicationOrganisationPerson::class, mappedBy: 'application')]
    protected $applicationOrganisationPersons;

    /**
     * ReadAudits
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Application\ApplicationReadAudit>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Application\ApplicationReadAudit::class, mappedBy: 'application')]
    protected $readAudits;

    /**
     * ApplicationTracking
     *
     * @var \Dvsa\Olcs\Api\Entity\Application\ApplicationTracking|null
     */
    #[ORM\OneToOne(targetEntity: \Dvsa\Olcs\Api\Entity\Application\ApplicationTracking::class, mappedBy: 'application', cascade: ['persist'])]
    protected $applicationTracking;

    /**
     * Cases
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Cases\Cases>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Cases\Cases::class, mappedBy: 'application')]
    protected $cases;

    /**
     * ConditionUndertakings
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Cases\ConditionUndertaking>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Cases\ConditionUndertaking::class, mappedBy: 'application')]
    protected $conditionUndertakings;

    /**
     * Documents
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Doc\Document>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Doc\Document::class, mappedBy: 'application', fetch: 'EXTRA_LAZY')]
    protected $documents;

    /**
     * Fees
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Fee\Fee>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Fee\Fee::class, mappedBy: 'application')]
    protected $fees;

    /**
     * LicenceVehicles
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle::class, mappedBy: 'application')]
    protected $licenceVehicles;

    /**
     * InterimLicenceVehicles
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Licence\LicenceVehicle::class, mappedBy: 'interimApplication')]
    protected $interimLicenceVehicles;

    /**
     * OtherLicences
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\OtherLicence\OtherLicence>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\OtherLicence\OtherLicence::class, mappedBy: 'application')]
    protected $otherLicences;

    /**
     * PreviousConvictions
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Application\PreviousConviction>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Application\PreviousConviction::class, mappedBy: 'application')]
    protected $previousConvictions;

    /**
     * PublicationLinks
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Publication\PublicationLink>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Publication\PublicationLink::class, mappedBy: 'application')]
    protected $publicationLinks;

    /**
     * S4s
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Application\S4>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Application\S4::class, mappedBy: 'application')]
    protected $s4s;

    /**
     * Tasks
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Task\Task>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Task\Task::class, mappedBy: 'application')]
    protected $tasks;

    /**
     * TransportManagers
     *
     * @var \Doctrine\Common\Collections\Collection<int, \Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication>
     */
    #[ORM\OneToMany(targetEntity: \Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication::class, mappedBy: 'application', cascade: ['remove'])]
    protected $transportManagers;

    /**
     * Initialise the collections
     */
    public function __construct()
    {
        $this->initCollections();
    }

    /**
     * Initialise collections
     */
    public function initCollections(): void
    {
        $this->operatingCentres = new ArrayCollection();
        $this->applicationOrganisationPersons = new ArrayCollection();
        $this->readAudits = new ArrayCollection();
        $this->cases = new ArrayCollection();
        $this->conditionUndertakings = new ArrayCollection();
        $this->documents = new ArrayCollection();
        $this->fees = new ArrayCollection();
        $this->licenceVehicles = new ArrayCollection();
        $this->interimLicenceVehicles = new ArrayCollection();
        $this->otherLicences = new ArrayCollection();
        $this->previousConvictions = new ArrayCollection();
        $this->publicationLinks = new ArrayCollection();
        $this->s4s = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->transportManagers = new ArrayCollection();
    }


    /**
     * Set the id
     *
     * @param int $id new value being set
     *
     * @return static
     */
    public function setId($id)
    {
        $this->id = $id;

        return $this;
    }

    /**
     * Get the id
     *
     * @return int
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * Set the licence
     *
     * @param \Dvsa\Olcs\Api\Entity\Licence\Licence $licence new value being set
     *
     * @return static
     */
    public function setLicence($licence)
    {
        $this->licence = $licence;

        return $this;
    }

    /**
     * Get the licence
     *
     * @return \Dvsa\Olcs\Api\Entity\Licence\Licence
     */
    public function getLicence()
    {
        return $this->licence;
    }

    /**
     * Set the status
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $status new value being set
     *
     * @return static
     */
    public function setStatus($status)
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Get the status
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * Set the variation type
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $variationType new value being set
     *
     * @return static
     */
    public function setVariationType($variationType)
    {
        $this->variationType = $variationType;

        return $this;
    }

    /**
     * Get the variation type
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getVariationType()
    {
        return $this->variationType;
    }

    /**
     * Set the psv which vehicle sizes
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $psvWhichVehicleSizes new value being set
     *
     * @return static
     */
    public function setPsvWhichVehicleSizes($psvWhichVehicleSizes)
    {
        $this->psvWhichVehicleSizes = $psvWhichVehicleSizes;

        return $this;
    }

    /**
     * Get the psv which vehicle sizes
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getPsvWhichVehicleSizes()
    {
        return $this->psvWhichVehicleSizes;
    }

    /**
     * Set the licence type
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $licenceType new value being set
     *
     * @return static
     */
    public function setLicenceType($licenceType)
    {
        $this->licenceType = $licenceType;

        return $this;
    }

    /**
     * Get the licence type
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getLicenceType()
    {
        return $this->licenceType;
    }

    /**
     * Set the goods or psv
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $goodsOrPsv new value being set
     *
     * @return static
     */
    public function setGoodsOrPsv($goodsOrPsv)
    {
        $this->goodsOrPsv = $goodsOrPsv;

        return $this;
    }

    /**
     * Get the goods or psv
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getGoodsOrPsv()
    {
        return $this->goodsOrPsv;
    }

    /**
     * Set the vehicle type
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $vehicleType new value being set
     *
     * @return static
     */
    public function setVehicleType($vehicleType)
    {
        $this->vehicleType = $vehicleType;

        return $this;
    }

    /**
     * Get the vehicle type
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getVehicleType()
    {
        return $this->vehicleType;
    }

    /**
     * Set the grant authority
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $grantAuthority new value being set
     *
     * @return static
     */
    public function setGrantAuthority($grantAuthority)
    {
        $this->grantAuthority = $grantAuthority;

        return $this;
    }

    /**
     * Get the grant authority
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getGrantAuthority()
    {
        return $this->grantAuthority;
    }

    /**
     * Set the withdrawn reason
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $withdrawnReason new value being set
     *
     * @return static
     */
    public function setWithdrawnReason($withdrawnReason)
    {
        $this->withdrawnReason = $withdrawnReason;

        return $this;
    }

    /**
     * Get the withdrawn reason
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getWithdrawnReason()
    {
        return $this->withdrawnReason;
    }

    /**
     * Set the interim status
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $interimStatus new value being set
     *
     * @return static
     */
    public function setInterimStatus($interimStatus)
    {
        $this->interimStatus = $interimStatus;

        return $this;
    }

    /**
     * Get the interim status
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getInterimStatus()
    {
        return $this->interimStatus;
    }

    /**
     * Set the applied via
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $appliedVia new value being set
     *
     * @return static
     */
    public function setAppliedVia($appliedVia)
    {
        $this->appliedVia = $appliedVia;

        return $this;
    }

    /**
     * Get the applied via
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getAppliedVia()
    {
        return $this->appliedVia;
    }

    /**
     * Set the created by
     *
     * @param \Dvsa\Olcs\Api\Entity\User\User $createdBy new value being set
     *
     * @return static
     */
    public function setCreatedBy($createdBy)
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    /**
     * Get the created by
     *
     * @return \Dvsa\Olcs\Api\Entity\User\User
     */
    public function getCreatedBy()
    {
        return $this->createdBy;
    }

    /**
     * Set the last modified by
     *
     * @param \Dvsa\Olcs\Api\Entity\User\User $lastModifiedBy new value being set
     *
     * @return static
     */
    public function setLastModifiedBy($lastModifiedBy)
    {
        $this->lastModifiedBy = $lastModifiedBy;

        return $this;
    }

    /**
     * Get the last modified by
     *
     * @return \Dvsa\Olcs\Api\Entity\User\User
     */
    public function getLastModifiedBy()
    {
        return $this->lastModifiedBy;
    }

    /**
     * Set the signature type
     *
     * @param \Dvsa\Olcs\Api\Entity\System\RefData $signatureType new value being set
     *
     * @return static
     */
    public function setSignatureType($signatureType)
    {
        $this->signatureType = $signatureType;

        return $this;
    }

    /**
     * Get the signature type
     *
     * @return \Dvsa\Olcs\Api\Entity\System\RefData
     */
    public function getSignatureType()
    {
        return $this->signatureType;
    }

    /**
     * Set the digital signature
     *
     * @param \Dvsa\Olcs\Api\Entity\DigitalSignature $digitalSignature new value being set
     *
     * @return static
     */
    public function setDigitalSignature($digitalSignature)
    {
        $this->digitalSignature = $digitalSignature;

        return $this;
    }

    /**
     * Get the digital signature
     *
     * @return \Dvsa\Olcs\Api\Entity\DigitalSignature
     */
    public function getDigitalSignature()
    {
        return $this->digitalSignature;
    }

    /**
     * Set the is variation
     *
     * @param bool $isVariation new value being set
     *
     * @return static
     */
    public function setIsVariation($isVariation)
    {
        $this->isVariation = $isVariation;

        return $this;
    }

    /**
     * Get the is variation
     *
     * @return bool
     */
    public function getIsVariation()
    {
        return $this->isVariation;
    }

    /**
     * Set the has entered reg
     *
     * @param string $hasEnteredReg new value being set
     *
     * @return static
     */
    public function setHasEnteredReg($hasEnteredReg)
    {
        $this->hasEnteredReg = $hasEnteredReg;

        return $this;
    }

    /**
     * Get the has entered reg
     *
     * @return string
     */
    public function getHasEnteredReg()
    {
        return $this->hasEnteredReg;
    }

    /**
     * Set the tot auth trailers
     *
     * @param int $totAuthTrailers new value being set
     *
     * @return static
     */
    public function setTotAuthTrailers($totAuthTrailers)
    {
        $this->totAuthTrailers = $totAuthTrailers;

        return $this;
    }

    /**
     * Get the tot auth trailers
     *
     * @return int
     */
    public function getTotAuthTrailers()
    {
        return $this->totAuthTrailers;
    }

    /**
     * Set the tot auth vehicles
     *
     * @param int $totAuthVehicles new value being set
     *
     * @return static
     */
    public function setTotAuthVehicles($totAuthVehicles)
    {
        $this->totAuthVehicles = $totAuthVehicles;

        return $this;
    }

    /**
     * Get the tot auth vehicles
     *
     * @return int
     */
    public function getTotAuthVehicles()
    {
        return $this->totAuthVehicles;
    }

    /**
     * Set the tot auth hgv vehicles
     *
     * @param int $totAuthHgvVehicles new value being set
     *
     * @return static
     */
    public function setTotAuthHgvVehicles($totAuthHgvVehicles)
    {
        $this->totAuthHgvVehicles = $totAuthHgvVehicles;

        return $this;
    }

    /**
     * Get the tot auth hgv vehicles
     *
     * @return int
     */
    public function getTotAuthHgvVehicles()
    {
        return $this->totAuthHgvVehicles;
    }

    /**
     * Set the tot auth lgv vehicles
     *
     * @param int $totAuthLgvVehicles new value being set
     *
     * @return static
     */
    public function setTotAuthLgvVehicles($totAuthLgvVehicles)
    {
        $this->totAuthLgvVehicles = $totAuthLgvVehicles;

        return $this;
    }

    /**
     * Get the tot auth lgv vehicles
     *
     * @return int
     */
    public function getTotAuthLgvVehicles()
    {
        return $this->totAuthLgvVehicles;
    }

    /**
     * Set the tot community licences
     *
     * @param int $totCommunityLicences new value being set
     *
     * @return static
     */
    public function setTotCommunityLicences($totCommunityLicences)
    {
        $this->totCommunityLicences = $totCommunityLicences;

        return $this;
    }

    /**
     * Get the tot community licences
     *
     * @return int
     */
    public function getTotCommunityLicences()
    {
        return $this->totCommunityLicences;
    }

    /**
     * Set the lgv declaration confirmation
     *
     * @param bool $lgvDeclarationConfirmation new value being set
     *
     * @return static
     */
    public function setLgvDeclarationConfirmation($lgvDeclarationConfirmation)
    {
        $this->lgvDeclarationConfirmation = $lgvDeclarationConfirmation;

        return $this;
    }

    /**
     * Get the lgv declaration confirmation
     *
     * @return bool
     */
    public function getLgvDeclarationConfirmation()
    {
        return $this->lgvDeclarationConfirmation;
    }

    /**
     * Set the bankrupt
     *
     * @param string $bankrupt new value being set
     *
     * @return static
     */
    public function setBankrupt($bankrupt)
    {
        $this->bankrupt = $bankrupt;

        return $this;
    }

    /**
     * Get the bankrupt
     *
     * @return string
     */
    public function getBankrupt()
    {
        return $this->bankrupt;
    }

    /**
     * Set the administration
     *
     * @param string $administration new value being set
     *
     * @return static
     */
    public function setAdministration($administration)
    {
        $this->administration = $administration;

        return $this;
    }

    /**
     * Get the administration
     *
     * @return string
     */
    public function getAdministration()
    {
        return $this->administration;
    }

    /**
     * Set the disqualified
     *
     * @param string $disqualified new value being set
     *
     * @return static
     */
    public function setDisqualified($disqualified)
    {
        $this->disqualified = $disqualified;

        return $this;
    }

    /**
     * Get the disqualified
     *
     * @return string
     */
    public function getDisqualified()
    {
        return $this->disqualified;
    }

    /**
     * Set the liquidation
     *
     * @param string $liquidation new value being set
     *
     * @return static
     */
    public function setLiquidation($liquidation)
    {
        $this->liquidation = $liquidation;

        return $this;
    }

    /**
     * Get the liquidation
     *
     * @return string
     */
    public function getLiquidation()
    {
        return $this->liquidation;
    }

    /**
     * Set the receivership
     *
     * @param string $receivership new value being set
     *
     * @return static
     */
    public function setReceivership($receivership)
    {
        $this->receivership = $receivership;

        return $this;
    }

    /**
     * Get the receivership
     *
     * @return string
     */
    public function getReceivership()
    {
        return $this->receivership;
    }

    /**
     * Set the insolvency confirmation
     *
     * @param string $insolvencyConfirmation new value being set
     *
     * @return static
     */
    public function setInsolvencyConfirmation($insolvencyConfirmation)
    {
        $this->insolvencyConfirmation = $insolvencyConfirmation;

        return $this;
    }

    /**
     * Get the insolvency confirmation
     *
     * @return string
     */
    public function getInsolvencyConfirmation()
    {
        return $this->insolvencyConfirmation;
    }

    /**
     * Set the insolvency details
     *
     * @param string $insolvencyDetails new value being set
     *
     * @return static
     */
    public function setInsolvencyDetails($insolvencyDetails)
    {
        $this->insolvencyDetails = $insolvencyDetails;

        return $this;
    }

    /**
     * Get the insolvency details
     *
     * @return string
     */
    public function getInsolvencyDetails()
    {
        return $this->insolvencyDetails;
    }

    /**
     * Set the people companies house details
     *
     * @param string $peopleCompaniesHouseDetails new value being set
     *
     * @return static
     */
    public function setPeopleCompaniesHouseDetails($peopleCompaniesHouseDetails)
    {
        $this->peopleCompaniesHouseDetails = $peopleCompaniesHouseDetails;

        return $this;
    }

    /**
     * Get the people companies house details
     *
     * @return string
     */
    public function getPeopleCompaniesHouseDetails()
    {
        return $this->peopleCompaniesHouseDetails;
    }

    /**
     * Set the safety confirmation
     *
     * @param string $safetyConfirmation new value being set
     *
     * @return static
     */
    public function setSafetyConfirmation($safetyConfirmation)
    {
        $this->safetyConfirmation = $safetyConfirmation;

        return $this;
    }

    /**
     * Get the safety confirmation
     *
     * @return string
     */
    public function getSafetyConfirmation()
    {
        return $this->safetyConfirmation;
    }

    /**
     * Set the declaration confirmation
     *
     * @param string $declarationConfirmation new value being set
     *
     * @return static
     */
    public function setDeclarationConfirmation($declarationConfirmation)
    {
        $this->declarationConfirmation = $declarationConfirmation;

        return $this;
    }

    /**
     * Get the declaration confirmation
     *
     * @return string
     */
    public function getDeclarationConfirmation()
    {
        return $this->declarationConfirmation;
    }

    /**
     * Set the no tm confirmation
     *
     * @param string $noTmConfirmation new value being set
     *
     * @return static
     */
    public function setNoTmConfirmation($noTmConfirmation)
    {
        $this->noTmConfirmation = $noTmConfirmation;

        return $this;
    }

    /**
     * Get the no tm confirmation
     *
     * @return string
     */
    public function getNoTmConfirmation()
    {
        return $this->noTmConfirmation;
    }

    /**
     * Set the financial evidence uploaded
     *
     * @param int $financialEvidenceUploaded new value being set
     *
     * @return static
     */
    public function setFinancialEvidenceUploaded($financialEvidenceUploaded)
    {
        $this->financialEvidenceUploaded = $financialEvidenceUploaded;

        return $this;
    }

    /**
     * Get the financial evidence uploaded
     *
     * @return int
     */
    public function getFinancialEvidenceUploaded()
    {
        return $this->financialEvidenceUploaded;
    }

    /**
     * Set the small vehicle evidence uploaded
     *
     * @param int $smallVehicleEvidenceUploaded new value being set
     *
     * @return static
     */
    public function setSmallVehicleEvidenceUploaded($smallVehicleEvidenceUploaded)
    {
        $this->smallVehicleEvidenceUploaded = $smallVehicleEvidenceUploaded;

        return $this;
    }

    /**
     * Get the small vehicle evidence uploaded
     *
     * @return int
     */
    public function getSmallVehicleEvidenceUploaded()
    {
        return $this->smallVehicleEvidenceUploaded;
    }

    /**
     * Set the occupation evidence uploaded
     *
     * @param int $occupationEvidenceUploaded new value being set
     *
     * @return static
     */
    public function setOccupationEvidenceUploaded($occupationEvidenceUploaded)
    {
        $this->occupationEvidenceUploaded = $occupationEvidenceUploaded;

        return $this;
    }

    /**
     * Get the occupation evidence uploaded
     *
     * @return int
     */
    public function getOccupationEvidenceUploaded()
    {
        return $this->occupationEvidenceUploaded;
    }

    /**
     * Set the knowledge experience evidence uploaded
     *
     * @param int|null $knowledgeExperienceEvidenceUploaded new value being set
     *
     * @return static
     */
    public function setKnowledgeExperienceEvidenceUploaded($knowledgeExperienceEvidenceUploaded)
    {
        $this->knowledgeExperienceEvidenceUploaded = $knowledgeExperienceEvidenceUploaded;

        return $this;
    }

    /**
     * Get the knowledge experience evidence uploaded
     *
     * @return int|null
     */
    public function getKnowledgeExperienceEvidenceUploaded()
    {
        return $this->knowledgeExperienceEvidenceUploaded;
    }

    /**
     * Set the knowledge experience olat
     *
     * @param string|null $knowledgeExperienceOlat new value being set
     *
     * @return static
     */
    public function setKnowledgeExperienceOlat($knowledgeExperienceOlat)
    {
        $this->knowledgeExperienceOlat = $knowledgeExperienceOlat;

        return $this;
    }

    /**
     * Get the knowledge experience olat
     *
     * @return string|null
     */
    public function getKnowledgeExperienceOlat()
    {
        return $this->knowledgeExperienceOlat;
    }

    /**
     * Set the received date
     *
     * @param \DateTime $receivedDate new value being set
     *
     * @return static
     */
    public function setReceivedDate($receivedDate)
    {
        $this->receivedDate = $receivedDate;

        return $this;
    }

    /**
     * Get the received date
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getReceivedDate($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->receivedDate);
        }

        return $this->receivedDate;
    }

    /**
     * Set the target completion date
     *
     * @param \DateTime $targetCompletionDate new value being set
     *
     * @return static
     */
    public function setTargetCompletionDate($targetCompletionDate)
    {
        $this->targetCompletionDate = $targetCompletionDate;

        return $this;
    }

    /**
     * Get the target completion date
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getTargetCompletionDate($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->targetCompletionDate);
        }

        return $this->targetCompletionDate;
    }

    /**
     * Set the granted date
     *
     * @param \DateTime $grantedDate new value being set
     *
     * @return static
     */
    public function setGrantedDate($grantedDate)
    {
        $this->grantedDate = $grantedDate;

        return $this;
    }

    /**
     * Get the granted date
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getGrantedDate($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->grantedDate);
        }

        return $this->grantedDate;
    }

    /**
     * Set the refused date
     *
     * @param \DateTime $refusedDate new value being set
     *
     * @return static
     */
    public function setRefusedDate($refusedDate)
    {
        $this->refusedDate = $refusedDate;

        return $this;
    }

    /**
     * Get the refused date
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getRefusedDate($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->refusedDate);
        }

        return $this->refusedDate;
    }

    /**
     * Set the withdrawn date
     *
     * @param \DateTime $withdrawnDate new value being set
     *
     * @return static
     */
    public function setWithdrawnDate($withdrawnDate)
    {
        $this->withdrawnDate = $withdrawnDate;

        return $this;
    }

    /**
     * Get the withdrawn date
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getWithdrawnDate($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->withdrawnDate);
        }

        return $this->withdrawnDate;
    }

    /**
     * Set the prev has licence
     *
     * @param string $prevHasLicence new value being set
     *
     * @return static
     */
    public function setPrevHasLicence($prevHasLicence)
    {
        $this->prevHasLicence = $prevHasLicence;

        return $this;
    }

    /**
     * Get the prev has licence
     *
     * @return string
     */
    public function getPrevHasLicence()
    {
        return $this->prevHasLicence;
    }

    /**
     * Set the prev had licence
     *
     * @param string $prevHadLicence new value being set
     *
     * @return static
     */
    public function setPrevHadLicence($prevHadLicence)
    {
        $this->prevHadLicence = $prevHadLicence;

        return $this;
    }

    /**
     * Get the prev had licence
     *
     * @return string
     */
    public function getPrevHadLicence()
    {
        return $this->prevHadLicence;
    }

    /**
     * Set the prev been refused
     *
     * @param string $prevBeenRefused new value being set
     *
     * @return static
     */
    public function setPrevBeenRefused($prevBeenRefused)
    {
        $this->prevBeenRefused = $prevBeenRefused;

        return $this;
    }

    /**
     * Get the prev been refused
     *
     * @return string
     */
    public function getPrevBeenRefused()
    {
        return $this->prevBeenRefused;
    }

    /**
     * Set the prev been revoked
     *
     * @param string $prevBeenRevoked new value being set
     *
     * @return static
     */
    public function setPrevBeenRevoked($prevBeenRevoked)
    {
        $this->prevBeenRevoked = $prevBeenRevoked;

        return $this;
    }

    /**
     * Get the prev been revoked
     *
     * @return string
     */
    public function getPrevBeenRevoked()
    {
        return $this->prevBeenRevoked;
    }

    /**
     * Set the prev been at pi
     *
     * @param string $prevBeenAtPi new value being set
     *
     * @return static
     */
    public function setPrevBeenAtPi($prevBeenAtPi)
    {
        $this->prevBeenAtPi = $prevBeenAtPi;

        return $this;
    }

    /**
     * Get the prev been at pi
     *
     * @return string
     */
    public function getPrevBeenAtPi()
    {
        return $this->prevBeenAtPi;
    }

    /**
     * Set the prev been disqualified tc
     *
     * @param string $prevBeenDisqualifiedTc new value being set
     *
     * @return static
     */
    public function setPrevBeenDisqualifiedTc($prevBeenDisqualifiedTc)
    {
        $this->prevBeenDisqualifiedTc = $prevBeenDisqualifiedTc;

        return $this;
    }

    /**
     * Get the prev been disqualified tc
     *
     * @return string
     */
    public function getPrevBeenDisqualifiedTc()
    {
        return $this->prevBeenDisqualifiedTc;
    }

    /**
     * Set the prev purchased assets
     *
     * @param string $prevPurchasedAssets new value being set
     *
     * @return static
     */
    public function setPrevPurchasedAssets($prevPurchasedAssets)
    {
        $this->prevPurchasedAssets = $prevPurchasedAssets;

        return $this;
    }

    /**
     * Get the prev purchased assets
     *
     * @return string
     */
    public function getPrevPurchasedAssets()
    {
        return $this->prevPurchasedAssets;
    }

    /**
     * Set the override ooo
     *
     * @param string $overrideOoo new value being set
     *
     * @return static
     */
    public function setOverrideOoo($overrideOoo)
    {
        $this->overrideOoo = $overrideOoo;

        return $this;
    }

    /**
     * Get the override ooo
     *
     * @return string
     */
    public function getOverrideOoo()
    {
        return $this->overrideOoo;
    }

    /**
     * Set the prev conviction
     *
     * @param string $prevConviction new value being set
     *
     * @return static
     */
    public function setPrevConviction($prevConviction)
    {
        $this->prevConviction = $prevConviction;

        return $this;
    }

    /**
     * Get the prev conviction
     *
     * @return string
     */
    public function getPrevConviction()
    {
        return $this->prevConviction;
    }

    /**
     * Set the convictions confirmation
     *
     * @param string $convictionsConfirmation new value being set
     *
     * @return static
     */
    public function setConvictionsConfirmation($convictionsConfirmation)
    {
        $this->convictionsConfirmation = $convictionsConfirmation;

        return $this;
    }

    /**
     * Get the convictions confirmation
     *
     * @return string
     */
    public function getConvictionsConfirmation()
    {
        return $this->convictionsConfirmation;
    }

    /**
     * Set the psv operate small vhl
     *
     * @param string $psvOperateSmallVhl new value being set
     *
     * @return static
     */
    public function setPsvOperateSmallVhl($psvOperateSmallVhl)
    {
        $this->psvOperateSmallVhl = $psvOperateSmallVhl;

        return $this;
    }

    /**
     * Get the psv operate small vhl
     *
     * @return string
     */
    public function getPsvOperateSmallVhl()
    {
        return $this->psvOperateSmallVhl;
    }

    /**
     * Set the psv small vhl notes
     *
     * @param string $psvSmallVhlNotes new value being set
     *
     * @return static
     */
    public function setPsvSmallVhlNotes($psvSmallVhlNotes)
    {
        $this->psvSmallVhlNotes = $psvSmallVhlNotes;

        return $this;
    }

    /**
     * Get the psv small vhl notes
     *
     * @return string
     */
    public function getPsvSmallVhlNotes()
    {
        return $this->psvSmallVhlNotes;
    }

    /**
     * Set the psv small vhl confirmation
     *
     * @param string $psvSmallVhlConfirmation new value being set
     *
     * @return static
     */
    public function setPsvSmallVhlConfirmation($psvSmallVhlConfirmation)
    {
        $this->psvSmallVhlConfirmation = $psvSmallVhlConfirmation;

        return $this;
    }

    /**
     * Get the psv small vhl confirmation
     *
     * @return string
     */
    public function getPsvSmallVhlConfirmation()
    {
        return $this->psvSmallVhlConfirmation;
    }

    /**
     * Set the psv no small vhl confirmation
     *
     * @param string $psvNoSmallVhlConfirmation new value being set
     *
     * @return static
     */
    public function setPsvNoSmallVhlConfirmation($psvNoSmallVhlConfirmation)
    {
        $this->psvNoSmallVhlConfirmation = $psvNoSmallVhlConfirmation;

        return $this;
    }

    /**
     * Get the psv no small vhl confirmation
     *
     * @return string
     */
    public function getPsvNoSmallVhlConfirmation()
    {
        return $this->psvNoSmallVhlConfirmation;
    }

    /**
     * Set the psv medium vhl confirmation
     *
     * @param string $psvMediumVhlConfirmation new value being set
     *
     * @return static
     */
    public function setPsvMediumVhlConfirmation($psvMediumVhlConfirmation)
    {
        $this->psvMediumVhlConfirmation = $psvMediumVhlConfirmation;

        return $this;
    }

    /**
     * Get the psv medium vhl confirmation
     *
     * @return string
     */
    public function getPsvMediumVhlConfirmation()
    {
        return $this->psvMediumVhlConfirmation;
    }

    /**
     * Set the psv medium vhl notes
     *
     * @param string $psvMediumVhlNotes new value being set
     *
     * @return static
     */
    public function setPsvMediumVhlNotes($psvMediumVhlNotes)
    {
        $this->psvMediumVhlNotes = $psvMediumVhlNotes;

        return $this;
    }

    /**
     * Get the psv medium vhl notes
     *
     * @return string
     */
    public function getPsvMediumVhlNotes()
    {
        return $this->psvMediumVhlNotes;
    }

    /**
     * Set the psv limousines
     *
     * @param string $psvLimousines new value being set
     *
     * @return static
     */
    public function setPsvLimousines($psvLimousines)
    {
        $this->psvLimousines = $psvLimousines;

        return $this;
    }

    /**
     * Get the psv limousines
     *
     * @return string
     */
    public function getPsvLimousines()
    {
        return $this->psvLimousines;
    }

    /**
     * Set the psv no limousine confirmation
     *
     * @param string $psvNoLimousineConfirmation new value being set
     *
     * @return static
     */
    public function setPsvNoLimousineConfirmation($psvNoLimousineConfirmation)
    {
        $this->psvNoLimousineConfirmation = $psvNoLimousineConfirmation;

        return $this;
    }

    /**
     * Get the psv no limousine confirmation
     *
     * @return string
     */
    public function getPsvNoLimousineConfirmation()
    {
        return $this->psvNoLimousineConfirmation;
    }

    /**
     * Set the psv only limousines confirmation
     *
     * @param string $psvOnlyLimousinesConfirmation new value being set
     *
     * @return static
     */
    public function setPsvOnlyLimousinesConfirmation($psvOnlyLimousinesConfirmation)
    {
        $this->psvOnlyLimousinesConfirmation = $psvOnlyLimousinesConfirmation;

        return $this;
    }

    /**
     * Get the psv only limousines confirmation
     *
     * @return string
     */
    public function getPsvOnlyLimousinesConfirmation()
    {
        return $this->psvOnlyLimousinesConfirmation;
    }

    /**
     * Set the psv income records confirmation
     *
     * @param string $psvIncomeRecordsConfirmation new value being set
     *
     * @return static
     */
    public function setPsvIncomeRecordsConfirmation($psvIncomeRecordsConfirmation)
    {
        $this->psvIncomeRecordsConfirmation = $psvIncomeRecordsConfirmation;

        return $this;
    }

    /**
     * Get the psv income records confirmation
     *
     * @return string
     */
    public function getPsvIncomeRecordsConfirmation()
    {
        return $this->psvIncomeRecordsConfirmation;
    }

    /**
     * Set the psv occupation records confirmation
     *
     * @param string $psvOccupationRecordsConfirmation new value being set
     *
     * @return static
     */
    public function setPsvOccupationRecordsConfirmation($psvOccupationRecordsConfirmation)
    {
        $this->psvOccupationRecordsConfirmation = $psvOccupationRecordsConfirmation;

        return $this;
    }

    /**
     * Get the psv occupation records confirmation
     *
     * @return string
     */
    public function getPsvOccupationRecordsConfirmation()
    {
        return $this->psvOccupationRecordsConfirmation;
    }

    /**
     * Set the psv total vehicle small
     *
     * @param int $psvTotalVehicleSmall new value being set
     *
     * @return static
     */
    public function setPsvTotalVehicleSmall($psvTotalVehicleSmall)
    {
        $this->psvTotalVehicleSmall = $psvTotalVehicleSmall;

        return $this;
    }

    /**
     * Get the psv total vehicle small
     *
     * @return int
     */
    public function getPsvTotalVehicleSmall()
    {
        return $this->psvTotalVehicleSmall;
    }

    /**
     * Set the psv total vehicle large
     *
     * @param int $psvTotalVehicleLarge new value being set
     *
     * @return static
     */
    public function setPsvTotalVehicleLarge($psvTotalVehicleLarge)
    {
        $this->psvTotalVehicleLarge = $psvTotalVehicleLarge;

        return $this;
    }

    /**
     * Get the psv total vehicle large
     *
     * @return int
     */
    public function getPsvTotalVehicleLarge()
    {
        return $this->psvTotalVehicleLarge;
    }

    /**
     * Set the interim start
     *
     * @param \DateTime $interimStart new value being set
     *
     * @return static
     */
    public function setInterimStart($interimStart)
    {
        $this->interimStart = $interimStart;

        return $this;
    }

    /**
     * Get the interim start
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getInterimStart($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->interimStart);
        }

        return $this->interimStart;
    }

    /**
     * Set the interim end
     *
     * @param \DateTime $interimEnd new value being set
     *
     * @return static
     */
    public function setInterimEnd($interimEnd)
    {
        $this->interimEnd = $interimEnd;

        return $this;
    }

    /**
     * Get the interim end
     *
     * @param bool $asDateTime If true will always return a \DateTime (or null) never a string datetime
     *
     * @return \DateTime
     */
    public function getInterimEnd($asDateTime = false)
    {
        if ($asDateTime === true) {
            return $this->asDateTime($this->interimEnd);
        }

        return $this->interimEnd;
    }

    /**
     * Set the interim auth vehicles
     *
     * @param int $interimAuthVehicles new value being set
     *
     * @return static
     */
    public function setInterimAuthVehicles($interimAuthVehicles)
    {
        $this->interimAuthVehicles = $interimAuthVehicles;

        return $this;
    }

    /**
     * Get the interim auth vehicles
     *
     * @return int
     */
    public function getInterimAuthVehicles()
    {
        return $this->interimAuthVehicles;
    }

    /**
     * Set the interim auth hgv vehicles
     *
     * @param int $interimAuthHgvVehicles new value being set
     *
     * @return static
     */
    public function setInterimAuthHgvVehicles($interimAuthHgvVehicles)
    {
        $this->interimAuthHgvVehicles = $interimAuthHgvVehicles;

        return $this;
    }

    /**
     * Get the interim auth hgv vehicles
     *
     * @return int
     */
    public function getInterimAuthHgvVehicles()
    {
        return $this->interimAuthHgvVehicles;
    }

    /**
     * Set the interim auth lgv vehicles
     *
     * @param int $interimAuthLgvVehicles new value being set
     *
     * @return static
     */
    public function setInterimAuthLgvVehicles($interimAuthLgvVehicles)
    {
        $this->interimAuthLgvVehicles = $interimAuthLgvVehicles;

        return $this;
    }

    /**
     * Get the interim auth lgv vehicles
     *
     * @return int
     */
    public function getInterimAuthLgvVehicles()
    {
        return $this->interimAuthLgvVehicles;
    }

    /**
     * Set the interim auth trailers
     *
     * @param int $interimAuthTrailers new value being set
     *
     * @return static
     */
    public function setInterimAuthTrailers($interimAuthTrailers)
    {
        $this->interimAuthTrailers = $interimAuthTrailers;

        return $this;
    }

    /**
     * Get the interim auth trailers
     *
     * @return int
     */
    public function getInterimAuthTrailers()
    {
        return $this->interimAuthTrailers;
    }

    /**
     * Set the interim reason
     *
     * @param string $interimReason new value being set
     *
     * @return static
     */
    public function setInterimReason($interimReason)
    {
        $this->interimReason = $interimReason;

        return $this;
    }

    /**
     * Get the interim reason
     *
     * @return string
     */
    public function getInterimReason()
    {
        return $this->interimReason;
    }

    /**
     * Set the is maintenance suitable
     *
     * @param string $isMaintenanceSuitable new value being set
     *
     * @return static
     */
    public function setIsMaintenanceSuitable($isMaintenanceSuitable)
    {
        $this->isMaintenanceSuitable = $isMaintenanceSuitable;

        return $this;
    }

    /**
     * Get the is maintenance suitable
     *
     * @return string
     */
    public function getIsMaintenanceSuitable()
    {
        return $this->isMaintenanceSuitable;
    }

    /**
     * Set the auth signature
     *
     * @param bool $authSignature new value being set
     *
     * @return static
     */
    public function setAuthSignature($authSignature)
    {
        $this->authSignature = $authSignature;

        return $this;
    }

    /**
     * Get the auth signature
     *
     * @return bool
     */
    public function getAuthSignature()
    {
        return $this->authSignature;
    }

    /**
     * Set the ni flag
     *
     * @param string $niFlag new value being set
     *
     * @return static
     */
    public function setNiFlag($niFlag)
    {
        $this->niFlag = $niFlag;

        return $this;
    }

    /**
     * Get the ni flag
     *
     * @return string
     */
    public function getNiFlag()
    {
        return $this->niFlag;
    }

    /**
     * Set the request inspection
     *
     * @param int $requestInspection new value being set
     *
     * @return static
     */
    public function setRequestInspection($requestInspection)
    {
        $this->requestInspection = $requestInspection;

        return $this;
    }

    /**
     * Get the request inspection
     *
     * @return int
     */
    public function getRequestInspection()
    {
        return $this->requestInspection;
    }

    /**
     * Set the request inspection comment
     *
     * @param string $requestInspectionComment new value being set
     *
     * @return static
     */
    public function setRequestInspectionComment($requestInspectionComment)
    {
        $this->requestInspectionComment = $requestInspectionComment;

        return $this;
    }

    /**
     * Get the request inspection comment
     *
     * @return string
     */
    public function getRequestInspectionComment()
    {
        return $this->requestInspectionComment;
    }

    /**
     * Set the request inspection delay
     *
     * @param int $requestInspectionDelay new value being set
     *
     * @return static
     */
    public function setRequestInspectionDelay($requestInspectionDelay)
    {
        $this->requestInspectionDelay = $requestInspectionDelay;

        return $this;
    }

    /**
     * Get the request inspection delay
     *
     * @return int
     */
    public function getRequestInspectionDelay()
    {
        return $this->requestInspectionDelay;
    }

    /**
     * Set the version
     *
     * @param int $version new value being set
     *
     * @return static
     */
    public function setVersion($version)
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Get the version
     *
     * @return int
     */
    public function getVersion()
    {
        return $this->version;
    }

    /**
     * Set the application referred to pi
     *
     * @param string $applicationReferredToPi new value being set
     *
     * @return static
     */
    public function setApplicationReferredToPi($applicationReferredToPi)
    {
        $this->applicationReferredToPi = $applicationReferredToPi;

        return $this;
    }

    /**
     * Get the application referred to pi
     *
     * @return string
     */
    public function getApplicationReferredToPi()
    {
        return $this->applicationReferredToPi;
    }

    /**
     * Set the was auto granted
     *
     * @param bool $wasAutoGranted new value being set
     *
     * @return static
     */
    public function setWasAutoGranted($wasAutoGranted)
    {
        $this->wasAutoGranted = $wasAutoGranted;

        return $this;
    }

    /**
     * Get the was auto granted
     *
     * @return bool
     */
    public function getWasAutoGranted()
    {
        return $this->wasAutoGranted;
    }

    /**
     * Set the application completion
     *
     * @param \Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion $applicationCompletion entity being set as the value
     *
     * @return static
     */
    public function setApplicationCompletion($applicationCompletion)
    {
        $this->applicationCompletion = $applicationCompletion;

        return $this;
    }

    /**
     * Get the application completion
     *
     * @return \Dvsa\Olcs\Api\Entity\Application\ApplicationCompletion
     */
    public function getApplicationCompletion()
    {
        return $this->applicationCompletion;
    }

    /**
     * Set the operating centres
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $operatingCentres collection being set as the value
     *
     * @return static
     */
    public function setOperatingCentres($operatingCentres)
    {
        $this->operatingCentres = $operatingCentres;

        return $this;
    }

    /**
     * Get the operating centres
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getOperatingCentres()
    {
        return $this->operatingCentres;
    }

    /**
     * Add a operating centres
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $operatingCentres collection being added
     *
     * @return static
     */
    public function addOperatingCentres($operatingCentres)
    {
        if ($operatingCentres instanceof ArrayCollection) {
            $this->operatingCentres = new ArrayCollection(
                array_merge(
                    $this->operatingCentres->toArray(),
                    $operatingCentres->toArray()
                )
            );
        } elseif (!$this->operatingCentres->contains($operatingCentres)) {
            $this->operatingCentres->add($operatingCentres);
        }

        return $this;
    }

    /**
     * Remove a operating centres
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $operatingCentres collection being removed
     *
     * @return static
     */
    public function removeOperatingCentres($operatingCentres)
    {
        if ($this->operatingCentres->contains($operatingCentres)) {
            $this->operatingCentres->removeElement($operatingCentres);
        }

        return $this;
    }

    /**
     * Set the application organisation persons
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $applicationOrganisationPersons collection being set as the value
     *
     * @return static
     */
    public function setApplicationOrganisationPersons($applicationOrganisationPersons)
    {
        $this->applicationOrganisationPersons = $applicationOrganisationPersons;

        return $this;
    }

    /**
     * Get the application organisation persons
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getApplicationOrganisationPersons()
    {
        return $this->applicationOrganisationPersons;
    }

    /**
     * Add a application organisation persons
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $applicationOrganisationPersons collection being added
     *
     * @return static
     */
    public function addApplicationOrganisationPersons($applicationOrganisationPersons)
    {
        if ($applicationOrganisationPersons instanceof ArrayCollection) {
            $this->applicationOrganisationPersons = new ArrayCollection(
                array_merge(
                    $this->applicationOrganisationPersons->toArray(),
                    $applicationOrganisationPersons->toArray()
                )
            );
        } elseif (!$this->applicationOrganisationPersons->contains($applicationOrganisationPersons)) {
            $this->applicationOrganisationPersons->add($applicationOrganisationPersons);
        }

        return $this;
    }

    /**
     * Remove a application organisation persons
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $applicationOrganisationPersons collection being removed
     *
     * @return static
     */
    public function removeApplicationOrganisationPersons($applicationOrganisationPersons)
    {
        if ($this->applicationOrganisationPersons->contains($applicationOrganisationPersons)) {
            $this->applicationOrganisationPersons->removeElement($applicationOrganisationPersons);
        }

        return $this;
    }

    /**
     * Set the read audits
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $readAudits collection being set as the value
     *
     * @return static
     */
    public function setReadAudits($readAudits)
    {
        $this->readAudits = $readAudits;

        return $this;
    }

    /**
     * Get the read audits
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getReadAudits()
    {
        return $this->readAudits;
    }

    /**
     * Add a read audits
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $readAudits collection being added
     *
     * @return static
     */
    public function addReadAudits($readAudits)
    {
        if ($readAudits instanceof ArrayCollection) {
            $this->readAudits = new ArrayCollection(
                array_merge(
                    $this->readAudits->toArray(),
                    $readAudits->toArray()
                )
            );
        } elseif (!$this->readAudits->contains($readAudits)) {
            $this->readAudits->add($readAudits);
        }

        return $this;
    }

    /**
     * Remove a read audits
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $readAudits collection being removed
     *
     * @return static
     */
    public function removeReadAudits($readAudits)
    {
        if ($this->readAudits->contains($readAudits)) {
            $this->readAudits->removeElement($readAudits);
        }

        return $this;
    }

    /**
     * Set the application tracking
     *
     * @param \Dvsa\Olcs\Api\Entity\Application\ApplicationTracking $applicationTracking entity being set as the value
     *
     * @return static
     */
    public function setApplicationTracking($applicationTracking)
    {
        $this->applicationTracking = $applicationTracking;

        return $this;
    }

    /**
     * Get the application tracking
     *
     * @return \Dvsa\Olcs\Api\Entity\Application\ApplicationTracking
     */
    public function getApplicationTracking()
    {
        return $this->applicationTracking;
    }

    /**
     * Set the cases
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $cases collection being set as the value
     *
     * @return static
     */
    public function setCases($cases)
    {
        $this->cases = $cases;

        return $this;
    }

    /**
     * Get the cases
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getCases()
    {
        return $this->cases;
    }

    /**
     * Add a cases
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $cases collection being added
     *
     * @return static
     */
    public function addCases($cases)
    {
        if ($cases instanceof ArrayCollection) {
            $this->cases = new ArrayCollection(
                array_merge(
                    $this->cases->toArray(),
                    $cases->toArray()
                )
            );
        } elseif (!$this->cases->contains($cases)) {
            $this->cases->add($cases);
        }

        return $this;
    }

    /**
     * Remove a cases
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $cases collection being removed
     *
     * @return static
     */
    public function removeCases($cases)
    {
        if ($this->cases->contains($cases)) {
            $this->cases->removeElement($cases);
        }

        return $this;
    }

    /**
     * Set the condition undertakings
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $conditionUndertakings collection being set as the value
     *
     * @return static
     */
    public function setConditionUndertakings($conditionUndertakings)
    {
        $this->conditionUndertakings = $conditionUndertakings;

        return $this;
    }

    /**
     * Get the condition undertakings
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getConditionUndertakings()
    {
        return $this->conditionUndertakings;
    }

    /**
     * Add a condition undertakings
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $conditionUndertakings collection being added
     *
     * @return static
     */
    public function addConditionUndertakings($conditionUndertakings)
    {
        if ($conditionUndertakings instanceof ArrayCollection) {
            $this->conditionUndertakings = new ArrayCollection(
                array_merge(
                    $this->conditionUndertakings->toArray(),
                    $conditionUndertakings->toArray()
                )
            );
        } elseif (!$this->conditionUndertakings->contains($conditionUndertakings)) {
            $this->conditionUndertakings->add($conditionUndertakings);
        }

        return $this;
    }

    /**
     * Remove a condition undertakings
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $conditionUndertakings collection being removed
     *
     * @return static
     */
    public function removeConditionUndertakings($conditionUndertakings)
    {
        if ($this->conditionUndertakings->contains($conditionUndertakings)) {
            $this->conditionUndertakings->removeElement($conditionUndertakings);
        }

        return $this;
    }

    /**
     * Set the documents
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $documents collection being set as the value
     *
     * @return static
     */
    public function setDocuments($documents)
    {
        $this->documents = $documents;

        return $this;
    }

    /**
     * Get the documents
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getDocuments()
    {
        return $this->documents;
    }

    /**
     * Add a documents
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $documents collection being added
     *
     * @return static
     */
    public function addDocuments($documents)
    {
        if ($documents instanceof ArrayCollection) {
            $this->documents = new ArrayCollection(
                array_merge(
                    $this->documents->toArray(),
                    $documents->toArray()
                )
            );
        } elseif (!$this->documents->contains($documents)) {
            $this->documents->add($documents);
        }

        return $this;
    }

    /**
     * Remove a documents
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $documents collection being removed
     *
     * @return static
     */
    public function removeDocuments($documents)
    {
        if ($this->documents->contains($documents)) {
            $this->documents->removeElement($documents);
        }

        return $this;
    }

    /**
     * Set the fees
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $fees collection being set as the value
     *
     * @return static
     */
    public function setFees($fees)
    {
        $this->fees = $fees;

        return $this;
    }

    /**
     * Get the fees
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getFees()
    {
        return $this->fees;
    }

    /**
     * Add a fees
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $fees collection being added
     *
     * @return static
     */
    public function addFees($fees)
    {
        if ($fees instanceof ArrayCollection) {
            $this->fees = new ArrayCollection(
                array_merge(
                    $this->fees->toArray(),
                    $fees->toArray()
                )
            );
        } elseif (!$this->fees->contains($fees)) {
            $this->fees->add($fees);
        }

        return $this;
    }

    /**
     * Remove a fees
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $fees collection being removed
     *
     * @return static
     */
    public function removeFees($fees)
    {
        if ($this->fees->contains($fees)) {
            $this->fees->removeElement($fees);
        }

        return $this;
    }

    /**
     * Set the licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $licenceVehicles collection being set as the value
     *
     * @return static
     */
    public function setLicenceVehicles($licenceVehicles)
    {
        $this->licenceVehicles = $licenceVehicles;

        return $this;
    }

    /**
     * Get the licence vehicles
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getLicenceVehicles()
    {
        return $this->licenceVehicles;
    }

    /**
     * Add a licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $licenceVehicles collection being added
     *
     * @return static
     */
    public function addLicenceVehicles($licenceVehicles)
    {
        if ($licenceVehicles instanceof ArrayCollection) {
            $this->licenceVehicles = new ArrayCollection(
                array_merge(
                    $this->licenceVehicles->toArray(),
                    $licenceVehicles->toArray()
                )
            );
        } elseif (!$this->licenceVehicles->contains($licenceVehicles)) {
            $this->licenceVehicles->add($licenceVehicles);
        }

        return $this;
    }

    /**
     * Remove a licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $licenceVehicles collection being removed
     *
     * @return static
     */
    public function removeLicenceVehicles($licenceVehicles)
    {
        if ($this->licenceVehicles->contains($licenceVehicles)) {
            $this->licenceVehicles->removeElement($licenceVehicles);
        }

        return $this;
    }

    /**
     * Set the interim licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $interimLicenceVehicles collection being set as the value
     *
     * @return static
     */
    public function setInterimLicenceVehicles($interimLicenceVehicles)
    {
        $this->interimLicenceVehicles = $interimLicenceVehicles;

        return $this;
    }

    /**
     * Get the interim licence vehicles
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getInterimLicenceVehicles()
    {
        return $this->interimLicenceVehicles;
    }

    /**
     * Add a interim licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $interimLicenceVehicles collection being added
     *
     * @return static
     */
    public function addInterimLicenceVehicles($interimLicenceVehicles)
    {
        if ($interimLicenceVehicles instanceof ArrayCollection) {
            $this->interimLicenceVehicles = new ArrayCollection(
                array_merge(
                    $this->interimLicenceVehicles->toArray(),
                    $interimLicenceVehicles->toArray()
                )
            );
        } elseif (!$this->interimLicenceVehicles->contains($interimLicenceVehicles)) {
            $this->interimLicenceVehicles->add($interimLicenceVehicles);
        }

        return $this;
    }

    /**
     * Remove a interim licence vehicles
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $interimLicenceVehicles collection being removed
     *
     * @return static
     */
    public function removeInterimLicenceVehicles($interimLicenceVehicles)
    {
        if ($this->interimLicenceVehicles->contains($interimLicenceVehicles)) {
            $this->interimLicenceVehicles->removeElement($interimLicenceVehicles);
        }

        return $this;
    }

    /**
     * Set the other licences
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $otherLicences collection being set as the value
     *
     * @return static
     */
    public function setOtherLicences($otherLicences)
    {
        $this->otherLicences = $otherLicences;

        return $this;
    }

    /**
     * Get the other licences
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getOtherLicences()
    {
        return $this->otherLicences;
    }

    /**
     * Add a other licences
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $otherLicences collection being added
     *
     * @return static
     */
    public function addOtherLicences($otherLicences)
    {
        if ($otherLicences instanceof ArrayCollection) {
            $this->otherLicences = new ArrayCollection(
                array_merge(
                    $this->otherLicences->toArray(),
                    $otherLicences->toArray()
                )
            );
        } elseif (!$this->otherLicences->contains($otherLicences)) {
            $this->otherLicences->add($otherLicences);
        }

        return $this;
    }

    /**
     * Remove a other licences
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $otherLicences collection being removed
     *
     * @return static
     */
    public function removeOtherLicences($otherLicences)
    {
        if ($this->otherLicences->contains($otherLicences)) {
            $this->otherLicences->removeElement($otherLicences);
        }

        return $this;
    }

    /**
     * Set the previous convictions
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $previousConvictions collection being set as the value
     *
     * @return static
     */
    public function setPreviousConvictions($previousConvictions)
    {
        $this->previousConvictions = $previousConvictions;

        return $this;
    }

    /**
     * Get the previous convictions
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getPreviousConvictions()
    {
        return $this->previousConvictions;
    }

    /**
     * Add a previous convictions
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $previousConvictions collection being added
     *
     * @return static
     */
    public function addPreviousConvictions($previousConvictions)
    {
        if ($previousConvictions instanceof ArrayCollection) {
            $this->previousConvictions = new ArrayCollection(
                array_merge(
                    $this->previousConvictions->toArray(),
                    $previousConvictions->toArray()
                )
            );
        } elseif (!$this->previousConvictions->contains($previousConvictions)) {
            $this->previousConvictions->add($previousConvictions);
        }

        return $this;
    }

    /**
     * Remove a previous convictions
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $previousConvictions collection being removed
     *
     * @return static
     */
    public function removePreviousConvictions($previousConvictions)
    {
        if ($this->previousConvictions->contains($previousConvictions)) {
            $this->previousConvictions->removeElement($previousConvictions);
        }

        return $this;
    }

    /**
     * Set the publication links
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $publicationLinks collection being set as the value
     *
     * @return static
     */
    public function setPublicationLinks($publicationLinks)
    {
        $this->publicationLinks = $publicationLinks;

        return $this;
    }

    /**
     * Get the publication links
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getPublicationLinks()
    {
        return $this->publicationLinks;
    }

    /**
     * Add a publication links
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $publicationLinks collection being added
     *
     * @return static
     */
    public function addPublicationLinks($publicationLinks)
    {
        if ($publicationLinks instanceof ArrayCollection) {
            $this->publicationLinks = new ArrayCollection(
                array_merge(
                    $this->publicationLinks->toArray(),
                    $publicationLinks->toArray()
                )
            );
        } elseif (!$this->publicationLinks->contains($publicationLinks)) {
            $this->publicationLinks->add($publicationLinks);
        }

        return $this;
    }

    /**
     * Remove a publication links
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $publicationLinks collection being removed
     *
     * @return static
     */
    public function removePublicationLinks($publicationLinks)
    {
        if ($this->publicationLinks->contains($publicationLinks)) {
            $this->publicationLinks->removeElement($publicationLinks);
        }

        return $this;
    }

    /**
     * Set the s4s
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $s4s collection being set as the value
     *
     * @return static
     */
    public function setS4s($s4s)
    {
        $this->s4s = $s4s;

        return $this;
    }

    /**
     * Get the s4s
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getS4s()
    {
        return $this->s4s;
    }

    /**
     * Add a s4s
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $s4s collection being added
     *
     * @return static
     */
    public function addS4s($s4s)
    {
        if ($s4s instanceof ArrayCollection) {
            $this->s4s = new ArrayCollection(
                array_merge(
                    $this->s4s->toArray(),
                    $s4s->toArray()
                )
            );
        } elseif (!$this->s4s->contains($s4s)) {
            $this->s4s->add($s4s);
        }

        return $this;
    }

    /**
     * Remove a s4s
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $s4s collection being removed
     *
     * @return static
     */
    public function removeS4s($s4s)
    {
        if ($this->s4s->contains($s4s)) {
            $this->s4s->removeElement($s4s);
        }

        return $this;
    }

    /**
     * Set the tasks
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $tasks collection being set as the value
     *
     * @return static
     */
    public function setTasks($tasks)
    {
        $this->tasks = $tasks;

        return $this;
    }

    /**
     * Get the tasks
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getTasks()
    {
        return $this->tasks;
    }

    /**
     * Add a tasks
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $tasks collection being added
     *
     * @return static
     */
    public function addTasks($tasks)
    {
        if ($tasks instanceof ArrayCollection) {
            $this->tasks = new ArrayCollection(
                array_merge(
                    $this->tasks->toArray(),
                    $tasks->toArray()
                )
            );
        } elseif (!$this->tasks->contains($tasks)) {
            $this->tasks->add($tasks);
        }

        return $this;
    }

    /**
     * Remove a tasks
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $tasks collection being removed
     *
     * @return static
     */
    public function removeTasks($tasks)
    {
        if ($this->tasks->contains($tasks)) {
            $this->tasks->removeElement($tasks);
        }

        return $this;
    }

    /**
     * Set the transport managers
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $transportManagers collection being set as the value
     *
     * @return static
     */
    public function setTransportManagers($transportManagers)
    {
        $this->transportManagers = $transportManagers;

        return $this;
    }

    /**
     * Get the transport managers
     *
     * @return \Doctrine\Common\Collections\ArrayCollection
     */
    public function getTransportManagers()
    {
        return $this->transportManagers;
    }

    /**
     * Add a transport managers
     *
     * @param \Doctrine\Common\Collections\ArrayCollection|mixed $transportManagers collection being added
     *
     * @return static
     */
    public function addTransportManagers($transportManagers)
    {
        if ($transportManagers instanceof ArrayCollection) {
            $this->transportManagers = new ArrayCollection(
                array_merge(
                    $this->transportManagers->toArray(),
                    $transportManagers->toArray()
                )
            );
        } elseif (!$this->transportManagers->contains($transportManagers)) {
            $this->transportManagers->add($transportManagers);
        }

        return $this;
    }

    /**
     * Remove a transport managers
     *
     * @param \Doctrine\Common\Collections\ArrayCollection $transportManagers collection being removed
     *
     * @return static
     */
    public function removeTransportManagers($transportManagers)
    {
        if ($this->transportManagers->contains($transportManagers)) {
            $this->transportManagers->removeElement($transportManagers);
        }

        return $this;
    }

    /**
     * Get bundle data
     */
    #[\Override]
    public function __toString(): string
    {
        return (string) $this->getId();
    }
}
