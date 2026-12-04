<?php

declare(strict_types=1);

namespace Tpwd\KeSearch\Service;

use Tpwd\KeSearch\Indexer\IndexerBase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Index\MetaDataRepository;

class FileMetadataService
{
    protected const STANDARD_FIELDS = ['title', 'description', 'alternative'];
    protected const DEFAULT_FIELDS = self::STANDARD_FIELDS;
    protected const EXCLUDED_FIELDS = [
        'uid',
        'pid',
        'tstamp',
        'crdate',
        'deleted',
        'hidden',
        'sys_language_uid',
        'l10n_parent',
        'l10n_diffsource',
        'file',
        'categories',
        'missing',
        'storage',
        'identifier',
        'identifier_hash',
        'folder_hash',
        'name',
        'extension',
        'mime_type',
        'size',
        'sha1',
        'folder',
        'type',
        'metadata_update_available',
    ];

    protected ?array $configuredFields = null;

    public function __construct(
        protected MetaDataRepository $metaDataRepository,
        protected ExtensionConfiguration $extensionConfiguration,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getMetadataForFile(File $file): array
    {
        return $this->metaDataRepository->findByFile($file);
    }

    public function addMetadataToContent(
        array $fileProperties,
        string $fileContent,
        bool $replaceExistingMetadata = false
    ): string {
        $metadataContent = '';

        foreach ($this->getConfiguredFields() as $fieldName) {
            if (!$this->isIndexableField($fieldName, $fileProperties)) {
                continue;
            }
            $metadataContent .= $this->normalizeMetadataValue((string)$fileProperties[$fieldName]);
        }

        if ($replaceExistingMetadata) {
            $metadataSeparatorPosition = strpos($fileContent, IndexerBase::METADATASEPARATOR);
            if ($metadataSeparatorPosition !== false) {
                $fileContent = substr(
                    $fileContent,
                    $metadataSeparatorPosition + strlen(IndexerBase::METADATASEPARATOR)
                );
            }
        }

        if ($metadataContent === '') {
            return $fileContent;
        }

        return $metadataContent . IndexerBase::METADATASEPARATOR . $fileContent;
    }

    protected function normalizeMetadataValue(string $value): string
    {
        $value = strip_tags(trim($value));
        return $value === '' ? '' : $value . ' ';
    }

    /**
     * Returns the cached metadata field whitelist, defaulting to core fields for older installations.
     *
     * @return list<string>
     */
    protected function getConfiguredFields(): array
    {
        if ($this->configuredFields !== null) {
            return $this->configuredFields;
        }

        $extensionConfiguration = $this->extensionConfiguration->get('ke_search');
        $configuredFields = $extensionConfiguration['fileMetadataFields'] ?? null;
        if ($configuredFields === null) {
            $this->configuredFields = self::DEFAULT_FIELDS;
            return $this->configuredFields;
        }

        if (is_array($configuredFields)) {
            $fields = $configuredFields;
        } elseif (is_string($configuredFields)) {
            $fields = explode(',', $configuredFields);
        } else {
            $this->configuredFields = [];
            return $this->configuredFields;
        }

        $this->configuredFields = array_values(array_unique(array_filter(
            array_map(
                static fn(mixed $field): string => is_scalar($field) ? trim((string)$field) : '',
                $fields
            ),
            static fn(string $field): bool => $field !== ''
        )));
        return $this->configuredFields;
    }

    /**
     * @param array<string, mixed> $fileProperties
     */
    protected function isIndexableField(string $fieldName, array $fileProperties): bool
    {
        if (
            in_array($fieldName, self::EXCLUDED_FIELDS, true)
            || !array_key_exists($fieldName, $fileProperties)
            || !is_scalar($fileProperties[$fieldName])
            || trim((string)$fileProperties[$fieldName]) === ''
        ) {
            return false;
        }

        $columns = $GLOBALS['TCA']['sys_file_metadata']['columns'] ?? [];
        if (!isset($columns[$fieldName])) {
            return false;
        }

        $columnConfig = $columns[$fieldName]['config'] ?? [];
        $columnType = $columnConfig['type'] ?? '';
        return !in_array($columnType, ['none', 'passthrough', 'category', 'file', 'flex'], true);
    }
}
