<?php

namespace CompanyName\Microservices\Tests\Unit;

use CompanyName\Microservices\Support\ValueObjects\Email;
use PHPUnit\Framework\TestCase;

class EmailTest extends TestCase
{
    public function test_can_create_valid_email()
    {
        $email = new Email('user@example.com');
        
        $this->assertEquals('user@example.com', $email->value);
    }

    public function test_can_get_domain()
    {
        $email = new Email('user@example.com');
        
        $this->assertEquals('example.com', $email->getDomain());
    }

    public function test_can_get_local_part()
    {
        $email = new Email('user@example.com');
        
        $this->assertEquals('user', $email->getLocalPart());
    }

    public function test_can_detect_gmail()
    {
        $gmail = new Email('user@gmail.com');
        $notGmail = new Email('user@example.com');
        
        $this->assertTrue($gmail->isGmail());
        $this->assertFalse($notGmail->isGmail());
    }

    public function test_can_obfuscate_email()
    {
        $email = new Email('john.doe@example.com');
        
        $obfuscated = $email->obfuscate();
        
        $this->assertEquals('j***e@example.com', $obfuscated);
    }

    public function test_throws_exception_for_invalid_email()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        new Email('invalid-email');
    }
}
