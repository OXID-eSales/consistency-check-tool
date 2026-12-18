<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\ConsistencyCheck\Tests\Unit\ImageManager\Console;

use OxidEsales\ConsistencyCheck\ImageManager\Console\DeleteUnusedImagesCommand;
use OxidEsales\ConsistencyCheck\ImageManager\Dto\ImageCollectionInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Entity\ImageEntityInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Factory\ProgressBarFactoryInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Service\PostCommandLoggerInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Service\UnusedImageFinderServiceInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Service\ImageEntityFilterServiceInterface;
use OxidEsales\ConsistencyCheck\ImageManager\Service\ImageManagerServiceInterface;
use OxidEsales\ConsistencyCheck\Shared\Service\MessageFormatterServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

class DeleteUnusedImagesCommandTest extends TestCase
{
    #[Test]
    public function itDeletesUnusedImagesSuccessfully(): void
    {
        $entityStub = $this->createEntityStub($entityNameToFilter = uniqid());
        $unusedImages = $this->createStub(ImageCollectionInterface::class);
        $unusedImages->method('getAll')->willReturn([$this->createStub(ImageEntityInterface::class)]);

        $imageCheckerServiceStub = $this->createStub(UnusedImageFinderServiceInterface::class);
        $imageCheckerServiceStub
            ->method('getUnusedImages')
            ->willReturn($unusedImages);

        $imageManagerServiceMock = $this->createMock(ImageManagerServiceInterface::class);
        $imageManagerServiceMock
            ->expects(self::once())
            ->method('deleteImages')
            ->willReturn(1);

        $entityFilterServiceMock = $this->createMock(ImageEntityFilterServiceInterface::class);
        $entityFilterServiceMock
            ->expects($this->once())->method('filterEntitiesByName')
            ->with([$entityStub], $entityNameToFilter)
            ->willReturn([$entityStub]);

        $formatterStub = $this->createStub(MessageFormatterServiceInterface::class);
        $formatterStub
            ->method('formatInfo')
            ->willReturnCallback(function ($message, ...$args) {
                return sprintf('<info>' . $message . '</info>', ...$args);
            });

        $sut = $this->getSut(
            entities: [$entityStub],
            imageCheckerService: $imageCheckerServiceStub,
            imageManagerService: $imageManagerServiceMock,
            imageEntityFilter: $entityFilterServiceMock,
            messageFormatter: $formatterStub
        );

        $tester = new CommandTester($sut);
        $tester->execute(['--type' => $entityNameToFilter]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Processing unused images for entity', $output);
        $this->assertStringContainsString('Deleted 1 images for', $output);
        $this->assertStringContainsString('Unused image deletion operation completed.', $output);
    }

    #[Test]
    public function itOutputsMessageWhenNoUnusedImagesFound(): void
    {
        $entityStub = $this->createEntityStub($entityNameToFilter = uniqid());
        $unusedImages = $this->createStub(ImageCollectionInterface::class);
        $unusedImages->method('getAll')->willReturn([]);

        $imageCheckerServiceStub = $this->createStub(UnusedImageFinderServiceInterface::class);
        $imageCheckerServiceStub->method('getUnusedImages')->willReturn($unusedImages);

        $imageManagerServiceSpy = $this->createMock(ImageManagerServiceInterface::class);
        $imageManagerServiceSpy
            ->expects($this->never())
            ->method('deleteImages');

        $entityFilterServiceMock = $this->createMock(ImageEntityFilterServiceInterface::class);
        $entityFilterServiceMock
            ->expects($this->once())->method('filterEntitiesByName')
            ->with([$entityStub], $entityNameToFilter)
            ->willReturn([$entityStub]);

        $formatterStub = $this->createStub(MessageFormatterServiceInterface::class);
        $formatterStub
            ->method('formatComment')
            ->willReturnCallback(function ($message, ...$args) {
                return sprintf('<comment>' . $message . '</comment>', ...$args);
            });

        $sut = $this->getSut(
            entities: [$entityStub],
            imageCheckerService: $imageCheckerServiceStub,
            imageManagerService: $imageManagerServiceSpy,
            imageEntityFilter: $entityFilterServiceMock,
            messageFormatter: $formatterStub,
        );

        $tester = new CommandTester($sut);
        $tester->execute(['--type' => $entityNameToFilter]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('No unused images found for entity', $output);
    }

    #[Test]
    public function itLogsErrorWhenExceptionOccurs(): void
    {
        $entityMock = $this->createEntityStub($entityNameToFilter = uniqid());

        $imageCheckerServiceStub = $this->createStub(UnusedImageFinderServiceInterface::class);
        $imageCheckerServiceStub
            ->method('getUnusedImages')
            ->willThrowException(new \RuntimeException());

        $entityFilterServiceStub = $this->createStub(ImageEntityFilterServiceInterface::class);
        $entityFilterServiceStub
            ->method('filterEntitiesByName')
            ->willReturn([$entityMock]);

        $loggerMock = $this->createMock(PsrLoggerInterface::class);
        $loggerMock
            ->expects($this->once())->method('error')
            ->with($this->stringContains($exceptionMessage = 'Error processing entity'));

        $formatterStub = $this->createStub(MessageFormatterServiceInterface::class);
        $formatterStub
            ->method('formatError')
            ->willReturnCallback(function ($message, ...$args) {
                return sprintf('<error>' . $message . '</error>', ...$args);
            });

        $sut = $this->getSut(
            entities: [$entityMock],
            imageCheckerService: $imageCheckerServiceStub,
            imageEntityFilter: $entityFilterServiceStub,
            messageFormatter: $formatterStub,
            logger: $loggerMock
        );

        $commandTester = new CommandTester($sut);
        $commandTester->execute(['--type' => $entityNameToFilter]);

        $output = $commandTester->getDisplay();
        $this->assertStringContainsString($exceptionMessage, $output);
    }

    #[Test]
    public function itOutputsErrorWhenNoImagesAreProcessed(): void
    {
        $entityStub = $this->createEntityStub();
        $unusedImages = $this->createStub(ImageCollectionInterface::class);
        $unusedImages->method('getAll')->willReturn([$this->createStub(ImageEntityInterface::class)]);

        $imageCheckerServiceStub = $this->createStub(UnusedImageFinderServiceInterface::class);
        $imageCheckerServiceStub->method('getUnusedImages')->willReturn($unusedImages);

        $imageManagerServiceStub = $this->createStub(ImageManagerServiceInterface::class);
        $imageManagerServiceStub
            ->method('deleteImages')
            ->willReturn(0);

        $loggerMock = $this->createMock(PsrLoggerInterface::class);
        $loggerMock
            ->expects(self::once())
            ->method('error')
            ->with(self::stringContains('Check error log for details'));

        $entityFilterServiceStub = $this->createStub(ImageEntityFilterServiceInterface::class);
        $entityFilterServiceStub
            ->method('filterEntitiesByName')
            ->willReturn([$entityStub]);

        $formatterStub = $this->createStub(MessageFormatterServiceInterface::class);
        $formatterStub
            ->method('formatError')
            ->willReturnCallback(function ($message, ...$args) {
                return sprintf('<comment>' . $message . '</comment>', ...$args);
            });

        $sut = $this->getSut(
            entities: [$entityStub],
            imageCheckerService: $imageCheckerServiceStub,
            imageManagerService: $imageManagerServiceStub,
            imageEntityFilter: $entityFilterServiceStub,
            messageFormatter: $formatterStub,
            logger: $loggerMock,
        );

        $tester = new CommandTester($sut);
        $tester->execute([]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Check error log for details', $output);
    }

    private function createEntityStub(?string $name = null): ImageEntityInterface
    {
        $entityStub = $this->createStub(ImageEntityInterface::class);
        $entityStub->method('getName')->willReturn($name ?? uniqid());
        $entityStub->method('getFieldName')->willReturn(uniqid());
        return $entityStub;
    }

    private function createProgressBarFactoryStub(): ProgressBarFactoryInterface
    {
        $progressBarFactory = $this->createStub(ProgressBarFactoryInterface::class);
        $progressBarMock = new ProgressBar(new NullOutput());
        $progressBarFactory
            ->method('create')
            ->willReturn($progressBarMock);

        return $progressBarFactory;
    }

    private function createPostCommandLoggerMock(): PostCommandLoggerInterface
    {
        $postLoggerMock = $this->createMock(PostCommandLoggerInterface::class);
        $postLoggerMock->expects($this->once())
            ->method('after')
            ->with($this->isInstanceOf(OutputInterface::class));

        return $postLoggerMock;
    }

    private function getSut(
        array $entities = [],
        ?UnusedImageFinderServiceInterface $imageCheckerService = null,
        ?ImageManagerServiceInterface $imageManagerService = null,
        ?ImageEntityFilterServiceInterface $imageEntityFilter = null,
        ?MessageFormatterServiceInterface $messageFormatter = null,
        ?LoggerInterface $logger = null,
        ?PostCommandLoggerInterface $postCommandLogger = null,
    ): DeleteUnusedImagesCommand {
        $imageCheckerService ??= $this->createStub(UnusedImageFinderServiceInterface::class);
        $imageManagerService ??= $this->createStub(ImageManagerServiceInterface::class);
        $imageEntityFilter ??= $this->createStub(ImageEntityFilterServiceInterface::class);
        $messageFormatter ??= $this->createStub(MessageFormatterServiceInterface::class);
        $progressBar = $this->createProgressBarFactoryStub();
        $logger ??= $this->createStub(LoggerInterface::class);
        $postCommandLogger ??= $this->createPostCommandLoggerMock();

        return new DeleteUnusedImagesCommand(
            entities: $entities,
            imageCheckerService: $imageCheckerService,
            imageManagerService: $imageManagerService,
            entityFilterService: $imageEntityFilter,
            messageFormatter: $messageFormatter,
            progressBarFactory: $progressBar,
            logger: $logger,
            postCommandLogger: $postCommandLogger,
        );
    }
}
