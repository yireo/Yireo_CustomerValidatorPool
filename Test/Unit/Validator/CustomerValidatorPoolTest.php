<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Test\Unit\Validator;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use stdClass;
use Yireo\CustomerValidatorPool\Validator\CustomerValidatorInterface;
use Yireo\CustomerValidatorPool\Validator\CustomerValidatorPool;

class CustomerValidatorPoolTest extends TestCase
{
    public function testValidValidatorsAreReturned(): void
    {
        $validator = $this->createMock(CustomerValidatorInterface::class);
        $pool = new CustomerValidatorPool(['foo' => $validator]);

        $this->assertSame(['foo' => $validator], $pool->getValidators());
    }

    public function testEmptyPool(): void
    {
        $this->assertSame([], (new CustomerValidatorPool())->getValidators());
    }

    public function testOrderAndKeysArePreserved(): void
    {
        $validator1 = $this->createMock(CustomerValidatorInterface::class);
        $validator2 = $this->createMock(CustomerValidatorInterface::class);
        $validator3 = $this->createMock(CustomerValidatorInterface::class);
        $pool = new CustomerValidatorPool(['zeta' => $validator1, 'alpha' => $validator2, 'mu' => $validator3]);

        $validators = $pool->getValidators();
        $this->assertSame(['zeta', 'alpha', 'mu'], array_keys($validators));
        $this->assertSame([$validator1, $validator2, $validator3], array_values($validators));
    }

    public function testInvalidValidatorThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"bar"');
        new CustomerValidatorPool(['bar' => new stdClass()]);
    }

    public function testInvalidValidatorAmongValidOnesThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"broken"');
        new CustomerValidatorPool([
            'first' => $this->createMock(CustomerValidatorInterface::class),
            'broken' => 'not-a-validator',
            'last' => $this->createMock(CustomerValidatorInterface::class),
        ]);
    }
}
