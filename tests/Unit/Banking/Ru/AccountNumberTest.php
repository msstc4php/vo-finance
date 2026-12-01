<?php

declare(strict_types=1);

namespace MSSTC4PHP\ValueObject\Financial\Tests\Unit\Banking\Ru;

use MSSTC4PHP\ValueObject\Financial\Banking\Ru\AccountNumber;
use MSSTC4PHP\ValueObject\Financial\Banking\Ru\Bik;
use MSSTC4PHP\ValueObject\Financial\Exception\InvalidBankDetailException;
use MSSTC4PHP\ValueObject\Financial\Internal\Mask;
use MSSTC4PHP\ValueObject\Financial\Internal\RussianAccountKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AccountNumber::class)]
#[UsesClass(Bik::class)]
#[UsesClass(Mask::class)]
#[UsesClass(RussianAccountKey::class)]
final class AccountNumberTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function valid(): iterable
    {
        yield 'GOST Annex D account' => ['40702810138250123017'];
        yield 'Order 515 example 1' => ['30101810800000000746'];
        yield 'treasury account' => ['03100643000000017300'];
        yield 'failing key' => ['40702810238250123017'];
        yield 'zeros' => ['00000000000000000000'];
        foreach (['A', 'B', 'C', 'E', 'H', 'K', 'M', 'P', 'T', 'X'] as $letter) {
            yield 'letter ' . $letter => ['40702' . $letter . '10138250123017'];
        }
    }

    #[DataProvider('valid')]
    public function testItKeepsTheTwentyCharactersAsGiven(string $value): void
    {
        $account = AccountNumber::from($value);

        self::assertSame($value, (string) $account);
        self::assertSame($value, $account->jsonSerialize());
        self::assertSame(AccountNumber::MAX_LENGTH, \strlen((string) $account));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalid(): iterable
    {
        yield 'empty' => [''];
        yield 'nineteen digits' => ['4070281013825012301'];
        yield 'twenty-one digits' => ['407028101382501230170'];
        yield 'spaces of a printed grouping' => ['40702 810 1 3825 0123017'];
        yield 'hyphens' => ['40702-810-1-38250123017'];
        yield 'lowercase letter' => ['40702a10138250123017'];
        yield 'letter outside the album set' => ['40702D10138250123017'];
        yield 'letter in place 5' => ['4070A810138250123017'];
        yield 'letter in place 7' => ['407028A0138250123017'];
        yield 'trailing newline' => ["40702810138250123017\n"];
        yield 'leading space' => [' 40702810138250123017'];
        yield 'IBAN' => ['RU0204452522540702810138250123017'];
    }

    #[DataProvider('invalid')]
    public function testItRefusesOtherShapesWithoutLeakingTheInput(string $value): void
    {
        try {
            AccountNumber::from($value);
            self::fail('Expected a refusal.');
        } catch (InvalidBankDetailException $e) {
            self::assertStringContainsString('AccountNumber', $e->getMessage());
            self::assertTrue($value === '' || !\str_contains($e->getMessage(), $value));
        }

        self::assertNull(AccountNumber::tryFrom($value));
    }

    public function testTheMessageIsTheSameForEveryLength(): void
    {
        $messages = [];
        foreach (['', '1', '12345678901234567890123'] as $value) {
            try {
                AccountNumber::from($value);
            } catch (InvalidBankDetailException $e) {
                $messages[] = $e->getMessage();
            }
        }

        self::assertCount(3, $messages);
        self::assertCount(1, \array_unique($messages));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function keys(): iterable
    {
        // Bank of Russia, Order 515 of 08.09.1997, Annex examples 1 and 2 (RKC number 005).
        yield 'Order 515 example 1' => ['30101810800000000746', '049805000', true];
        yield 'Order 515 example 2' => ['40102810100000010001', '040305000', true];
        // GOST R 56042-2014 Annex D: the credit institution number 225, and the RKC number 025 for the correspondent.
        yield 'GOST account' => ['40702810138250123017', '044525225', true];
        yield 'GOST correspondent account' => ['30101810400000000225', '044525225', true];
        yield 'wrong key' => ['30101810000000000746', '049805000', false];
        yield 'right key, other bank' => ['30101810800000000746', '044525225', false];
        yield 'single treasury account passing the key' => ['40102810545370000003', '004525988', true];
    }

    #[DataProvider('keys')]
    public function testItReportsTheControlKeyAgainstTheBik(string $account, string $bik, bool $expected): void
    {
        self::assertSame($expected, AccountNumber::from($account)->hasValidKeyFor(Bik::from($bik)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function outsideTheScheme(): iterable
    {
        yield 'treasury account' => ['03100643000000017300'];
        yield 'zeros' => ['00000000000000000000'];
        yield 'letter in place 6' => ['40702A10138250123017'];
    }

    #[DataProvider('outsideTheScheme')]
    public function testItReportsNullOutsideTheSchemeOfOrder515(string $account): void
    {
        self::assertNull(AccountNumber::from($account)->hasValidKeyFor(Bik::from('044525225')));
    }

    public function testAnAccountWhoseKeyFailsIsStillAccepted(): void
    {
        self::assertFalse(AccountNumber::from('40702810238250123017')->hasValidKeyFor(Bik::from('044525225')));
    }

    public function testMaskedKeepsTheFirstTwoAndTheLastFourCharacters(): void
    {
        $masked = AccountNumber::from('40702810138250123017')->masked();

        self::assertSame('40**************3017', $masked);
        self::assertSame(20, \strlen($masked));
        self::assertSame('40**************3017', AccountNumber::from('40702A10138250123017')->masked());
    }

    public function testMaskedAgreesWithTheGostPersonalAccountMask(): void
    {
        self::assertSame(Mask::keepEnds('40702810138250123017'), AccountNumber::from('40702810138250123017')->masked());
    }

    public function testEqualityAndSerializationRoundTrip(): void
    {
        $account = AccountNumber::from('40702810138250123017');

        self::assertTrue($account->equals(AccountNumber::from('40702810138250123017')));
        self::assertFalse($account->equals(AccountNumber::from('30101810400000000225')));
        self::assertEquals($account, \unserialize(\serialize($account)));
    }
}
