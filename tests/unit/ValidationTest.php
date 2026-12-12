<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidationTest extends TestCase
{
    public function testBookKeyNormalizesTitleSubtitleAndAuthorPunctuation(): void
    {
        self::assertSame(
            book_key('The Hobbit: There and Back Again', 'J.R.R. Tolkien'),
            book_key('Hobbit', 'JRR Tolkien')
        );
    }

    public function testBookKeyDoesNotMergeDifferentAuthors(): void
    {
        self::assertNotSame(
            book_key('The Hobbit', 'J.R.R. Tolkien'),
            book_key('The Hobbit', 'Another Author')
        );
    }

    public function testDueDateAcceptsTheMaximumLoanPeriod(): void
    {
        $date = date('Y-m-d', strtotime('+' . MAX_LOAN_DAYS . ' days'));

        self::assertNull(validate_due_date($date));
    }

    #[DataProvider('invalidDueDates')]
    public function testDueDateRejectsInvalidAndOutOfRangeDates(string $date): void
    {
        self::assertNotNull(validate_due_date($date));
    }

    public static function invalidDueDates(): iterable
    {
        yield 'past date' => [date('Y-m-d', strtotime('-1 day'))];
        yield 'today' => [date('Y-m-d')];
        yield 'impossible calendar date' => [date('Y') . '-02-30'];
        yield 'beyond maximum loan period' => [
            date('Y-m-d', strtotime('+' . (MAX_LOAN_DAYS + 1) . ' days')),
        ];
    }

    public function testPasswordLengthBounds(): void
    {
        self::assertNull(validate_password(str_repeat('a', 8)));
        self::assertNull(validate_password(str_repeat('a', 72)));
        self::assertNotNull(validate_password(str_repeat('a', 7)));
        self::assertNotNull(validate_password(str_repeat('a', 73)));
    }

    public function testLocationMustUseAConfiguredCityAndLimitAreaLength(): void
    {
        self::assertNull(validate_location('Dhaka', 'Dhanmondi'));
        self::assertNotNull(validate_location('Atlantis', 'Area'));
        self::assertNotNull(validate_location('Dhaka', str_repeat('a', 61)));
    }
}
