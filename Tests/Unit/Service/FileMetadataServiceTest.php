<?php

declare(strict_types=1);

namespace Tpwd\KeSearch\Tests\Unit\Service;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tpwd\KeSearch\Service\FileMetadataService;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Index\MetaDataRepository;

class FileMetadataServiceTest extends TestCase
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
    public function fetchesMetadataFromRepository(): void
    {
        $file = $this->createMock(File::class);
        $metaDataRepository = $this->createMock(MetaDataRepository::class);
        $metaDataRepository->expects(self::once())
            ->method('findByFile')
            ->with($file)
            ->willReturn(['keywords' => 'TYPO3']);

        $service = new FileMetadataService(
            $metaDataRepository,
            $this->createMock(ExtensionConfiguration::class)
        );

        self::assertSame(['keywords' => 'TYPO3'], $service->getMetadataForFile($file));
    }

    #[Test]
    public function includesStandardAndAdditionalScalarMetadataFields(): void
    {
        $service = $this->createService([
            'fileMetadataFields' => 'title,description,alternative,keywords,creator,copyright,ranking,categories,custom_relation',
        ]);

        $content = $service->addMetadataToContent(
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
    public function preservesFreshExtractedContentAfterFirstLineWhenAddingMetadata(): void
    {
        $service = $this->createService(['fileMetadataFields' => 'keywords']);

        $content = $service->addMetadataToContent(
            ['keywords' => 'TYPO3'],
            "First extracted line\nRemaining extracted content"
        );

        self::assertSame(
            "TYPO3 \nFirst extracted line\nRemaining extracted content",
            $content
        );
    }

    #[Test]
    public function replacesPreviouslyIndexedMetadata(): void
    {
        $service = $this->createService(['fileMetadataFields' => 'keywords']);

        $content = $service->addMetadataToContent(
            ['keywords' => 'new keyword'],
            "old keyword\nExtracted file content",
            true
        );

        self::assertSame("new keyword \nExtracted file content", $content);
    }

    #[Test]
    public function ignoresEmptyAndUnsupportedMetadata(): void
    {
        $service = $this->createService(['fileMetadataFields' => 'keywords,creator,custom_relation']);

        $content = $service->addMetadataToContent(
            [
                'keywords' => '',
                'creator' => null,
                'custom_relation' => [3],
            ],
            "Extracted\nfile content"
        );

        self::assertSame("Extracted\nfile content", $content);
    }

    #[Test]
    public function usesCoreFieldsWhenExtensionConfigurationOptionIsMissing(): void
    {
        $service = $this->createService([]);

        $content = $service->addMetadataToContent(
            [
                'title' => 'Core title',
                'description' => 'Core description',
                'alternative' => 'Core alternative',
                'keywords' => 'Not indexed by default',
            ],
            'Extracted file content'
        );

        self::assertSame(
            "Core title Core description Core alternative \nExtracted file content",
            $content
        );
    }

    #[Test]
    public function doesNotIndexMetadataWhenWhitelistIsEmpty(): void
    {
        $service = $this->createService(['fileMetadataFields' => '']);

        $content = $service->addMetadataToContent(
            ['title' => 'Core title'],
            'Extracted file content'
        );

        self::assertSame('Extracted file content', $content);
    }

    #[Test]
    public function indexesOnlyFieldsFromConfiguredWhitelist(): void
    {
        $service = $this->createService(['fileMetadataFields' => 'title']);

        $content = $service->addMetadataToContent(
            [
                'title' => 'Allowed title',
                'keywords' => 'Not allowed keywords',
            ],
            'Extracted file content'
        );

        self::assertSame("Allowed title \nExtracted file content", $content);
    }

    /**
     * @param array<string, mixed> $extensionConfiguration
     */
    private function createService(array $extensionConfiguration): FileMetadataService
    {
        $config = $this->createMock(ExtensionConfiguration::class);
        $config->method('get')->with('ke_search')->willReturn($extensionConfiguration);

        return new FileMetadataService($this->createMock(MetaDataRepository::class), $config);
    }
}
