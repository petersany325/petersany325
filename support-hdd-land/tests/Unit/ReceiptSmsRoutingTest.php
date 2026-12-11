<?php

namespace Tests\Unit;

use App\Support\ReceiptSmsRouting;
use PHPUnit\Framework\TestCase;

class ReceiptSmsRoutingTest extends TestCase
{
    public function test_regular_and_companion_customers_keep_the_receipt_phone(): void
    {
        foreach (['حضوری', 'همراه', 'مشتری کارت آب', null, ''] as $admission) {
            $route = ReceiptSmsRouting::customerAudience($admission, '09120000001', '09121111111', true);

            $this->assertSame('09120000001', $route['phone']);
            $this->assertSame('customer', $route['audience']);
            $this->assertFalse($route['exclusive']);
        }
    }

    public function test_representative_exit_uses_only_the_logged_in_user_phone(): void
    {
        foreach (['نماینده', 'نمایندگی', ' نمايندگی '] as $admission) {
            $route = ReceiptSmsRouting::customerAudience($admission, '09120000001', '09123334455', true);

            $this->assertSame('09123334455', $route['phone']);
            $this->assertSame('representative', $route['audience']);
            $this->assertTrue($route['exclusive']);
            $this->assertNotSame('09120000001', $route['phone']);
        }
    }

    public function test_representative_exit_does_not_fall_back_to_the_customer_when_user_phone_is_missing(): void
    {
        $route = ReceiptSmsRouting::customerAudience('نمایندگی', '09120000001', null, true);

        $this->assertNull($route['phone']);
        $this->assertSame('representative', $route['audience']);
        $this->assertSame('شماره نماینده در حساب کاربر موجود نیست.', $route['missing']);
    }

    public function test_receipt_created_on_behalf_of_a_representative_stays_with_the_customer_and_is_exclusive(): void
    {
        $this->assertFalse(ReceiptSmsRouting::isExitEvent('received', 'received', false));

        $route = ReceiptSmsRouting::customerAudience('نمایندگی', '09120000001', '09123334455', false);

        $this->assertSame('09120000001', $route['phone']);
        $this->assertSame('customer', $route['audience']);
        $this->assertTrue($route['exclusive']);
    }

    public function test_non_representative_exit_is_unchanged(): void
    {
        $this->assertTrue(ReceiptSmsRouting::isExitEvent('delivered', 'delivered', false));

        $route = ReceiptSmsRouting::customerAudience('پستی', '09120000001', '09123334455', true);

        $this->assertSame('09120000001', $route['phone']);
        $this->assertFalse($route['exclusive']);
    }

    public function test_price_sms_during_exit_is_an_exit_event_only_after_delivery(): void
    {
        $this->assertFalse(ReceiptSmsRouting::isExitEvent('price_set', 'repairing', true));
        $this->assertTrue(ReceiptSmsRouting::isExitEvent('price_set', 'delivered', true));
    }

    public function test_group_exit_prefers_the_user_phone_only_for_a_representative_batch(): void
    {
        $this->assertSame(
            '09123334455',
            ReceiptSmsRouting::groupExitPhone(true, '09120000001', '09123334455')
        );
        $this->assertSame(
            '09120000001',
            ReceiptSmsRouting::groupExitPhone(true, '09120000001', '')
        );
        $this->assertSame(
            '09120000001',
            ReceiptSmsRouting::groupExitPhone(false, '09120000001', '09123334455')
        );
    }
}
