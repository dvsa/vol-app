<?php

namespace Dvsa\Olcs\Api\Entity\Licence;

use Doctrine\ORM\Mapping as ORM;

/**
 * GracePeriod Entity
 */
#[ORM\Table(name: 'grace_period')]
#[ORM\Index(name: 'ix_grace_period_licence_id', columns: ['licence_id'])]
#[ORM\Index(name: 'ix_grace_period_created_by', columns: ['created_by'])]
#[ORM\Index(name: 'ix_grace_period_last_modified_by', columns: ['last_modified_by'])]
#[ORM\UniqueConstraint(name: 'uk_grace_period_olbs_key', columns: ['olbs_key'])]
#[ORM\Entity]
class GracePeriod extends AbstractGracePeriod
{
    public const string TYPE_CATEGORY = 'grace_period_type';
    public const string TYPE_FINANCE = 'gpt_finance';
    public const string TYPE_TM = 'gpt_tm';
    public const string TYPE_STABLE_ESTABLISHMENT = 'gpt_stable_establishment';

    protected $isActive = false;

    public function isActive($today = 'now')
    {
        if (!is_null($this->getStartDate()) && !is_null($this->getEndDate())) {
            /*
             * The dates should really be returned as date time objects from the entity
             * therefore this will need changing once that change is made.
             *
             * We should probably have the date helper in backend.
             */
            $today = new \DateTime($today);
            $startDate = new \DateTime($this->getStartDate());
            $endDate = new \DateTime($this->getEndDate());

            if ($startDate <= $today && $endDate >= $today) {
                $this->isActive = true;
            }
        }

        return $this->isActive;
    }

    /**
     * @deprecated
     */
    #[\Override]
    protected function getCalculatedValues()
    {
        return ['isActive' => $this->isActive()];
    }

    #[\Override]
    protected function getCalculatedBundleValues()
    {
        return ['isActive' => $this->isActive()];
    }
}
