<?php

declare(strict_types=1);

namespace Tests;

use App\Security\Honeypot;
use App\Security\RateLimiter;
use PHPUnit\Framework\TestCase;

final class SpamProtectionTest extends TestCase
{
    public function testHoneypotDetectsFilledField(): void
    {
        $this->assertFalse(Honeypot::isSpam(['name' => 'Sam']));
        $this->assertTrue(Honeypot::isSpam([Honeypot::FIELD => 'http://spam.example']));
    }

    public function testRateLimiterBlocksAfterLimit(): void
    {
        $dir = sys_get_temp_dir() . '/formbuilder-rate-' . bin2hex(random_bytes(4));
        $limiter = new RateLimiter($dir, 2, 60);

        $first = $limiter->hit('test-key');
        $second = $limiter->hit('test-key');
        $third = $limiter->hit('test-key');

        $this->assertTrue($first['allowed']);
        $this->assertTrue($second['allowed']);
        $this->assertFalse($third['allowed']);
        $this->assertSame(2, $third['limit']);

        foreach (glob($dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($dir);
    }
}
