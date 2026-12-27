<?php

declare(strict_types=1);

namespace PhpDb\Sql\Argument;

use PhpDb\Sql\Exception\InvalidArgumentException;
use PhpDb\Sql\ExpressionInterface;

use function array_values;
use function count;

/**
 * A qualified identifier built from two or three explicit parts: catalog, schema, and object at
 * most. No dotted-string splitting is performed.
 *
 * @api
 */
final readonly class QualifiedIdentifier implements ExpressionInterface
{
    /**
     * @var list<Identifier>
     */
    private array $parts;

    public function __construct(Identifier ...$parts)
    {
        if (count($parts) < 2 || count($parts) > 3) {
            throw InvalidArgumentException::forInvalidIdentifierPartCount(
                count: count($parts),
            );
        }

        $this->parts = array_values($parts);
    }

    /**
     * @return list<Identifier>
     */
    public function getParts(): array
    {
        return $this->parts;
    }
}
