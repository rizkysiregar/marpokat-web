<?php

namespace Tests\Unit;

use App\Services\Console\ConsoleException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConsoleExceptionTest extends TestCase
{
    #[DataProvider('statuses')]
    public function test_only_a_server_that_cannot_answer_counts_as_unreachable(int $status, bool $unreachable): void
    {
        $this->assertSame($unreachable, (new ConsoleException($status, 'x', 'x'))->unreachable());
    }

    /** @return array<string, array{int, bool}> */
    public static function statuses(): array
    {
        return [
            'no answer at all' => [0, true],
            'server error' => [500, true],
            'bad gateway' => [502, true],
            'unavailable' => [503, true],
            'wrong credentials' => [401, false],
            'forbidden' => [403, false],
            'not found' => [404, false],
            'validation' => [400, false],
            'rate limited' => [429, false],
        ];
    }

    public function test_it_keeps_what_the_server_said(): void
    {
        $e = new ConsoleException(429, 'rate_limited', 'slow down', ['email' => 'bad'], 180);

        $this->assertSame(429, $e->status);
        $this->assertSame('rate_limited', $e->errorCode);
        $this->assertSame('slow down', $e->getMessage());
        $this->assertSame(['email' => 'bad'], $e->fields);
        $this->assertSame(180, $e->retryAfter);
    }
}
