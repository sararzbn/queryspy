<?php

namespace QuerySpy\Support;

use Illuminate\Support\Str;

class helpers
{
    public static function getSuggestionForQuery(string $sql): string
    {
        $tokens = self::topLevelTokens($sql);
        if ($tokens === null || !$tokens) {
            return 'No suggestions found';
        }

        $suggestions = [];
        $verb = $tokens[0];
        $isSelect = $verb === 'select';
        $from = array_search('from', $tokens, true);
        $projection = $isSelect && $from !== false ? array_slice($tokens, 1, $from - 1) : [];

        foreach ($projection as $index => $token) {
            $previous = $projection[$index - 1] ?? null;
            if ($token === '*' && ($index === 0 || in_array($previous, ['distinct', 'all', ',', '.'], true))) {
                $suggestions['select_star'] = 'Avoid SELECT * when you only need some columns; returning fewer columns can reduce transferred data.';
                break;
            }
        }

        if (!in_array('where', $tokens, true)) {
            if (in_array($verb, ['update', 'delete'], true)) {
                $suggestions['missing_where_write'] = 'This query has no WHERE clause and may affect every row. Add a WHERE clause if you intended to affect only specific rows.';
            } elseif ($isSelect && $from !== false) {
                $suggestions['missing_where_select'] = 'Consider adding a WHERE clause if you only need some rows; it can reduce the rows returned.';
            }
        }

        $hasGroupBy = self::hasSequence($tokens, ['group', 'by']);
        $hasAggregate = (bool) array_intersect($projection, ['count', 'sum', 'avg', 'min', 'max']);
        if ($isSelect && $from !== false && !in_array('limit', $tokens, true) && !in_array('fetch', $tokens, true)
            && !in_array('top', $projection, true) && !($hasAggregate && !$hasGroupBy)) {
            $suggestions['limit'] = 'Consider using LIMIT if you only need part of the result; it can reduce the number of rows returned.';
        }

        if (count(array_keys($tokens, 'join', true)) >= 2) {
            $suggestions['multiple_joins'] = 'Multiple JOINs detected; inspect the query plan and indexes to see where time is spent.';
        }
        if (self::hasSequence($tokens, ['order', 'by'])) {
            $suggestions['order_by'] = 'ORDER BY may require sorting many rows; inspect the query plan and relevant indexes.';
        }
        if (self::hasSequence($tokens, ['not', 'in'])) {
            $suggestions['not_in'] = 'NOT IN can be costly on large sets; inspect the query plan and consider NULL behavior before changing it.';
        }

        $found = count($suggestions);
        foreach ($suggestions as $rule => $message) {
            foreach (config('queryspy.suggestions.ignore.' . $rule, []) as $pattern) {
                if (Str::is(strtolower($pattern), strtolower($sql))) {
                    unset($suggestions[$rule]);
                    break;
                }
            }
        }

        if ($suggestions) {
            return implode(' | ', $suggestions);
        }

        return $found ? 'Suggestions hidden by configuration' : 'No suggestions found';
    }

    /** Return words and punctuation outside quoted values, comments and parentheses. */
    private static function topLevelTokens(string $sql): ?array
    {
        // Dollar-quoted strings and backslash escaping vary by database; do not guess.
        if (str_contains($sql, '$') || str_contains($sql, '\\') || str_contains(rtrim($sql, " \t\r\n;"), ';')) {
            return null;
        }

        $tokens = [];
        $depth = 0;
        $length = strlen($sql);
        for ($offset = 0; $offset < $length;) {
            $rest = substr($sql, $offset);
            if (preg_match('/\A(?:\s+|--[^\r\n]*|\/\*[\s\S]*?\*\/)/', $rest, $match)) {
                $offset += strlen($match[0]);
                continue;
            }
            if (str_starts_with($rest, '/*') || $rest[0] === '#') {
                return null;
            }
            if (in_array($rest[0], ["'", '"', '`'], true)) {
                $quote = preg_quote($rest[0], '/');
                if (!preg_match('/\A' . $quote . '(?:' . $quote . $quote . '|[^' . $quote . '])*' . $quote . '/s', $rest, $match)) {
                    return null;
                }
                $offset += strlen($match[0]);
                continue;
            }
            if ($rest[0] === '(') {
                $depth++;
            } elseif ($rest[0] === ')') {
                if (--$depth < 0) {
                    return null;
                }
            } elseif ($depth === 0 && preg_match('/\A[a-zA-Z_][a-zA-Z_0-9]*/', $rest, $match)) {
                $tokens[] = strtolower($match[0]);
                $offset += strlen($match[0]);
                continue;
            } elseif ($depth === 0 && str_contains('*,.', $rest[0])) {
                $tokens[] = $rest[0];
            }
            $offset++;
        }

        return $depth === 0 ? $tokens : null;
    }

    private static function hasSequence(array $tokens, array $sequence): bool
    {
        for ($i = 0; $i <= count($tokens) - count($sequence); $i++) {
            if (array_slice($tokens, $i, count($sequence)) === $sequence) {
                return true;
            }
        }

        return false;
    }
}
