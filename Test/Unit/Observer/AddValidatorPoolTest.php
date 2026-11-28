<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Test\Unit\Observer;

use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Customer;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Validator\Exception as ValidatorException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\CustomerValidatorPool\Model\ValidationSkipState;
use Yireo\CustomerValidatorPool\Observer\AddValidatorPool;
use Yireo\CustomerValidatorPool\Validator\CustomerValidatorInterface;
use Yireo\CustomerValidatorPool\Validator\CustomerValidatorPool;

class AddValidatorPoolTest extends TestCase
{
    public function testAllValidatorsAreCalled(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $validator1 = $this->createMock(CustomerValidatorInterface::class);
        $validator1->expects($this->once())->method('validate')->with($customer)->willReturn(true);
        $validator2 = $this->createMock(CustomerValidatorInterface::class);
        $validator2->expects($this->once())->method('validate')->with($customer)->willReturn(true);

        $observer = $this->getAddValidatorPool([$validator1, $validator2]);
        $observer->execute($this->getObserver($this->getCustomerModel($customer, false)));
    }

    public function testExceptionOfValidatorIsPropagated(): void
    {
        $exception = new ValidatorException(__('Invalid'));
        $validator1 = $this->createMock(CustomerValidatorInterface::class);
        $validator1->expects($this->once())->method('validate')->willThrowException($exception);
        $validator2 = $this->createMock(CustomerValidatorInterface::class);
        $validator2->expects($this->never())->method('validate');

        $observer = $this->getAddValidatorPool([$validator1, $validator2]);
        $customerModel = $this->getCustomerModel($this->createMock(CustomerInterface::class), false);

        $this->expectExceptionObject($exception);
        $observer->execute($this->getObserver($customerModel));
    }

    public function testEmptyPoolDoesNothing(): void
    {
        $customerModel = $this->getCustomerModel($this->createMock(CustomerInterface::class), false);

        $observer = $this->getAddValidatorPool([]);
        $observer->execute($this->getObserver($customerModel));

        $this->addToAssertionCount(1);
    }

    public function testValidatorsAreSkippedWhenIgnoreValidationFlagIsSet(): void
    {
        $validator = $this->createMock(CustomerValidatorInterface::class);
        $validator->expects($this->never())->method('validate');

        $customerModel = $this->getCustomerModel($this->createMock(CustomerInterface::class), true);
        $customerModel->expects($this->never())->method('getDataModel');

        $observer = $this->getAddValidatorPool([$validator]);
        $observer->execute($this->getObserver($customerModel));
    }

    public function testValidatorsAreSkippedWhenSkipStateIsSet(): void
    {
        $validator = $this->createMock(CustomerValidatorInterface::class);
        $validator->expects($this->never())->method('validate');

        $customerModel = $this->getCustomerModel($this->createMock(CustomerInterface::class), false);
        $customerModel->expects($this->never())->method('getDataModel');

        $validationSkipState = new ValidationSkipState();
        $validationSkipState->setSkipped(true);

        $observer = new AddValidatorPool(new CustomerValidatorPool([$validator]), $validationSkipState);
        $observer->execute($this->getObserver($customerModel));
    }

    public function testValidatorsAreSkippedWithoutCustomer(): void
    {
        $validator = $this->createMock(CustomerValidatorInterface::class);
        $validator->expects($this->never())->method('validate');

        $observer = $this->getAddValidatorPool([$validator]);
        $observer->execute($this->getObserver(null));
        $observer->execute($this->getObserver(new DataObject()));
    }

    /**
     * @param CustomerValidatorInterface[] $validators
     */
    private function getAddValidatorPool(array $validators): AddValidatorPool
    {
        return new AddValidatorPool(new CustomerValidatorPool($validators), new ValidationSkipState());
    }

    private function getCustomerModel(CustomerInterface $customer, bool $ignoreValidation): Customer&MockObject
    {
        $customerModel = $this->createMock(Customer::class);
        $customerModel->method('getData')
            ->willReturnCallback(fn ($key = '') => $key === 'ignore_validation_flag' ? $ignoreValidation : null);
        $customerModel->method('getDataModel')->willReturn($customer);

        return $customerModel;
    }

    private function getObserver(?object $customerModel): Observer
    {
        $event = new Event(['customer' => $customerModel]);

        return new Observer(['event' => $event]);
    }
}
