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
    public const string NI_DECLARATION = 'markup-tma-tm_declaration-ni';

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
        $key = $tma->getApplication()->getNiFlag() === 'Y' ? self::NI_DECLARATION : self::GB_DECLARATION;

        // No translateReplace: this is admin-edited Long Text, and a % in it would break the snapshot
        return ['markup' => $this->translate($key)];
    }
}
