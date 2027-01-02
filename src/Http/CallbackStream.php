<?php

declare(strict_types=1);

namespace PhpMyAdmin\Http;

use Closure;
use Psr\Http\Message\StreamInterface;
use RuntimeException;

use function array_key_exists;

use const SEEK_SET;

/**
 * PSR-7 stream backed by a lazy callback executed on emission.
 */
final class CallbackStream implements StreamInterface
{
    /** @var (Closure(): string)|null */
    private Closure|null $callback;

    /** @param Closure(): string $callback */
    public function __construct(Closure $callback)
    {
        $this->callback = $callback;
    }

    public function __toString(): string
    {
        return $this->getContents();
    }

    public function close(): void
    {
        $this->callback = null;
    }

    public function detach(): null
    {
        $this->callback = null;

        return null;
    }

    public function getSize(): int|null
    {
        return null;
    }

    public function tell(): int
    {
        throw new RuntimeException('Cannot determine the position of a callback stream.');
    }

    public function eof(): bool
    {
        return $this->callback === null;
    }

    public function isSeekable(): bool
    {
        return false;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        throw new RuntimeException('Cannot seek a callback stream.');
    }

    public function rewind(): void
    {
        throw new RuntimeException('Cannot rewind a callback stream.');
    }

    public function isWritable(): bool
    {
        return false;
    }

    public function write(string $string): int
    {
        throw new RuntimeException('Cannot write to a callback stream.');
    }

    public function isReadable(): bool
    {
        return false;
    }

    public function read(int $length): string
    {
        throw new RuntimeException('Cannot read from a callback stream.');
    }

    public function getContents(): string
    {
        if ($this->callback === null) {
            return '';
        }

        $callback = $this->callback;
        $this->callback = null;

        return $callback();
    }

    public function getMetadata(string|null $key = null): mixed
    {
        $metadata = [
            'eof' => $this->eof(),
            'stream_type' => 'callback',
            'seekable' => false,
        ];

        if ($key === null) {
            return $metadata;
        }

        if (! array_key_exists($key, $metadata)) {
            return null;
        }

        return $metadata[$key];
    }
}
