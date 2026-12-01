<?php

declare(strict_types=1);

namespace MSSTC4PHP\ValueObject\Financial\Banking\Ru;

use MSSTC4PHP\ValueObject\Contract\Maskable;
use MSSTC4PHP\ValueObject\Financial\Exception\InvalidBankDetailException;
use MSSTC4PHP\ValueObject\Financial\Internal\Mask;
use MSSTC4PHP\ValueObject\Financial\Internal\RussianAccountKey;
use MSSTC4PHP\ValueObject\Support\AbstractStringValueObject;
use Override;

/**
 * Russian bank account number: 20 characters, the digits of the УФЭБС album's `Account` type with, in the sixth place,
 * a digit or one of the capital letters `ABCEHKMPTX` (Latin: the album's XSD is Windows-1251 and holds the bytes
 * 41 42 43 45 48 4B 4D 50 54 58, so a Cyrillic look-alike is refused). Nothing else is stripped or folded. The Bank of Russia control key
 * (Order 515) is only reported by {@see hasValidKeyFor()}, never enforced: the account is accepted whatever its key,
 * and a treasury account or one with a letter has no key to check. {@see masked()} keeps the first two and the last
 * four characters, as GOST `PersonalAcc` does.
 *
 * @see https://cbr.ru/development/formats/ Bank of Russia, УФЭБС 2026.09: Account "Text, 20 characters", pattern `\d{5}[0-9ABCEHKMPTX]\d{14}`
 * @see https://pravo.ppt.ru/poryadok/98817 Bank of Russia, Order 515 of 08.09.1997 (as quoted)
 * @see https://github.com/msstc4php/vo-finance/blob/main/docs/sources/FINANCE.md "Russian account number and BIK"
 */
final class AccountNumber extends AbstractStringValueObject implements Maskable
{
    /** The length of every stored value; frozen for 1.x. */
    public const int MAX_LENGTH = 20;

    /**
     * Whether the control key is correct against the BIK of the bank where the account is opened (the RKC number or
     * the credit institution number of the BIK may serve, see Order 515 items 3 and 4); null when the account lies
     * outside the scheme of Order 515: a treasury account starting with 0, or an account with a letter, whose key
     * needs a table not reached.
     */
    public function hasValidKeyFor(Bik $bik): ?bool
    {
        if (!RussianAccountKey::isInScope($this->value)) {
            return null;
        }

        return RussianAccountKey::isValid($this->value, $bik->value);
    }

    #[Override]
    public function masked(): string
    {
        return Mask::keepEnds($this->value);
    }

    #[Override]
    protected function parse(string $value): string
    {
        if (\preg_match('/^\d{5}[0-9ABCEHKMPTX]\d{14}$/D', $value) !== 1) {
            throw new InvalidBankDetailException('AccountNumber must have 20 characters: digits, with a digit or a capital letter of the Bank of Russia album in the sixth place.');
        }

        return $value;
    }
}
