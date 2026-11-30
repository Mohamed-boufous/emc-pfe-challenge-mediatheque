<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\Isbn;
use PHPUnit\Framework\TestCase;

final class IsbnTest extends TestCase
{
    public function testValidIsbnTenAndThirteenHaveTheSameCanonicalValue(): void
    {
        self::assertSame('9780140328721', Isbn::normalize('0-140-32872-6'));
        self::assertSame('9780140328721', Isbn::normalize('978 0 140 32872 1'));
        self::assertSame('9780804429573', Isbn::normalize('0-8044-2957-x'));
    }

    public function testInvalidChecksumsAndNonIsbnPrefixesAreRejected(): void
    {
        self::assertNull(Isbn::normalize('9780140328720'));
        self::assertNull(Isbn::normalize('978ABCD'));
        self::assertNull(Isbn::normalize('4006381333931'));
    }
}
