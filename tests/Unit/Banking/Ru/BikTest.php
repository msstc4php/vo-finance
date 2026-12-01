<?php

declare(strict_types=1);

namespace MSSTC4PHP\ValueObject\Financial\Tests\Unit\Banking\Ru;

use MSSTC4PHP\ValueObject\Financial\Banking\Ru\Bik;
use MSSTC4PHP\ValueObject\Financial\Exception\InvalidBankDetailException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Bik::class)]
final class BikTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function valid(): iterable
    {
        yield 'GOST Annex D' => ['044525225'];
        yield 'Order 515 example 1' => ['049805000'];
        yield 'Order 515 example 2' => ['040305000'];
        yield 'treasury' => ['004525988'];
        yield 'zeros' => ['000000000'];
    }

    #[DataProvider('valid')]
    public function testItKeepsTheNineDigits(string $value): void
    {
        $bik = Bik::from($value);

        self::assertSame($value, (string) $bik);
        self::assertSame($value, $bik->jsonSerialize());
        self::assertSame(Bik::MAX_LENGTH, \strlen((string) $bik));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalid(): iterable
    {
        yield 'empty' => [''];
        yield 'eight digits' => ['04452522'];
        yield 'ten digits' => ['0445252250'];
        yield 'letter' => ['04452522A'];
        yield 'space' => ['0445 25225'];
        yield 'trailing newline' => ["044525225\n"];
        yield 'leading space' => [' 044525225'];
        yield 'arabic-indic digits' => ['٠٤٤٥٢٥٢٢٥'];
        yield 'SWIFT BIC' => ['DEUTDEFF'];
    }

    #[DataProvider('invalid')]
    public function testItRefusesAnythingButNineAsciiDigitsWithoutLeakingTheInput(string $value): void
    {
        try {
            Bik::from($value);
            self::fail('Expected a refusal.');
        } catch (InvalidBankDetailException $e) {
            self::assertStringContainsString('Bik', $e->getMessage());
            self::assertTrue($value === '' || !\str_contains($e->getMessage(), $value));
            self::assertDoesNotMatchRegularExpression('/\d/', $e->getMessage());
        }

        self::assertNull(Bik::tryFrom($value));
    }

    public function testItDecodesTheConditionalNumbersOfOrder515(): void
    {
        // Order 515 items 3 and 4: BIK 049805000 gives the RKC number 005 (digits 5 and 6) and 000 (digits 7 to 9).
        $bik = Bik::from('049805000');
        self::assertSame('005', $bik->rkcNumber());
        self::assertSame('000', $bik->creditInstitutionNumber());

        $gost = Bik::from('044525225');
        self::assertSame('025', $gost->rkcNumber());
        self::assertSame('225', $gost->creditInstitutionNumber());
    }

    public function testEqualityAndSerializationRoundTrip(): void
    {
        $bik = Bik::from('044525225');

        self::assertTrue($bik->equals(Bik::from('044525225')));
        self::assertFalse($bik->equals(Bik::from('049805000')));
        self::assertEquals($bik, \unserialize(\serialize($bik)));
    }
}
