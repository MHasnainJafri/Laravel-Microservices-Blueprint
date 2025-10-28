<?php

namespace CompanyName\Microservices\Tests\Unit;

use CompanyName\Microservices\Support\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_can_create_money_from_dollars()
    {
        $money = Money::fromDollars(19.99, 'USD');
        
        $this->assertEquals(1999, $money->amount);
        $this->assertEquals('USD', $money->currency);
    }

    public function test_can_add_money()
    {
        $money1 = Money::fromDollars(10.00, 'USD');
        $money2 = Money::fromDollars(5.50, 'USD');
        
        $total = $money1->add($money2);
        
        $this->assertEquals(15.50, $total->toDollars());
    }

    public function test_can_subtract_money()
    {
        $money1 = Money::fromDollars(10.00, 'USD');
        $money2 = Money::fromDollars(3.25, 'USD');
        
        $difference = $money1->subtract($money2);
        
        $this->assertEquals(6.75, $difference->toDollars());
    }

    public function test_can_multiply_money()
    {
        $money = Money::fromDollars(10.00, 'USD');
        
        $result = $money->multiply(2.5);
        
        $this->assertEquals(25.00, $result->toDollars());
    }

    public function test_can_format_money()
    {
        $money = Money::fromDollars(19.99, 'USD');
        
        $this->assertEquals('19.99 USD', $money->format());
    }

    public function test_throws_exception_for_different_currencies()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $usd = Money::fromDollars(10.00, 'USD');
        $eur = Money::fromDollars(10.00, 'EUR');
        
        $usd->add($eur);
    }

    public function test_throws_exception_for_negative_amount()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        new Money(-100, 'USD');
    }
}
