<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Property\Selector;

use Sabberworm\CSS\Comment\Comment;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\UnexpectedTokenException;
use Sabberworm\CSS\ShortClassNameProvider;

/**
 * Class representing a CSS compound selector.
 *
 * Selectors have to be split at combinators (space, >, +, ~) before being passed to this class.
 */
class CompoundSelector implements Component
{
    use ShortClassNameProvider;

    private const PARSER_STOP_CHARACTERS = [
        '{',
        '}',
        '\'',
        '"',
        '(',
        ')',
        '[',
        ']',
        ',',
        ' ',
        "\t",
        "\n",
        "\r",
        '>',
        '+',
        '~',
        ParserState::EOF,
        '',
    ];

    private const SELECTOR_VALIDATION_RX = '/
        ^
            (?!\s)
            (?:
                (?:
                    [a-zA-Z0-9\x{00A0}-\x{FFFF}_^$|*=~\[\]()\- \s.:#+>,]++
                    |
                    (?:\\\\.)++
                    |
                    (?:
                        ([\'"])
                        (?:
                            (?:(?!\g{-1}|\\\\).)++
                            |
                            (?:\\\\.)++
                        )*+
                        (?:\g{-1}|$)
                    )
                )++
                |
                (?:\d++%)
            )
            (?<!\s)
        $
    /ux';

    /**
     * @var non-empty-string
     */
    private $value;

    /**
     * @param non-empty-string $value
     */
    public function __construct(string $value)
    {
        $this->setValue($value);
    }

    /**
     * @param list<Comment> $comments
     *
     * @throws UnexpectedTokenException
     *
     * @internal
     */
    public static function parse(ParserState $parserState, array &$comments = []): self
    {
        $selectorParts = [];
        $stringWrapperCharacter = null;
        $functionNestingLevel = 0;
        $isWithinAttribute = false;

        while (true) {
            $selectorParts[] = $parserState->consumeUntil(
                self::PARSER_STOP_CHARACTERS,
                false,
                false,
                $comments
            );

            $nextCharacter = $parserState->peek();

            switch ($nextCharacter) {
                case '':
                    // End of input.
                    break 2;

                case '\'':
                    // Fall through intentionally.
                case '"':
                    $lastPart = \end($selectorParts);
                    $backslashCount = \strspn(\strrev($lastPart), '\\');
                    $quoteIsEscaped = ($backslashCount % 2 === 1);

                    if (!$quoteIsEscaped) {
                        if (!\is_string($stringWrapperCharacter)) {
                            $stringWrapperCharacter = $nextCharacter;
                        } elseif ($stringWrapperCharacter === $nextCharacter) {
                            $stringWrapperCharacter = null;
                        }
                    }
                    break;

                case '(':
                    if (!\is_string($stringWrapperCharacter)) {
                        ++$functionNestingLevel;
                    }
                    break;

                case ')':
                    if (!\is_string($stringWrapperCharacter)) {
                        if ($functionNestingLevel <= 0) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                ')',
                                'literal'
                            );
                        }

                        --$functionNestingLevel;
                    }
                    break;

                case '[':
                    if (!\is_string($stringWrapperCharacter)) {
                        if ($isWithinAttribute) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                '[',
                                'literal'
                            );
                        }

                        $isWithinAttribute = true;
                    }
                    break;

                case ']':
                    if (!\is_string($stringWrapperCharacter)) {
                        if (!$isWithinAttribute) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                ']',
                                'literal'
                            );
                        }

                        $isWithinAttribute = false;
                    }
                    break;

                case '{':
                    // Fall through intentionally.
                case '}':
                    if (!\is_string($stringWrapperCharacter)) {
                        break 2;
                    }
                    break;

                case ',':
                    // Fall through intentionally.
                case ' ':
                    // Fall through intentionally.
                case "\t":
                    // Fall through intentionally.
                case "\n":
                    // Fall through intentionally.
                case "\r":
                    // Fall through intentionally.
                case '>':
                    // Fall through intentionally.
                case '+':
                    // Fall through intentionally.
                case '~':
                    if (
                        !\is_string($stringWrapperCharacter)
                        && $functionNestingLevel === 0
                        && !$isWithinAttribute
                    ) {
                        break 2;
                    }
                    break;
            }

            $selectorParts[] = $parserState->consume(1);
        }

        if ($functionNestingLevel !== 0) {
            throw new UnexpectedTokenException(
                ')',
                'Unexpected selector token.',
                'custom'
            );
        }

        if (\is_string($stringWrapperCharacter)) {
            throw new UnexpectedTokenException(
                'closing quote',
                'Unexpected selector token.',
                'custom'
            );
        }

        $value = \implode('', $selectorParts);

        if ($value === '') {
            throw new UnexpectedTokenException(
                'selector',
                'Empty selector.',
                'custom'
            );
        }

        if (!self::isValid($value)) {
            throw new UnexpectedTokenException(
                'Selector component is not valid.',
                'Invalid selector component.',
                'custom'
            );
        }

        return new self($value);
    }

    /**
     * @return non-empty-string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @param non-empty-string $value
     *
     * @throws \UnexpectedValueException
     */
    public function setValue(string $value): void
    {
        if (!self::isValid($value)) {
            throw new \UnexpectedValueException(
                'The supplied value is not a valid compound selector.'
            );
        }

        $this->value = $value;
    }

    /**
     * @return int<0, max>
     */
    public function getSpecificity(): int
    {
        return SpecificityCalculator::calculate($this->value);
    }

    public function render(OutputFormat $outputFormat): string
    {
        return $this->getValue();
    }

    /**
     * @return array<string, bool|int|float|string|array<mixed>|null>
     *
     * @internal
     */
    public function getArrayRepresentation(): array
    {
        return [
            'class' => $this->getShortClassName(),
            'value' => $this->value,
        ];
    }

    private static function isValid(string $value): bool
    {
        $numberOfMatches = \preg_match(self::SELECTOR_VALIDATION_RX, $value);

        if (!\is_int($numberOfMatches)) {
            throw new \RuntimeException(
                'The selector is not valid UTF-8.',
                1787283476
            );
        }

        return $numberOfMatches === 1;
    }
}
