<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Safe arithmetic evaluator for calculated parameters (no eval()).
 * Grammar: numbers, {CODE} variables, + - * / ( ) and unary minus.
 * Returns null when a variable is missing/non-numeric or on division by zero.
 */
final class FormulaEvaluator
{
    public static function evaluate(string $formula, array $vars): ?float
    {
        $tokens = self::tokenize($formula);
        if ($tokens === null) {
            return null;
        }
        $rpn = self::toRpn($tokens);
        if ($rpn === null) {
            return null;
        }
        $stack = [];
        foreach ($rpn as $t) {
            if ($t['t'] === 'num') {
                $stack[] = $t['v'];
            } elseif ($t['t'] === 'var') {
                $v = $vars[$t['v']] ?? null;
                if ($v === null || $v === '' || !is_numeric($v)) {
                    return null;
                }
                $stack[] = (float) $v;
            } elseif ($t['t'] === 'neg') {
                if (!$stack) {
                    return null;
                }
                $stack[] = -array_pop($stack);
            } else {
                if (count($stack) < 2) {
                    return null;
                }
                $b = array_pop($stack);
                $a = array_pop($stack);
                switch ($t['v']) {
                    case '+': $stack[] = $a + $b; break;
                    case '-': $stack[] = $a - $b; break;
                    case '*': $stack[] = $a * $b; break;
                    case '/':
                        if (abs($b) < 1e-12) {
                            return null;
                        }
                        $stack[] = $a / $b;
                        break;
                }
            }
        }
        return count($stack) === 1 && is_finite($stack[0]) ? $stack[0] : null;
    }

    /** Variable codes referenced by a formula. */
    public static function variables(string $formula): array
    {
        preg_match_all('/\{([A-Za-z0-9_]+)\}/', $formula, $m);
        return array_values(array_unique($m[1]));
    }

    public static function isValid(string $formula): bool
    {
        $tokens = self::tokenize($formula);
        if ($tokens === null || $tokens === []) {
            return false;
        }
        $vars = array_fill_keys(self::variables($formula), 1.0);
        $rpn = self::toRpn($tokens);
        return $rpn !== null && self::evaluateRpnShape($rpn);
    }

    private static function evaluateRpnShape(array $rpn): bool
    {
        $depth = 0;
        foreach ($rpn as $t) {
            if ($t['t'] === 'num' || $t['t'] === 'var') {
                $depth++;
            } elseif ($t['t'] === 'neg') {
                if ($depth < 1) {
                    return false;
                }
            } else {
                if ($depth < 2) {
                    return false;
                }
                $depth--;
            }
        }
        return $depth === 1;
    }

    private static function tokenize(string $s): ?array
    {
        $tokens = [];
        $i = 0;
        $len = strlen($s);
        while ($i < $len) {
            $c = $s[$i];
            if (ctype_space($c)) {
                $i++;
                continue;
            }
            if (ctype_digit($c) || $c === '.') {
                $j = $i;
                while ($j < $len && (ctype_digit($s[$j]) || $s[$j] === '.')) {
                    $j++;
                }
                $num = substr($s, $i, $j - $i);
                if (!is_numeric($num)) {
                    return null;
                }
                $tokens[] = ['t' => 'num', 'v' => (float) $num];
                $i = $j;
                continue;
            }
            if ($c === '{') {
                $j = strpos($s, '}', $i);
                if ($j === false) {
                    return null;
                }
                $name = substr($s, $i + 1, $j - $i - 1);
                if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                    return null;
                }
                $tokens[] = ['t' => 'var', 'v' => $name];
                $i = $j + 1;
                continue;
            }
            if (str_contains('+-*/()', $c)) {
                $tokens[] = ['t' => $c === '(' || $c === ')' ? $c : 'op', 'v' => $c];
                $i++;
                continue;
            }
            return null;
        }
        return $tokens;
    }

    private static function toRpn(array $tokens): ?array
    {
        $out = [];
        $ops = [];
        $prec = ['+' => 1, '-' => 1, '*' => 2, '/' => 2, 'neg' => 3];
        $prev = null;
        foreach ($tokens as $t) {
            if ($t['t'] === 'num' || $t['t'] === 'var') {
                $out[] = $t;
            } elseif ($t['t'] === 'op') {
                $unary = $t['v'] === '-' && ($prev === null || $prev['t'] === 'op' || $prev['t'] === '(');
                if ($unary) {
                    $ops[] = ['t' => 'neg', 'v' => 'neg'];
                } else {
                    while ($ops) {
                        $top = end($ops);
                        if ($top['t'] === '(' || $prec[$top['v']] < $prec[$t['v']]) {
                            break;
                        }
                        $out[] = array_pop($ops);
                    }
                    $ops[] = $t;
                }
            } elseif ($t['t'] === '(') {
                $ops[] = $t;
            } elseif ($t['t'] === ')') {
                $found = false;
                while ($ops) {
                    $top = array_pop($ops);
                    if ($top['t'] === '(') {
                        $found = true;
                        break;
                    }
                    $out[] = $top;
                }
                if (!$found) {
                    return null;
                }
            }
            $prev = $t;
        }
        while ($ops) {
            $top = array_pop($ops);
            if ($top['t'] === '(') {
                return null;
            }
            $out[] = $top;
        }
        return $out;
    }
}
