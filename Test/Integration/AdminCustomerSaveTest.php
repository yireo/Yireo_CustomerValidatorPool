<?php declare(strict_types=1);

namespace Yireo\CustomerValidatorPool\Test\Integration;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Framework\Validator\Exception as ValidatorException;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\CustomerValidatorPool\Model\ValidationSkipState;
use Yireo\CustomerValidatorPool\Observer\AddValidatorPool;
use Yireo\CustomerValidatorPool\Validator\CustomerFirstNameLengthValidator;
use Yireo\CustomerValidatorPool\Validator\CustomerValidatorPool;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class AdminCustomerSaveTest extends TestCase
{
    private ObjectManager $objectManager;

    protected function setUp(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $this->assertInstanceOf(ObjectManager::class, $objectManager);
        $this->objectManager = $objectManager;
        $this->setMinimumLength(5);
    }

    protected function tearDown(): void
    {
        $this->setMinimumLength(1);
    }

    public function testRepositorySaveFailsWithTooShortFirstName(): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage('First name should be 5 or more characters');
        $this->getCustomerRepository()->save($this->getNewCustomer('Jan'));
    }

    public function testRepositorySaveSucceedsWithValidFirstName(): void
    {
        $customer = $this->getCustomerRepository()->save($this->getNewCustomer('Janine'));
        $this->assertNotEmpty($customer->getId());
    }

    private function setMinimumLength(int $minimumLength): void
    {
        $pool = new CustomerValidatorPool([
            'first-name-length' => new CustomerFirstNameLengthValidator($minimumLength),
        ]);

        $validationSkipState = $this->objectManager->get(ValidationSkipState::class);
        $this->assertInstanceOf(ValidationSkipState::class, $validationSkipState);

        $this->objectManager->addSharedInstance($pool, CustomerValidatorPool::class);
        $this->objectManager->addSharedInstance(
            new AddValidatorPool($pool, $validationSkipState),
            AddValidatorPool::class
        );
    }

    private function getCustomerRepository(): CustomerRepositoryInterface
    {
        $customerRepository = $this->objectManager->get(CustomerRepositoryInterface::class);
        $this->assertInstanceOf(CustomerRepositoryInterface::class, $customerRepository);

        return $customerRepository;
    }

    private function getNewCustomer(string $firstName): CustomerInterface
    {
        $customerFactory = $this->objectManager->get(CustomerInterfaceFactory::class);
        $this->assertInstanceOf(CustomerInterfaceFactory::class, $customerFactory);
        $customer = $customerFactory->create();
        $customer->setFirstname($firstName);
        $customer->setLastname('Doe');
        $customer->setEmail('validator-pool-admin-' . uniqid() . '@example.com');
        $customer->setWebsiteId(1);
        $customer->setStoreId(1);
        $customer->setGroupId(1);

        return $customer;
    }
}
