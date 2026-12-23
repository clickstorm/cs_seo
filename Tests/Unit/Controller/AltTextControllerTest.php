<?php

declare(strict_types=1);

namespace Clickstorm\CsSeo\Tests\Unit\Controller;

use Clickstorm\CsSeo\Controller\AltTextController;
use Clickstorm\CsSeo\Service\Ai\AltTextGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\Error\MethodNotAllowedException;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Resource\ResourceFactory;

final class AltTextControllerTest extends TestCase
{
    private AltTextGenerator&MockObject $generator;
    private ResourceFactory&MockObject $resourceFactory;
    private LoggerInterface&MockObject $logger;
    private BackendUserAuthentication&MockObject $user;
    private array $previousGlobals = [];

    protected function setUp(): void
    {
        foreach (['BE_USER', 'LANG', 'TCA'] as $name) {
            $this->previousGlobals[$name] = ['exists' => array_key_exists($name, $GLOBALS), 'value' => $GLOBALS[$name] ?? null];
        }
        $this->generator = $this->createMock(AltTextGenerator::class);
        $this->resourceFactory = $this->createMock(ResourceFactory::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->user = $this->createMock(BackendUserAuthentication::class);
        $this->user->user = ['uid' => 42];
        $this->user->workspace = 0;
        $GLOBALS['BE_USER'] = $this->user;
        $language = $this->createMock(LanguageService::class);
        $language->lang = 'de';
        $language->method('sL')->willReturnCallback(static fn(string $key): string => $key);
        $GLOBALS['LANG'] = $language;
        $GLOBALS['TCA']['sys_file_metadata']['columns']['alternative'] = ['exclude' => true];
    }

    protected function tearDown(): void
    {
        foreach ($this->previousGlobals as $name => $state) {
            if ($state['exists']) {
                $GLOBALS[$name] = $state['value'];
            } else {
                unset($GLOBALS[$name]);
            }
        }
    }

    public function testGeneratesWithoutSavingAndUsesBackendLanguage(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $file = $this->image();
        $this->resourceFactory->expects(self::once())->method('getFileObject')->with(7)->willReturn($file);
        $suggestions = ['one', 'two', 'three', 'four', 'five'];
        $this->generator->expects(self::once())->method('generate')->with($file, 'de')->willReturn($suggestions);
        $file->expects(self::never())->method('getMetaData');

        $response = $this->controller()->generate($this->request('7'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['suggestions' => $suggestions], json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR));
    }

    #[DataProvider('deniedPermissionProvider')]
    public function testDeniesMissingPermissionsBeforeAccessingFile(string $type, string $value): void
    {
        $this->user->method('check')->willReturnCallback(
            static fn(string $checkedType, string $checkedValue): bool => $checkedType !== $type || $checkedValue !== $value
        );
        $this->resourceFactory->expects(self::never())->method('getFileObject');
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(403, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public static function deniedPermissionProvider(): iterable
    {
        yield 'module' => ['modules', 'media_csseo'];
        yield 'table' => ['tables_modify', 'sys_file_metadata'];
        yield 'field' => ['non_exclude_fields', 'sys_file_metadata:alternative'];
    }

    #[DataProvider('invalidUidProvider')]
    public function testRejectsInvalidIdentifiers(mixed $uid): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $this->resourceFactory->expects(self::never())->method('getFileObject');

        self::assertSame(400, $this->controller()->generate($this->request($uid))->getStatusCode());
    }

    public static function invalidUidProvider(): iterable
    {
        foreach ([null, 0, -1, '1.5', '7abc', [], true, '999999999999999999999999999'] as $uid) {
            yield [$uid];
        }
    }

    public function testRejectsFileAccessBeforeCallingAi(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $file = $this->createMock(File::class);
        $file->method('checkActionPermission')->willReturnCallback(static fn(string $action): bool => $action === 'read');
        $this->resourceFactory->method('getFileObject')->willReturn($file);
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(403, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testRejectsNonImagesBeforeCallingAi(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $file = $this->createMock(File::class);
        $file->method('checkActionPermission')->willReturn(true);
        $file->method('getFileType')->willReturn(FileType::TEXT);
        $this->resourceFactory->method('getFileObject')->willReturn($file);
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(400, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testRejectsNonLiveWorkspace(): void
    {
        $this->user->workspace = 1;
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(403, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testRejectsReadOnlyAlternativeField(): void
    {
        $this->user->method('check')->willReturn(true);
        $GLOBALS['TCA']['sys_file_metadata']['columns']['alternative']['config']['readOnly'] = true;
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(403, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testOnlyAllowsPostRequests(): void
    {
        $this->expectException(MethodNotAllowedException::class);
        $this->generator->expects(self::never())->method('generate');

        $this->controller()->generate($this->request(7)->withMethod('GET'));
    }

    public function testReturnsUnavailableWhenAiMIsNotInstalled(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(false);
        $this->resourceFactory->expects(self::never())->method('getFileObject');

        self::assertSame(503, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testHandlesMissingImage(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $this->resourceFactory->method('getFileObject')->willThrowException(new FileDoesNotExistException());
        $this->generator->expects(self::never())->method('generate');

        self::assertSame(404, $this->controller()->generate($this->request(7))->getStatusCode());
    }

    public function testReportsGenerationFailuresWithoutExposingProviderDetails(): void
    {
        $this->user->method('check')->willReturn(true);
        $this->generator->method('isAvailable')->willReturn(true);
        $this->resourceFactory->method('getFileObject')->willReturn($this->image());
        $this->generator->method('generate')->willThrowException(new \RuntimeException('private provider details'));
        $this->logger->expects(self::once())->method('error')->with('Alt text generation failed.', [
            'fileUid' => 7,
            'exceptionClass' => \RuntimeException::class,
            'exceptionCode' => 0,
        ]);

        $response = $this->controller()->generate($this->request(7));

        self::assertSame(502, $response->getStatusCode());
        self::assertStringNotContainsString('private provider details', (string)$response->getBody());
    }

    private function controller(): AltTextController
    {
        return new AltTextController($this->generator, $this->resourceFactory, $this->logger);
    }

    private function request(mixed $uid): ServerRequest
    {
        return (new ServerRequest('/alt-text', 'POST'))->withParsedBody(['uid' => $uid]);
    }

    private function image(): File&MockObject
    {
        $file = $this->createMock(File::class);
        $file->method('checkActionPermission')->willReturn(true);
        $file->method('getFileType')->willReturn(FileType::IMAGE);
        return $file;
    }
}
