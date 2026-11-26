<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ReferenceRangeService as R;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ReferenceRangeTest extends TestCase
{
    private function ranges(): array
    {
        $row = fn ($id, $g, $min, $max, $amin = null, $amax = null) => ['id' => $id, 'gender' => $g, 'age_min_days' => $amin, 'age_max_days' => $amax,
            'min_value' => $min, 'max_value' => $max, 'critical_min' => null, 'critical_max' => null, 'normal_text' => null, 'display_text' => null, 'sort_order' => $id];
        return [
            $row(1, 'any', 11.5, 15.5, 0, R::toDays(12, 'years')),
            $row(2, 'male', 13.0, 17.0, R::toDays(12, 'years'), null),
            $row(3, 'female', 12.0, 15.0, R::toDays(12, 'years'), null),
            $row(4, 'any', 12.0, 17.0),
        ];
    }

    #[TestDox('Gender-specific range is selected for an adult male (13.0-17.0) and female (12.0-15.0)')]
    public function testGenderSpecific(): void
    {
        $adult = R::toDays(35, 'years');
        self::assertSame(2, R::pick($this->ranges(), 'male', $adult)['id']);
        self::assertSame(3, R::pick($this->ranges(), 'female', $adult)['id']);
    }

    #[TestDox('Age-specific paediatric range (0-12 years) is selected for a 6-year-old of any gender')]
    public function testAgeSpecific(): void
    {
        self::assertSame(1, R::pick($this->ranges(), 'male', R::toDays(6, 'years'))['id']);
    }

    #[TestDox('Gender "other" falls back to the generic "any" range')]
    public function testFallback(): void
    {
        self::assertSame(4, R::pick($this->ranges(), 'other', R::toDays(40, 'years'))['id']);
    }

    #[TestDox('Numeric flags: L, H, critical LL / HH; qualitative mismatch flagged A')]
    public function testFlags(): void
    {
        $r = ['min_value' => 13, 'max_value' => 17, 'critical_min' => 7, 'critical_max' => 20];
        self::assertSame('L', R::flag('numeric', '12.9', $r));
        self::assertSame('H', R::flag('numeric', '17.1', $r));
        self::assertNull(R::flag('numeric', '15', $r));
        self::assertSame('LL', R::flag('numeric', '6.5', $r));
        self::assertSame('HH', R::flag('numeric', '21', $r));
        self::assertSame('A', R::flag('posneg', 'Reactive', ['normal_text' => 'Non-Reactive']));
        self::assertNull(R::flag('posneg', 'non-reactive', ['normal_text' => 'Non-Reactive']));
        self::assertNull(R::flag('numeric', '', $r));
    }

    #[TestDox('Display text uses configured precision, "< max", "> min" or custom text')]
    public function testDisplayText(): void
    {
        self::assertSame('13.0 - 17.0', R::displayText(['min_value' => '13.0000', 'max_value' => '17.0000'], 1));
        self::assertSame('150 - 410', R::displayText(['min_value' => '150', 'max_value' => '410'], 0));
        self::assertSame('< 200', R::displayText(['min_value' => null, 'max_value' => '200'], 0));
        self::assertSame('> 40', R::displayText(['min_value' => '40', 'max_value' => null], 0));
        self::assertSame('Desirable < 200', R::displayText(['display_text' => 'Desirable < 200', 'min_value' => null, 'max_value' => 200], 0));
    }
}
