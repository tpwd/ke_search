<?php

declare(strict_types=1);

namespace Tpwd\KeSearch\Tests\Unit\Indexer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tpwd\KeSearch\Indexer\IndexerBase;
use Tpwd\KeSearch\Service\FileMetadataService;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Resource\Index\MetaDataRepository;

class IndexerBaseTest extends TestCase
{
    private mixed $originalFileMetadataTca;

    protected function setUp(): void
    {
        $this->originalFileMetadataTca = $GLOBALS['TCA']['sys_file_metadata'] ?? null;
        $GLOBALS['TCA']['sys_file_metadata'] = [
            'columns' => [
                'title' => ['config' => ['type' => 'input']],
                'description' => ['config' => ['type' => 'text']],
                'alternative' => ['config' => ['type' => 'input']],
                'keywords' => ['config' => ['type' => 'text']],
                'creator' => ['config' => ['type' => 'input']],
                'copyright' => ['config' => ['type' => 'text']],
                'ranking' => ['config' => ['type' => 'select']],
                'categories' => ['config' => ['type' => 'category']],
                'custom_relation' => ['config' => ['type' => 'group']],
            ],
        ];
    }

    protected function tearDown(): void
    {
        if ($this->originalFileMetadataTca === null) {
            unset($GLOBALS['TCA']['sys_file_metadata']);
        } else {
            $GLOBALS['TCA']['sys_file_metadata'] = $this->originalFileMetadataTca;
        }

        parent::tearDown();
    }

    #[Test]
    public function addFileMetataIncludesAdditionalScalarMetadataFields(): void
    {
        $indexer = (new \ReflectionClass(IndexerBase::class))->newInstanceWithoutConstructor();
        $this->setFileMetadataService($indexer, [
            'fileMetadataFields' => 'title,description,alternative,keywords,creator,copyright,ranking,categories,custom_relation',
        ]);

        $content = $indexer->addFileMetata(
            [
                'title' => 'Example title',
                'description' => 'Example description',
                'alternative' => 'Example alternative',
                'keywords' => 'TYPO3, filemetadata',
                'creator' => 'Example creator',
                'copyright' => 'Example copyright',
                'ranking' => 3,
                'categories' => [1, 2],
                'custom_relation' => [3],
            ],
            'Extracted file content'
        );

        self::assertSame(
            "Example title Example description Example alternative TYPO3, filemetadata Example creator Example copyright 3 \nExtracted file content",
            $content
        );
    }

    #[Test]
    public function addFileMetataReplacesPreviouslyIndexedMetadata(): void
    {
        $indexer = (new \ReflectionClass(IndexerBase::class))->newInstanceWithoutConstructor();
        $this->setFileMetadataService($indexer, ['fileMetadataFields' => 'keywords']);

        $content = $indexer->addFileMetata(
            [
                'keywords' => 'new keyword',
            ],
            "old keyword\nExtracted file content",
            true
        );

        self::assertSame(
            "new keyword \nExtracted file content",
            $content
        );
    }

    #[Test]
    public function addFileMetataIgnoresEmptyAndUnsupportedMetadata(): void
    {
        $indexer = (new \ReflectionClass(IndexerBase::class))->newInstanceWithoutConstructor();
        $this->setFileMetadataService(
            $indexer,
            ['fileMetadataFields' => 'keywords,creator,custom_relation']
        );

        $content = $indexer->addFileMetata(
            [
                'keywords' => '',
                'creator' => null,
                'custom_relation' => [3],
            ],
            "Extracted\nfile content"
        );

        self::assertSame("Extracted\nfile content", $content);
    }

    private function setFileMetadataService(IndexerBase $indexer, array $extensionConfiguration): void
    {
        $property = new \ReflectionProperty(IndexerBase::class, 'fileMetadataService');
        $property->setAccessible(true);
        $config = $this->createMock(ExtensionConfiguration::class);
        $config->method('get')->with('ke_search')->willReturn($extensionConfiguration);
        $property->setValue(
            $indexer,
            new FileMetadataService($this->createMock(MetaDataRepository::class), $config)
        );
    }
}
