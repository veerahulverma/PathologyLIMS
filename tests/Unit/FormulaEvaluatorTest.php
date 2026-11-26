<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FormulaEvaluator;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FormulaEvaluatorTest extends TestCase
{
    #[TestDox('Absolute neutrophil count {WBC} * {NEUT} / 100 evaluates to 4.5 for WBC 7.5, NEUT 60')]
    public function testAbsoluteCount(): void
    {
        self::assertEqualsWithDelta(4.5, FormulaEvaluator::evaluate('{WBC} * {NEUT} / 100', ['WBC' => '7.5', 'NEUT' => '60']), 1e-9);
    }

    #[TestDox('Operator precedence, parentheses and unary minus are respected (Friedewald LDL)')]
    public function testPrecedence(): void
    {
        self::assertEqualsWithDelta(130.0, FormulaEvaluator::evaluate('{CHOL} - {HDL} - ({TG} / 5)', ['CHOL' => 200, 'HDL' => 40, 'TG' => 150]), 1e-9);
        self::assertEqualsWithDelta(-2.0, FormulaEvaluator::evaluate('-(1 + 1)', []), 1e-9);
        self::assertEqualsWithDelta(14.0, FormulaEvaluator::evaluate('2 + 3 * 4', []), 1e-9);
    }

    #[TestDox('Missing variables, non-numeric input and division by zero return null (no crash)')]
    public function testNullCases(): void
    {
        self::assertNull(FormulaEvaluator::evaluate('{A} + 1', []));
        self::assertNull(FormulaEvaluator::evaluate('{A} + 1', ['A' => 'abc']));
        self::assertNull(FormulaEvaluator::evaluate('{A} / {B}', ['A' => 1, 'B' => 0]));
    }

    #[TestDox('Code injection attempts are rejected - only arithmetic tokens are accepted')]
    public function testRejectsInjection(): void
    {
        self::assertNull(FormulaEvaluator::evaluate('system("dir")', []));
        self::assertFalse(FormulaEvaluator::isValid('phpinfo()'));
        self::assertFalse(FormulaEvaluator::isValid('{A} +'));
        self::assertFalse(FormulaEvaluator::isValid('({A}'));
        self::assertTrue(FormulaEvaluator::isValid('({TBIL} - {DBIL}) * 1'));
        self::assertSame(['TBIL', 'DBIL'], FormulaEvaluator::variables('{TBIL} - {DBIL}'));
    }
}
