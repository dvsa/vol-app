<?php

namespace Dvsa\Olcs\Api\Domain\CommandHandler\TranslationKey;

use Dvsa\Olcs\Api\Domain\CommandHandler\AbstractCommandHandler;
use Dvsa\Olcs\Api\Domain\Command\TranslationKeyText\Create as CreateTranslationKeyTextCmd;
use Dvsa\Olcs\Api\Domain\Command\TranslationKeyText\Update as UpdateTranslationKeyTextCmd;
use Dvsa\Olcs\Api\Domain\Exception\RuntimeException;
use Dvsa\Olcs\Api\Domain\Exception\ValidationException;
use Dvsa\Olcs\Api\Domain\CommandHandler\TransactionedInterface;
use Dvsa\Olcs\Api\Domain\EditorJsConverterAwareInterface;
use Dvsa\Olcs\Api\Domain\EditorJsConverterAwareTrait;
use Dvsa\Olcs\Api\Service\EditorJs\EditorJsData;
use Dvsa\Olcs\Api\Entity\System\Language;
use Dvsa\Olcs\Transfer\Command\CommandInterface;
use Dvsa\Olcs\Transfer\Command\TranslationKey\GenerateCache;
use Dvsa\Olcs\Api\Domain\Command\Result;
use Dvsa\Olcs\Api\Entity\System\TranslationKey as TranslationKeyEntity;
use Dvsa\Olcs\Transfer\Command\TranslationKey\Update as UpdateTranslationKeyCmd;
use Dvsa\Olcs\Api\Domain\Repository\TranslationKey as TranslationKeyRepo;

/**
 * Update a Translation Key and child translations
 *
 * @author Andy Newton <andy@vitri.ltd>
 */
final class Update extends AbstractCommandHandler implements TransactionedInterface, EditorJsConverterAwareInterface
{
    use EditorJsConverterAwareTrait;

    protected $repoServiceName = 'TranslationKey';
    protected $extraRepos = ['TranslationKeyText'];

    protected $createCmdClass = CreateTranslationKeyTextCmd::class;
    protected $updateCmdClass = UpdateTranslationKeyTextCmd::class;

    #[\Override]
    public function handleCommand(CommandInterface $command): Result
    {
        /**
         * @var UpdateTranslationKeyCmd $command
         * @var TranslationKeyEntity $translationKey
         * @var TranslationKeyRepo $repo
         */
        $repo = $this->getRepo();
        $translationKey = $repo->fetchById($command->getId());

        $format = $command->getFormat() ?? $translationKey->getFormat();
        $isRich = $format === TranslationKeyEntity::FORMAT_EDITORJS;
        $wasRich = $translationKey->getFormat() === TranslationKeyEntity::FORMAT_EDITORJS;

        if ($wasRich && !$isRich) {
            throw new ValidationException(['format' => 'Rich translations cannot be changed to plain text']);
        }

        $prepared = $this->prepareTranslations($command->getTranslationsArray(), $isRich);
        $translations = array_values(array_filter($prepared, static fn(array $translation): bool => $translation[1] !== null));
        $languageIds = array_column($translations, 0);
        $blankLanguageIds = array_diff(array_column($prepared, 0), $languageIds);

        if ($isRich && $translations === [] && $translationKey->getTranslationKeyTexts()->isEmpty()) {
            throw new ValidationException(['translationsArray' => 'At least one language is required']);
        }

        if ($isRich && !$wasRich) {
            foreach ($translationKey->getTranslationKeyTexts() as $existingText) {
                if (!in_array($existingText->getLanguage()->getId(), $languageIds, true)) {
                    throw new ValidationException(['translationsArray' => 'Every existing language must be converted before promotion']);
                }
            }
        }

        if ($blankLanguageIds !== []) {
            foreach ($translationKey->getTranslationKeyTexts() as $existingText) {
                if (in_array($existingText->getLanguage()->getId(), $blankLanguageIds, true)) {
                    throw new ValidationException(['translationsArray' => 'A language that has wording cannot be saved blank. Use Delete Text to remove it']);
                }
            }
        }

        if ($command->getFormat() !== null && $command->getFormat() !== $translationKey->getFormat()) {
            $translationKey->setFormat($format);
            $repo->save($translationKey);
        }

        if ($command->getDescription() !== null && $command->getDescription() !== (string) $translationKey->getDescription()) {
            $translationKey->setDescription($command->getDescription());
            $repo->save($translationKey);
        }

        $this->processTranslations($translations, $translationKey);

        $this->result->addId('TranslationKey', $translationKey->getId());
        $this->result->addMessage('Translations Updated');

        return $this->result;
    }

