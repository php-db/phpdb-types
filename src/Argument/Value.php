<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;
use PhpDb\Sql\TypeInterface;

use function is_a;

/**
 * A bound runtime value.
 *
 * The optional type hint names a SQL type by class-string. It carries no declaration attributes
 * such as length or precision; those belong to a column or a CAST. The driver maps the type
 * class to a bind code and normalizes the PHP value.
 *
 * @api
 */
final readonly class Value implements ExpressionInterface
{
    /**
     * @var class-string<TypeInterface>|null
     */
    private ?string $type;

    /**
     * @param string|null $type class-string<TypeInterface> naming the SQL type, or null to let
     *                           the driver infer the binding from the PHP value
     */
    public function __construct(
        private mixed $value,
        ?string $type = null,
    ) {
        if (null !== $type && ! is_a($type, TypeInterface::class, allow_string: true)) {
            throw InvalidArgumentException::forInvalidTypeClass($type);
        }

        $this->type = $type;
    }

    /**
     * @return class-string<TypeInterface>|null
     */
    public function getType(): ?string
    {
        return $this->type;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }
}
