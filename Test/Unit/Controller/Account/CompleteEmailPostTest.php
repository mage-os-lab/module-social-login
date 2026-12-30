<?php
declare(strict_types=1);

namespace MageOS\SocialLogin\Test\Unit\Controller\Account;

use MageOS\SocialLogin\Controller\Account\CompleteEmailPost;
use MageOS\SocialLogin\Model\CustomerCreator;
use MageOS\SocialLogin\Model\CustomerLinker;
use MageOS\SocialLogin\Model\LoginHandler;
use MageOS\SocialLogin\Model\PendingLogin;
use MageOS\SocialLogin\Model\PendingProfileStorage;
use MageOS\SocialLogin\Model\Profile;
use MageOS\SocialLogin\Model\ProfileLoginFlow;
use MageOS\SocialLogin\Model\ProviderPool;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CompleteEmailPostTest extends TestCase
{
    private const FORM_ROUTE = 'sociallogin/account/completeemail';

    private PendingLogin $pending;
    private PendingProfileStorage&MockObject $pendingStorage;
    private CustomerRepositoryInterface&MockObject $repository;
    private CustomerCreator&MockObject $creator;
    private CustomerLinker&MockObject $linker;
    private ManagerInterface&MockObject $messageManager;
    private LoggerInterface&MockObject $logger;
    private Redirect&MockObject $redirect;
    private CompleteEmailPost $controller;

    protected function setUp(): void
    {
        $params = ['email' => 'new@x.it', 'firstname' => 'Mario', 'lastname' => 'Rossi'];
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static fn (string $key) => $params[$key] ?? null);

        $this->pending = new PendingLogin(new Profile('instagram', '555', null, false, 'mario.shop', ''), '', null);
        $this->pendingStorage = $this->createMock(PendingProfileStorage::class);
        $this->pendingStorage->method('get')->willReturnCallback(fn (): PendingLogin => $this->pending);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getWebsiteId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->repository = $this->createMock(CustomerRepositoryInterface::class);
        $this->creator = $this->createMock(CustomerCreator::class);
        $this->linker = $this->createMock(CustomerLinker::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->redirect = $this->createMock(Redirect::class);
        $this->redirect->method('setPath')->willReturnSelf();
        $this->redirect->method('setUrl')->willReturnSelf();
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($this->redirect);

        $this->controller = new CompleteEmailPost(
            $request,
            $this->pendingStorage,
            $this->repository,
            $storeManager,
            $this->creator,
            $this->linker,
            $this->createMock(AccountManagementInterface::class),
            $this->createMock(LoginHandler::class),
            $this->createMock(ProfileLoginFlow::class),
            $this->createMock(ProviderPool::class),
            $redirectFactory,
            $this->messageManager,
            $this->logger
        );
    }

    public function testEmailVerifiedByTheProviderAndUnchangedCreatesAConfirmedAccount(): void
    {
        $this->pending = new PendingLogin(new Profile('google', '7', 'new@x.it', true, 'Mario', ''), '', null);
        $this->repository->method('get')->willThrowException(new NoSuchEntityException());
        $this->creator->expects(self::once())->method('createVerified')
            ->with(new Profile('google', '7', 'new@x.it', true, 'Mario', 'Rossi'))
            ->willReturn($this->createMock(CustomerInterface::class));
        $this->creator->expects(self::never())->method('createUnverified');

        self::assertSame($this->redirect, $this->controller->execute());
    }

    public function testEmailChangedInTheFormIsNotVerified(): void
    {
        $this->pending = new PendingLogin(new Profile('google', '7', 'old@x.it', true, 'Mario', ''), '', null);
        $this->repository->method('get')->willThrowException(new NoSuchEntityException());
        $this->creator->expects(self::never())->method('createVerified');
        $this->creator->expects(self::once())->method('createUnverified')
            ->with(new Profile('google', '7', 'new@x.it', false, 'Mario', 'Rossi'))
            ->willReturn($this->createMock(CustomerInterface::class));

        self::assertSame($this->redirect, $this->controller->execute());
    }

    public function testDatabaseErrorWhileLinkingShowsGenericMessageInsteadOfErrorPage(): void
    {
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn(9);
        $this->repository->method('get')->willThrowException(new NoSuchEntityException());
        $this->creator->method('createUnverified')->willReturn($customer);
        $this->linker->method('link')->willThrowException(new \Zend_Db_Statement_Exception('Deadlock found'));

        $this->pendingStorage->expects(self::never())->method('clear');
        $this->messageManager->expects(self::once())->method('addErrorMessage')
            ->with(__('Could not complete sign-in with %1. Please try again.', 'Instagram'));
        $this->logger->expects(self::once())->method('error');
        $this->redirect->expects(self::once())->method('setPath')->with(self::FORM_ROUTE);

        self::assertSame($this->redirect, $this->controller->execute());
    }

    public function testDatabaseErrorWhileLookingUpTheEmailShowsGenericMessage(): void
    {
        $this->repository->method('get')->willThrowException(new \Zend_Db_Adapter_Exception('Connection refused'));

        $this->creator->expects(self::never())->method('createUnverified');
        $this->logger->expects(self::once())->method('error');
        $this->redirect->expects(self::once())->method('setPath')->with(self::FORM_ROUTE);

        self::assertSame($this->redirect, $this->controller->execute());
    }
}
