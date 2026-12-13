<?php

namespace QuerySpy\Support;

class SqlFingerprint
{
    public static function make(string $sql): string
    {
        // Avoid guessing about dialect-specific strings, comments or escapes.
        if (strpbrk($sql, "\\\"$#") !== false || str_contains($sql, '--') || str_contains($sql, '/*')) {
            return hash('sha256', $sql);
        }

        $shape = '';
        $length = strlen($sql);
        for ($i = 0; $i < $length;) {
            $remaining = substr($sql, $i);
            if ($sql[$i] === "'") {
                if (!preg_match("/^'(?:''|[^'])*'/s", $remaining, $match)) {
                    return hash('sha256', $sql);
                }
                $shape .= '?';
            } elseif ($sql[$i] === '`') {
                if (!preg_match('/^`(?:``|[^`])*`/', $remaining, $match)) {
                    return hash('sha256', $sql);
                }
                $shape .= $match[0];
            } elseif (preg_match('/^[a-zA-Z_][a-zA-Z_0-9]*/', $remaining, $match)) {
                $shape .= $match[0];
            } elseif (preg_match('/^(?:[0-9]+(?:\.[0-9]+)?)(?:[eE][+-]?[0-9]+)?/', $remaining, $match)) {
                $shape .= '?';
            } else {
                $match = [$sql[$i]];
                $shape .= $sql[$i];
            }
            $i += strlen($match[0]);
        }

        return hash('sha256', $shape);
    }
}
