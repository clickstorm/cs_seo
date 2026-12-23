<?php

declare(strict_types=1);

namespace Clickstorm\CsSeo\Service\Ai;

final class AltTextResponseParser
{
    public const SUGGESTION_COUNT = 5;
    public const MAX_LENGTH = 125;

    /**
     * @return list<string>
     */
    public function parse(string $content): array
    {
        $response = json_decode($content, false, 8, JSON_THROW_ON_ERROR);
        $suggestions = $response instanceof \stdClass ? ($response->suggestions ?? null) : null;
        if (!is_array($suggestions) || !array_is_list($suggestions) || count($suggestions) !== self::SUGGESTION_COUNT) {
            throw new \UnexpectedValueException('Expected exactly five alt text suggestions.');
        }

        $result = [];
        $seen = [];
        foreach ($suggestions as $suggestion) {
            if (!is_string($suggestion)) {
                throw new \UnexpectedValueException('Alt text suggestions must be strings.');
            }
            $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $suggestion);
            if ($normalized === null) {
                throw new \UnexpectedValueException('Alt text suggestions must contain valid Unicode.');
            }
            $suggestion = trim($normalized);
            if ($suggestion === ''
                || mb_strlen($suggestion, 'UTF-8') > self::MAX_LENGTH
                || strip_tags($suggestion) !== $suggestion
                || preg_match('/[\p{Cc}\p{Cf}]/u', $suggestion)
            ) {
                throw new \UnexpectedValueException('Alt text suggestions must be plain text of at most 125 characters.');
            }
            $key = mb_strtolower($suggestion, 'UTF-8');
            if (isset($seen[$key])) {
                throw new \UnexpectedValueException('Alt text suggestions must be distinct.');
            }
            $seen[$key] = true;
            $result[] = $suggestion;
        }

        return $result;
    }
}
