<?php

/**
 * Variation Undertakings Review Service
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */

namespace Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Utils\Helper\ValueHelper;

/**
 * Variation Undertakings Review Service
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
class VariationUndertakingsReviewService extends AbstractReviewService
{
    public const GV81_DECLARE = 'markup-application_undertakings_GV81-declare';
    public const GV81NI_DECLARE = 'markup-application_undertakings_GV81-NI-declare';
    public const GV80A_DECLARE = 'markup-application_undertakings_GV80A-declare';
    public const GV80ANI_DECLARE = 'markup-application_undertakings_GV80A-NI-declare';
    public const PSV430_DECLARE = 'markup-application_undertakings_PSV430-declare';

    private $standardOptions = [
        Licence::LICENCE_TYPE_STANDARD_NATIONAL,
        Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL
    ];

    /**
     * Format the readonly config from the given data
     *
     * @param array $data
     * @return array
     */
    #[\Override]
    public function getConfigFromData(array $data = [])
    {
        return [
            'markup' => $this->getMarkup($data)
        ];
    }

    private function getMarkup($data)
    {
        $markup = $this->translate($this->getDeclarationKey($data));

        if (!$this->isInternal($data)) {
            return $markup;
        }

        $signed = $this->translate($this->getDeclareKey($data)) . $this->getSignature($data);

        return $this->isGoodsUpgrade($data) ? $markup . $signed : $signed . $markup;
    }

    private function getDeclarationKey(array $data): string
    {
        $goods = 'markup-variation-declaration-goods-' . (ValueHelper::isOn($data['niFlag']) ? 'ni' : 'gb');

        return match (true) {
            $this->isPsv($data) && $this->isStandard($data) => 'markup-variation-declaration-psv-standard',
            $this->isPsv($data) => 'markup-variation-declaration-psv-restricted',
            $this->isUpgrade($data) => $goods . '-upgrade',
            $data['vehicleType']['id'] == RefData::APP_VEHICLE_TYPE_LGV => $goods . '-lgv',
            $this->isStandard($data) => $goods . '-standard',
            default => $goods . '-restricted',
        };
    }

    private function getDeclareKey(array $data): string
    {
        $isNi = ValueHelper::isOn($data['niFlag']);

        return match (true) {
            $this->isPsv($data) => self::PSV430_DECLARE,
            $this->isUpgrade($data) => $isNi ? self::GV80ANI_DECLARE : self::GV80A_DECLARE,
            default => $isNi ? self::GV81NI_DECLARE : self::GV81_DECLARE,
        };
    }

    private function isGoodsUpgrade(array $data): bool
    {
        return !$this->isPsv($data) && $this->isUpgrade($data);
    }

    private function isStandard(array $data)
    {
        return in_array($data['licenceType']['id'], $this->standardOptions);
    }

    /**
     * If the variation is upgrading from restricted to standard
     *
     * @return bool
     */
    private function isUpgrade(array $data)
    {
        return ($data['licence']['licenceType']['id'] === Licence::LICENCE_TYPE_RESTRICTED && $this->isStandard($data));
    }
}
