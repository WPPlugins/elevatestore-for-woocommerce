<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Value;

use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\UnexpectedEOFException;
use Sabberworm\CSS\Parsing\UnexpectedTokenException;

class CalcFunction extends CSSFunction
{
    private const T_OPERAND = 1;
    private const T_OPERATOR = 2;

    /**
     * @throws UnexpectedTokenException
     * @throws UnexpectedEOFException
     *
     * @internal since V8.8.0
     */
    public static function parse(ParserState $parserState, bool $ignoreCase = false): CSSFunction
    {
        $operators = ['+', '-', '*', '/'];
        $function = $parserState->parseIdentifier();

        if ($parserState->peek() !== '(') {
            throw new UnexpectedTokenException(
                'An opening parenthesis was expected.',
                'Unexpected token.',
                'custom'
            );
        } elseif ($function !== 'calc') {
            throw new UnexpectedTokenException(
                'The calc function was expected.',
                'Unexpected function name.',
                'custom'
            );
        }

        $parserState->consume('(');
        $calcRuleValueList = new CalcRuleValueList($parserState->currentLine());
        $list = new RuleValueList(',', $parserState->currentLine());
        $nestingLevel = 0;
        $lastComponentType = null;

        while (!$parserState->comes(')') || $nestingLevel > 0) {
            if ($parserState->isEnd() && $nestingLevel === 0) {
                break;
            }

            $parserState->consumeWhiteSpace();

            if ($parserState->comes('(')) {
                $nestingLevel++;
                $calcRuleValueList->addListComponent($parserState->consume(1));
                $parserState->consumeWhiteSpace();
                continue;
            } elseif ($parserState->comes(')')) {
                $nestingLevel--;
                $calcRuleValueList->addListComponent($parserState->consume(1));
                $parserState->consumeWhiteSpace();
                continue;
            }

            if ($lastComponentType !== self::T_OPERAND) {
                $value = Value::parsePrimitiveValue($parserState);
                $calcRuleValueList->addListComponent($value);
                $lastComponentType = self::T_OPERAND;
            } else {
                if (\in_array($parserState->peek(), $operators, true)) {
                    if ($parserState->comes('-') || $parserState->comes('+')) {
                        $matchResultBefore = \preg_match('/\s/', $parserState->peek(1, -1));
                        \assert(\is_int($matchResultBefore));

                        $matchResultAfter = \preg_match('/\s/', $parserState->peek(1, 1));
                        \assert(\is_int($matchResultAfter));

                        if ($matchResultBefore !== 1 || $matchResultAfter !== 1) {
                            throw new UnexpectedTokenException(
                                'Whitespace around a plus or minus operator was expected.',
                                'Invalid operator spacing.',
                                'custom'
                            );
                        }
                    }

                    $calcRuleValueList->addListComponent($parserState->consume(1));
                    $lastComponentType = self::T_OPERATOR;
                } else {
                    throw new UnexpectedTokenException(
                        'An arithmetic operator was expected between operands.',
                        'Unexpected token.',
                        'custom'
                    );
                }
            }

            $parserState->consumeWhiteSpace();
        }

        $list->addListComponent($calcRuleValueList);

        if (!$parserState->isEnd()) {
            $parserState->consume(')');
        }

        return new CalcFunction($function, $list, ',', $parserState->currentLine());
    }

    /**
     * @return array<string, bool|int|float|string|array<mixed>|null>
     *
     * @internal
     */
    public function getArrayRepresentation(): array
    {
        throw new \BadMethodCallException(
            'Getting the array representation for this CSS function is not implemented.'
        );
    }
}
