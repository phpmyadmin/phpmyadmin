<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Http;

use PhpMyAdmin\Http\CallbackStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(CallbackStream::class)]
final class CallbackStreamTest extends TestCase
{
    public function testLazyInvocationAndSingleExecution(): void
    {
        $counter = new class () {
            private int $invocations = 0;

            public function increment(): void
            {
                $this->invocations++;
            }

            public function count(): int
            {
                return $this->invocations;
            }
        };
        $stream = new CallbackStream(static function () use ($counter): string {
            $counter->increment();

            return 'streamed-data';
        });

        self::assertSame(0, $counter->count());
        self::assertFalse($stream->eof());
        self::assertNull($stream->getSize());
        self::assertFalse($stream->isSeekable());
        self::assertFalse($stream->isWritable());
        self::assertFalse($stream->isReadable());

        self::assertSame('streamed-data', (string) $stream);
        self::assertSame(1, $counter->count());
        self::assertTrue($stream->eof());

        // Subsequent reads return empty string and do not invoke the callback again.
        self::assertSame('', $stream->getContents());
        self::assertSame('', (string) $stream);
        self::assertSame(1, $counter->count());
    }

    public function testCloseAndDetach(): void
    {
        $state = new class () {
            public bool $invoked = false;
        };
        $stream = new CallbackStream(static function () use ($state): string {
            $state->invoked = true;

            return 'unused';
        });

        $stream->close();
        self::assertTrue($stream->eof());
        self::assertSame('', $stream->getContents());
        self::assertFalse($state->invoked);

        $stream2 = new CallbackStream(static function () use ($state): string {
            $state->invoked = true;

            return 'unused';
        });

        $stream2->detach();
        self::assertTrue($stream2->eof());
        self::assertSame('', $stream2->getContents());
        self::assertFalse($state->invoked);
    }

    public function testMetadata(): void
    {
        $stream = new CallbackStream(static fn (): string => 'ok');

        self::assertSame(
            [
                'eof' => false,
                'stream_type' => 'callback',
                'seekable' => false,
            ],
            $stream->getMetadata(),
        );
        self::assertFalse($stream->getMetadata('eof'));
        self::assertSame('callback', $stream->getMetadata('stream_type'));
        self::assertFalse($stream->getMetadata('seekable'));
        self::assertNull($stream->getMetadata('unknown'));

        $stream->getContents();
        self::assertTrue($stream->getMetadata('eof'));
    }

    public function testTellThrowsException(): void
    {
        $stream = new CallbackStream(static fn (): string => '');

        $this->expectException(RuntimeException::class);
        $stream->tell();
    }

    public function testSeekThrowsException(): void
    {
        $stream = new CallbackStream(static fn (): string => '');

        $this->expectException(RuntimeException::class);
        $stream->seek(0);
    }

    public function testRewindThrowsException(): void
    {
        $stream = new CallbackStream(static fn (): string => '');

        $this->expectException(RuntimeException::class);
        $stream->rewind();
    }

    public function testWriteThrowsException(): void
    {
        $stream = new CallbackStream(static fn (): string => '');

        $this->expectException(RuntimeException::class);
        $stream->write('data');
    }

    public function testReadThrowsException(): void
    {
        $stream = new CallbackStream(static fn (): string => '');

        $this->expectException(RuntimeException::class);
        $stream->read(10);
    }
}
