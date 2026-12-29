<?php

namespace Dvsa\Olcs\Snapshot\Service\Snapshots\ApplicationReview\Section;

use Dvsa\Olcs\Api\Entity\Licence\Licence;
use Dvsa\Olcs\Api\Entity\System\RefData;
use Dvsa\Olcs\Utils\Helper\ValueHelper;

/**
 * Application Undertakings Review Service
 *
 * @NOTE This is also re-used in Dvsa\Olcs\Api\Domain\QueryHandler\Application\DeclarationUndertakings
 *
 * @author Rob Caiger <rob@clocal.co.uk>
 */
class ApplicationUndertakingsReviewService extends AbstractReviewService
{
    public const GV79_DECLARE = 'markup-application_undertakings_GV79-declare';
    public const GV79NI_DECLARE = 'markup-application_undertakings_GV79-NI-declare';
    public const PSV421_DECLARE = 'markup-application_undertakings_PSV421-declare';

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

    public function getMarkup($data)
    {
        $markup = $this->translate($this->getDeclarationKey($data));
        $declare = $this->getDeclareKey($data);

        return $this->isInternal($data) && $declare !== null ? $markup . $this->translate($declare) : $markup;
    }

    private function getDeclarationKey(array $data): string
    {
        $isNi = ValueHelper::isOn($data['niFlag']);

        return match (true) {
            $this->isSpecialRestricted($data) => 'markup-application-declaration-psv-special-restricted',
            $this->isPsv($data) && $this->isStandard($data) => 'markup-application-declaration-psv-standard',
            $this->isPsv($data) => 'markup-application-declaration-psv-restricted',
            $isNi && $data['vehicleType']['id'] == RefData::APP_VEHICLE_TYPE_LGV =>
                'markup-application-declaration-goods-ni-lgv',
            $isNi && $this->isStandard($data) => 'markup-application-declaration-goods-ni-standard',
            $isNi => 'markup-application-declaration-goods-ni-restricted',
            $this->isLgvOnly($data) => 'markup-application-declaration-goods-gb-lgv',
            $this->isGoodsStandardInternational($data) =>
                'markup-application-declaration-goods-gb-standard-international',
            $this->isGoodsRestricted($data) => 'markup-application-declaration-goods-gb-restricted',
            default => 'markup-application-declaration-goods-gb',
        };
    }

    private function getDeclareKey(array $data): ?string
    {
        return match (true) {
            $this->isSpecialRestricted($data) => null,
            $this->isPsv($data) => self::PSV421_DECLARE,
            ValueHelper::isOn($data['niFlag']) => self::GV79NI_DECLARE,
            default => self::GV79_DECLARE,
        };
    }

    private function isSpecialRestricted(array $data): bool
    {
        return $this->isPsv($data) && $data['licenceType']['id'] === Licence::LICENCE_TYPE_SPECIAL_RESTRICTED;
    }

    private function isStandard(array $data)
    {
        return in_array($data['licenceType']['id'], $this->standardOptions);
    }

    private function isGoodsRestricted(array $data)
    {
        return $data['licenceType']['id'] == Licence::LICENCE_TYPE_RESTRICTED
            && $data['vehicleType']['id'] == RefData::APP_VEHICLE_TYPE_HGV;
    }

    private function isGoodsStandardInternational(array $data)
    {
        return $data['licenceType']['id'] == Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL
            && $data['vehicleType']['id'] == RefData::APP_VEHICLE_TYPE_MIXED;
    }

    private function isLgvOnly(array $data)
    {
        return $data['licenceType']['id'] == Licence::LICENCE_TYPE_STANDARD_INTERNATIONAL
            && $data['vehicleType']['id'] == RefData::APP_VEHICLE_TYPE_LGV;
    }
}
