<?php

declare(strict_types=1);

namespace MSSTC4PHP\ValueObject\Financial\Banking\Ru;

use MSSTC4PHP\ValueObject\Financial\Exception\InvalidBankDetailException;
use MSSTC4PHP\ValueObject\Support\AbstractStringValueObject;
use Override;

/**
 * Bank identification code of the Bank of Russia (BIK, in GOST R 56042 the alias `BIC`; not an ISO 9362 BIC): nine
 * digits, format only. A BIK is a public bank code, so there is no `masked()`. {@see rkcNumber()} and
 * {@see creditInstitutionNumber()} are positional: the digits Order 515 items 3 and 4 take for the account key. They say
 * nothing about whether the BIK belongs to an RKC or a credit institution, and for a BIK outside that scheme (a Federal
 * Treasury BIK, say) they are only those digits.
 *
 * @see https://cbr.ru/development/formats/ Bank of Russia, УФЭБС 2026.09: BIC "Numeric, 9 digits" `\d{9}`
 * @see https://pravo.ppt.ru/poryadok/98817 Bank of Russia, Order 515 of 08.09.1997, items 3 and 4 (as quoted)
 * @see https://github.com/msstc4php/vo-finance/blob/main/docs/sources/FINANCE.md "Russian account number and BIK"
 */
final class Bik extends AbstractStringValueObject
{
    /** The length of every stored value; frozen for 1.x. */
    public const int MAX_LENGTH = 9;

    /**
     * BIK digits 5 and 6 with a leading zero: the number Order 515 item 3 takes for the key of an account opened in an RKC.
     *
     * @return numeric-string three digits
     */
    public function rkcNumber(): string
    {
        $number = '0' . \substr($this->value, 4, 2);
        \assert(\is_numeric($number));

        return $number;
    }

    /**
     * BIK digits 7 to 9: the number Order 515 item 4 takes for the key of an account opened in a credit institution.
     *
     * @return numeric-string three digits
     */
    public function creditInstitutionNumber(): string
    {
        $number = \substr($this->value, 6, 3);
        \assert(\is_numeric($number));

        return $number;
    }

    #[Override]
    protected function parse(string $value): string
    {
        if (\preg_match('/^\d{9}$/D', $value) !== 1) {
            throw new InvalidBankDetailException('Bik must have nine digits.');
        }

        return $value;
    }
}