    /**
     * Run by TransactioningCommandHandler once the outermost transaction has committed. A rebuild inside
     * the transaction publishes wording before it is committed and misses a save someone else is making
     */
    public function afterCommit(): void
    {
        $this->result->merge($this->handleSideEffect(GenerateCache::create([])));
    }

    /**
     * @return list<array{int, ?string, ?array}> language id, translated text (null when left blank) and EditorJS source
     */
    private function prepareTranslations(array $translationsArray, bool $isRich): array
    {
        $prepared = [];
        foreach ($translationsArray as $isoCode => $encoded) {
            $translatedText = base64_decode((string) $encoded, true);
            if ($translatedText === false) {
                throw new ValidationException(['translationsArray' => 'Invalid encoded translation']);
            }
            if (!array_key_exists($isoCode, Language::SUPPORTED_LANGUAGES)) {
                throw new RuntimeException('Error processing translation. Invalid or unsupported language code');
            }

            $contentJson = null;
            if ($isRich) {
                [$translatedText, $contentJson] = $this->prepareRichTranslation($translatedText);
            }

            $prepared[] = [Language::SUPPORTED_LANGUAGES[$isoCode]['id'], $translatedText, $contentJson];
        }

        return $prepared;
    }

    /**
     * @return array{?string, ?array} null text when the language was left blank
     */
    private function prepareRichTranslation(string $json): array
    {
        $document = json_decode($json, true);

        if (
            !is_array($document)
            || !EditorJsData::isValidShape($document)
            || !is_string($document['renderedHtml'] ?? null)
            || !is_string($document['pluginVersion'] ?? null)
        ) {
            throw new ValidationException(['translationsArray' => 'Invalid EditorJS document']);
        }

        $converter = $this->getConverterService();
        $html = $converter->purifyGovukHtml($document['renderedHtml']);
        unset($document['renderedHtml']);

        // The editor writes block text back into the admin page as HTML when it next opens the record
        array_walk_recursive($document['blocks'], static function (mixed &$value) use ($converter): void {
            if (is_string($value)) {
                $value = $converter->purifyGovukHtml($value);
            }
        });

        $visible = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_replace('/[\s\x{00A0}]+/u', '', $visible) === '') {
            return [null, null];
        }

        return [$html, $document];
    }

    protected function processTranslations(array $translations, $parentEntity): void
    {
        foreach ($translations as [$languageId, $translatedText, $contentJson]) {
            $this->updateOrCreate($parentEntity->getId(), $languageId, $translatedText, $contentJson);
        }
    }

    /**
     * @param int $parentEntityId
     */
    protected function updateOrCreate($parentEntityId, int $languageId, string $translatedText, ?array $contentJson = null)
    {
        $transRecord = $this->getRepo('TranslationKeyText')->fetchByParentLanguage($parentEntityId, $languageId);
        if (empty($transRecord)) {
            $this->result->merge($this->handleSideEffect(
                $this->createCmdClass::create(
                    [
                        'translationKey' => $parentEntityId,
                        'language' => $languageId,
                        'translatedText' => $translatedText,
                        ...($contentJson === null ? [] : ['contentJson' => $contentJson])
                    ]
                )
            ));
        } else {
            $this->result->merge($this->handleSideEffect(
                $this->updateCmdClass::create(
                    [
                        'id' => $transRecord->getId(),
                        'translatedText' => $translatedText,
                        ...($contentJson === null ? [] : ['contentJson' => $contentJson])
                    ]
                )
            ));
        }
    }
}
