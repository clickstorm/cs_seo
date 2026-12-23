<?php

declare(strict_types=1);

namespace Clickstorm\CsSeo\Controller;

use Clickstorm\CsSeo\Service\Ai\AltTextGenerator;
use Clickstorm\CsSeo\Utility\GlobalsUtility;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Http\AllowedMethodsTrait;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\FileType;
use TYPO3\CMS\Core\Resource\ResourceFactory;

#[AsController]
final class AltTextController
{
    use AllowedMethodsTrait;

    public function __construct(
        private readonly AltTextGenerator $generator,
        private readonly ResourceFactory $resourceFactory,
        private readonly LoggerInterface $logger,
    ) {}

    public function generate(ServerRequestInterface $request): ResponseInterface
    {
        $this->assertAllowedHttpMethod($request, 'POST');
        $user = GlobalsUtility::getBackendUser();
        $alternativeColumn = $GLOBALS['TCA']['sys_file_metadata']['columns']['alternative'] ?? [];
        if ((int)($user->user['uid'] ?? 0) <= 0
            || $user->workspace !== 0
            || !$user->check('modules', 'media_csseo')
            || !$user->check('tables_modify', 'sys_file_metadata')
            || (!empty($alternativeColumn['exclude']) && !$user->check('non_exclude_fields', 'sys_file_metadata:alternative'))
            || !empty($alternativeColumn['config']['readOnly'])
        ) {
            return $this->error('accessDenied', 403);
        }
        if (!$this->generator->isAvailable()) {
            return $this->error('unavailable', 503);
        }

        $body = $request->getParsedBody();
        $uid = is_array($body) ? ($body['uid'] ?? null) : null;
        if ((!is_string($uid) && !is_int($uid)) || !preg_match('/^[1-9][0-9]*$/D', (string)$uid)
            || filter_var($uid, FILTER_VALIDATE_INT) === false
        ) {
            return $this->error('invalidFile', 400);
        }

        try {
            $file = $this->resourceFactory->getFileObject((int)$uid);
            if (!$file->checkActionPermission('read') || !$file->checkActionPermission('editMeta')) {
                return $this->error('accessDenied', 403);
            }
            if ($file->getFileType() !== FileType::IMAGE) {
                return $this->error('invalidFile', 400);
            }
            $language = GlobalsUtility::getLanguageService()->lang;
            $suggestions = $this->generator->generate($file, $language === 'default' ? 'en' : $language);

            return new JsonResponse(['suggestions' => $suggestions]);
        } catch (FileDoesNotExistException) {
            return $this->error('invalidFile', 404);
        } catch (ResourceException | \RuntimeException | \InvalidArgumentException | \JsonException $exception) {
            $this->logger->error('Alt text generation failed.', [
                'fileUid' => (int)$uid,
                'exceptionClass' => $exception::class,
                'exceptionCode' => $exception->getCode(),
            ]);

            return $this->error('generationFailed', 502);
        }
    }

    private function error(string $key, int $status): JsonResponse
    {
        return new JsonResponse([
            'error' => GlobalsUtility::getLanguageService()->sL(
                'LLL:EXT:cs_seo/Resources/Private/Language/locallang.xlf:module.file.ai.error.' . $key
            ),
        ], $status);
    }
}
