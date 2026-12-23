<?php

declare(strict_types=1);

namespace Clickstorm\CsSeo\Tests\Unit\Service\Ai;

use Clickstorm\CsSeo\Service\Ai\AltTextResponseParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AltTextResponseParserTest extends TestCase
{
    public function testNormalizesWhitespaceAndPreservesUnicodeAtLengthLimit(): void
    {
        $suggestions = ["  A cat\n on a mat  ", 'A dog outside', 'A bird on a branch', 'A red car', str_repeat("\u{00E4}", 125)];

        $result = (new AltTextResponseParser())->parse(json_encode(['suggestions' => $suggestions], JSON_THROW_ON_ERROR));

        self::assertSame(['A cat on a mat', ...array_slice($suggestions, 1)], $result);
    }

    /**
     * @param class-string<\Throwable> $exceptionClass
     */
    #[DataProvider('invalidResponseProvider')]
    public function testRejectsInvalidResponses(string $response, string $exceptionClass): void
    {
        $this->expectException($exceptionClass);

        (new AltTextResponseParser())->parse($response);
    }

    public static function invalidResponseProvider(): iterable
    {
        yield 'malformed JSON' => ['not JSON', \JsonException::class];
        yield 'Markdown fence' => ['```json {"suggestions": []} ```', \JsonException::class];
        yield 'missing suggestions' => ['{}', \UnexpectedValueException::class];
        yield 'scalar response' => ['null', \UnexpectedValueException::class];
        yield 'numeric object instead of list' => [
            '{"suggestions":{"0":"one","1":"two","2":"three","3":"four","4":"five"}}',
            \UnexpectedValueException::class,
        ];

        foreach ([
            'too few' => ['one', 'two', 'three', 'four'],
            'too many' => ['one', 'two', 'three', 'four', 'five', 'six'],
            'not a list' => ['a' => 'one', 'b' => 'two', 'c' => 'three', 'd' => 'four', 'e' => 'five'],
            'empty value' => ['one', 'two', 'three', 'four', ' '],
            'non-string value' => ['one', 'two', 'three', 'four', 5],
            'markup' => ['one', 'two', 'three', 'four', '<img src=x onerror=alert(1)>'],
            'duplicate after normalization' => ['one', 'two', 'three', 'four', " ONE\n"],
            'over length limit' => ['one', 'two', 'three', 'four', str_repeat("\u{00E4}", 126)],
            'invisible control character' => ['one', 'two', 'three', 'four', "text\u{202E}"],
        ] as $name => $suggestions) {
            yield $name => [json_encode(['suggestions' => $suggestions], JSON_THROW_ON_ERROR), \UnexpectedValueException::class];
        }
    }
}
