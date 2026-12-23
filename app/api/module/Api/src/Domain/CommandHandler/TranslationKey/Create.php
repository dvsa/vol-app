<?php

namespace Dvsa\Olcs\Api\Domain\CommandHandler\TranslationKey;

use Dvsa\Olcs\Api\Domain\CommandHandler\AbstractCommandHandler;
use Dvsa\Olcs\Api\Domain\Exception\NotFoundException;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Entity\System\TranslationKey;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\Olcs\Transfer\Command\TranslationKey\Create as CreateTranslationKeyCmd;
use Dvsa\Olcs\Transfer\Command\TranslationKey\GenerateCache;
use Dvsa\Olcs\Transfer\Command\TranslationKey\Update as UpdateTranslationKeyCmd;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransactionedInterface;

/**
 * Create Translation key
 *
 * @author Andy Newton <andy@vitri.ltd>
 */
final class Create extends AbstractCommandHandler implements TransactionedInterface
{
    protected $repoServiceName = 'TranslationKey';

    /**
     * @param CommandInterface $command
     *
     * @return Result
     */
    #[\Override]
    public function handleCommand(CommandInterface $command)
    {
        /**
         * @var CreateTranslationKeyCmd $command
         */
        $repo = $this->getRepo('TranslationKey');

        $translationKey = TranslationKey::create(
            $command->getTranslationKey(),
            (string) $command->getDescription(),
            $command->getFormat() ?? TranslationKey::FORMAT_TEXT,
        );
        try {
            $repo->save($translationKey);
        } catch (\Exception) {
            throw new NotFoundException('editable-translations-cant-save');
        }

        $this->result->addId('TranslationKey', $command->getTranslationKey());
        $this->result->addMessage('TranslationKey created');

        $cmdData = array_merge($command->getArrayCopy(), ['id' => $translationKey->getId()]);

        // Add the translation Texts to the newly created key
        $this->handleSideEffect(UpdateTranslationKeyCmd::create($cmdData));

        return $this->result;
    }

    /**
     * The update above runs inside this handler's transaction, so its own rebuild is skipped
     *
     * @see Update::afterCommit()
     */
    public function afterCommit(): void
    {
        $this->result->merge($this->handleSideEffect(GenerateCache::create([])));
    }
}
