<?php

declare(strict_types=1);

namespace App\View;

use App\Library;
use App\Report\NumberLink;
use InvalidArgumentException;
use PhpToken;
use UnitEnum;

/*
 * What the templates call. None of it produces HTML: these functions hand over plain values, and
 * the templates, which escape everything they print, turn them into markup.
 */

/**
 * The address of a result: one of the pages with something to look up filled in.
 *
 * It names the installed release of the library, as every address of a result does, so that
 * following it needs no redirect. It is a path, not a full address, so that it holds whatever
 * the demo is served behind.
 *
 * @param string $page The name of the route: parse, find, compare, type or region
 * @param array<string, string> $input What to fill in. Empty values are left out.
 */
function result_url(string $page, array $input): string
{
    $input = array_filter($input, static fn(string $value): bool => $value !== '');

    return route($page, $input + ['v' => Library::version()], false);
}

/**
 * PHP source code for a value, as it would be typed into a script: 'GB', null, true, 44.
 */
function php(string|int|bool|null $value): string
{
    return is_string($value) ? var_export($value, true) : strtolower(var_export($value, true));
}

/**
 * The name of a class or enum without its namespace.
 */
function short_name(string $className): string
{
    $position = strrpos($className, '\\');

    return $position === false ? $className : substr($className, $position + 1);
}

/**
 * Which kind of value the library returned, for the "value" partial among the views to show it
 * the way PHP would write it: null, bool, int, str, enum, number (a link to look one up) or list.
 */
function value_kind(mixed $value): string
{
    return match (true) {
        $value === null => 'null',
        is_bool($value) => 'bool',
        is_int($value) => 'int',
        is_string($value) => 'str',
        $value instanceof UnitEnum => 'enum',
        $value instanceof NumberLink => 'number',
        is_array($value) => 'list',
        default => throw new InvalidArgumentException('Cannot display a value of type ' . get_debug_type($value)),
    };
}

/**
 * A piece of PHP source taken apart, so that a template can tell its parts apart: what is called,
 * what is passed in, and the scaffolding in between.
 *
 * PHP's own tokenizer does the reading. To it a string is one token whatever is in the string,
 * so text typed into the demo stays in one piece, and put back together the pieces are the
 * source again, character for character.
 *
 * @return list<array{string|null, string}> Each piece with what it is, or null for punctuation
 *                                          and whitespace: var, name, call, const, str, num, lit,
 *                                          kw or comment
 */
function code_tokens(string $source): array
{
    // The tokenizer reads nothing as PHP until it has seen an opening tag
    $tokens = array_slice(PhpToken::tokenize('<?php ' . $source), 1);

    // What a name is depends on its neighbours, whitespace and comments aside
    $words = array_values(array_filter($tokens, static fn(PhpToken $token): bool => !$token->isIgnorable()));
    $position = 0;

    $pieces = [];

    foreach ($tokens as $token) {
        if ($token->isIgnorable()) {
            $kind = $token->is([T_COMMENT, T_DOC_COMMENT]) ? 'comment' : null;
        } else {
            $kind = token_kind($token, $words[$position - 1] ?? null, $words[$position + 1] ?? null);
            $position++;
        }

        $pieces[] = [$kind, $token->text];
    }

    return $pieces;
}

/**
 * What kind of thing a token is, as far as the stylesheet cares, or null for punctuation.
 *
 * @param PhpToken|null $previous The token before it, whitespace and comments aside
 * @param PhpToken|null $next The token after it, whitespace and comments aside
 */
function token_kind(PhpToken $token, ?PhpToken $previous, ?PhpToken $next): ?string
{
    if ($token->is(T_VARIABLE)) {
        return 'var';
    }

    if ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
        return 'str';
    }

    if ($token->is([T_LNUMBER, T_DNUMBER])) {
        return 'num';
    }

    if ($token->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
        if ($next !== null && $next->text === '(') {
            return 'call';
        }

        if ($previous !== null && $previous->is(T_DOUBLE_COLON)) {
            return 'const';
        }

        return in_array(strtolower($token->text), ['null', 'true', 'false'], true) ? 'lit' : 'name';
    }

    // What is left with only letters in it is a keyword: new, foreach, as
    return ctype_alpha($token->text) ? 'kw' : null;
}
