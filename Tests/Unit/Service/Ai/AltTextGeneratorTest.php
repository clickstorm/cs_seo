<?php

declare(strict_types=1);

namespace Clickstorm\CsSeo\Tests\Unit\Service\Ai;

use Clickstorm\CsSeo\Service\Ai\AltTextGenerator;
use Clickstorm\CsSeo\Service\Ai\AltTextResponseParser;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ProcessedFile;

final class AltTextGeneratorTest extends TestCase
{
    public function testCanBeAutowiredWithoutAiMAndRejectsGenerationBeforeReadingImage(): void
    {
        $container = new ContainerBuilder();
        $container->register(AltTextResponseParser::class)->setAutowired(true);
        $container->register(AltTextGenerator::class)->setAutowired(true)->setPublic(true);
        $container->compile();
        $generator = $container->get(AltTextGenerator::class);
        self::assertInstanceOf(AltTextGenerator::class, $generator);
        $file = $this->createMock(File::class);
        $file->expects(self::never())->method('process');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('AiM is not available.');

        $generator->generate($file, 'en');
    }

    public function testSmallSupportedOriginalIsUsedWithoutProcessing(): void
    {
        $file = $this->createFile('image/jpeg', 1024, 'original');
        $file->expects(self::never())->method('process');

        self::assertSame(['original', 'image/jpeg'], $this->createGenerator()->prepareImage($file));
    }

    public function testLargeOriginalIsReplacedByScaledPng(): void
    {
        $file = $this->createFile('image/jpeg', 5 * 1024 * 1024, 'original');
        $processed = $this->createMock(ProcessedFile::class);
        $processed->method('isProcessed')->willReturn(true);
        $processed->method('exists')->willReturn(true);
        $processed->method('usesOriginalFile')->willReturn(false);
        $processed->method('getMimeType')->willReturn('image/png');
        $processed->method('getSize')->willReturn(300000);
        $processed->method('getContents')->willReturn('scaled');
        $file->method('process')->willReturn($processed);

        self::assertSame(['scaled', 'image/png'], $this->createGenerator()->prepareImage($file));
    }

    public function testLargeOriginalIsUsedWhenScalingFails(): void
    {
        $file = $this->createFile('image/jpeg', 5 * 1024 * 1024, 'original');
        $file->method('process')->willThrowException(new \InvalidArgumentException('missing', 1314516809));

        self::assertSame(['original', 'image/jpeg'], $this->createGenerator()->prepareImage($file));
    }

    public function testImageIsRejectedWhenNeitherOriginalNorScaledVersionIsUsable(): void
    {
        $file = $this->createFile('image/jpeg', 11 * 1024 * 1024, 'original');
        $file->method('process')->willThrowException(new \RuntimeException('failed'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The image could not be prepared for AI analysis.');

        $this->createGenerator()->prepareImage($file);
    }

    private function createGenerator(): AltTextGenerator
    {
        return new AltTextGenerator(new AltTextResponseParser());
    }

    private function createFile(string $mimeType, int $size, string $contents): File&MockObject
    {
        $file = $this->createMock(File::class);
        $file->method('getMimeType')->willReturn($mimeType);
        $file->method('getSize')->willReturn($size);
        $file->method('getContents')->willReturn($contents);

        return $file;
    }
}
