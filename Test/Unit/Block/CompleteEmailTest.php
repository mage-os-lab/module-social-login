<?php
declare(strict_types=1);

namespace MageOS\SocialLogin\Test\Unit\Block;

use MageOS\SocialLogin\Block\CompleteEmail;
use MageOS\SocialLogin\Model\PendingProfileStorage;
use MageOS\SocialLogin\Model\Profile;
use MageOS\SocialLogin\Model\ProviderPool;
use MageOS\SocialLogin\Test\Unit\Fake\InMemorySessionBag;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\View\Element\Template\Context;
use PHPUnit\Framework\TestCase;

class CompleteEmailTest extends TestCase
{
    private PendingProfileStorage $storage;
    private CompleteEmail $block;

    protected function setUp(): void
    {
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturn(1_000_000);
        $this->storage = new PendingProfileStorage(new InMemorySessionBag(), $dateTime);
        $this->block = new CompleteEmail($this->createStub(Context::class), $this->storage, new ProviderPool());
    }

    public function testVerifiedEmailWithBothNamesMeansTheDetailsWereRefused(): void
    {
        $this->storage->save(new Profile('google', '123', 'mario@gmail.com', true, 'Mario', 'Rossi (He/Him)'), '');

        self::assertTrue($this->block->hasRefusedDetails());
    }

    public function testMissingNameIsNotARefusal(): void
    {
        $this->storage->save(new Profile('google', '123', 'mario@gmail.com', true, 'Mario', ''), '');

        self::assertFalse($this->block->hasRefusedDetails());
    }

    public function testEmailNotVerifiedIsNotARefusal(): void
    {
        $this->storage->save(new Profile('facebook', '123', 'mario@gmail.com', false, 'Mario', 'Rossi'), '');

        self::assertFalse($this->block->hasRefusedDetails());
    }

    public function testMissingEmailIsNotARefusal(): void
    {
        $this->storage->save(new Profile('instagram', '555', null, false, 'Mario', 'Rossi'), '');

        self::assertFalse($this->block->hasRefusedDetails());
    }

    public function testNothingPendingIsNotARefusal(): void
    {
        self::assertFalse($this->block->hasRefusedDetails());
    }
}
