<?php

namespace Dvsa\Olcs\Snapshot\Service\Snapshots\TransportManagerApplication\Section;

use Dvsa\Olcs\Api\Entity\Tm\TransportManagerApplication;

/**
 * Transport Manager Responsibility Review Service
 *
 * @author Mat Evans <mat.evans@valtech.co.uk>
 */
class TransportManagerDeclarationReviewService extends AbstractReviewService
{
    public const string GB_DECLARATION = 'markup-tma-tm_declaration';

    /**
     * Format the readonly config from the given data
     *
     * @param TransportManagerApplication $tma
     *
     * @return array
     */
    #[\Override]
    public function getConfig(TransportManagerApplication $tma)
    {
        $application = $tma->getApplication();

        if ($application->getNiFlag() !== 'Y') {
            // No vsprintf here: this is admin-edited Long Text, and a % in it would break the snapshot
            return ['markup' => $this->translate(self::GB_DECLARATION)];
        }

        $goodsOrPsvId = $application->getGoodsOrPsv()->getId();

        $markup = $this->translateReplace(
            'markup-tma-declaration-' . ($tma->isTypeInternal() ? 'internal' : 'external') . '-ni',
            [
                $this->translate('tma-declaration.residency-clause.' . $goodsOrPsvId),
                $this->translate('tma-declaration.role-clause.' . $goodsOrPsvId)
            ]
        );

        return ['markup' => $markup];
    }
}
