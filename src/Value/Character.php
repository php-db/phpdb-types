<?php

declare(strict_types=1);

namespace PhpDb\Sql\Value;

use Override;
use PhpDb\Sql\Type\Character as CharacterType;
use PhpDb\Sql\ValueInterface;

/**
 * A fixed-length character string value.
 *
 * @api
 */
class Character extends CharacterType implements ValueInterface
{
    public protected(set) string $value;

    public function __construct(string $value, int $length = 1, ?string $characterSet = null)
    {
        parent::__construct($length, $characterSet);
        $this->value = $value;
    }

    #[Override]
    public function getValue(): string
    {
        return $this->value;
    }
}
