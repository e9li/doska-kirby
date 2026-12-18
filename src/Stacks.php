<?php

declare(strict_types=1);

namespace Doska\Kirby;

use Kirby\Cms\App;

/**
 * Kirby 6 can render a snippet's HTML later, through a stack. The snippet
 * return is then empty, so the normal frame never runs. Stored stack text
 * stays untouched, because a unique push compares that raw string.
 */
final class Stacks
{
    /**
     * @var list<array{chunk: string, open: string, close: string}>
     */
    private static array $notes = [];

    /**
     * @var array<string, int>
     */
    private static array $cursors = [];

    public static function reset(): void
    {
        self::$notes = [];
        self::$cursors = [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function record(App $kirby, string|array|null $name, array $data): void
    {
        if (!class_exists(\Kirby\Template\Stack::class)) {
            return;
        }

        self::collect(self::read(), Frames::frame($kirby, $name, $data));
    }

    /**
     * @param array<string, list<string>> $stacks
     * @param array{open: string, close: string}|null $frame
     */
    public static function collect(array $stacks, ?array $frame): void
    {
        foreach (array_keys(self::$cursors) as $name) {
            $count = isset($stacks[$name]) && is_array($stacks[$name]) ? count($stacks[$name]) : 0;
            if ($count < self::$cursors[$name]) {
                self::$cursors[$name] = 0;
            }
        }

        foreach ($stacks as $name => $chunks) {
            if (!is_string($name) || !is_array($chunks)) {
                continue;
            }
            $cursor = self::$cursors[$name] ?? 0;
            if ($cursor > count($chunks)) {
                $cursor = 0;
            }
            self::$cursors[$name] = count($chunks);
            if (null === $frame) {
                continue;
            }
            foreach (array_slice($chunks, $cursor) as $chunk) {
                if (!is_string($chunk) || '' === $chunk || !str_starts_with(ltrim($chunk), '<')) {
                    continue;
                }
                self::$notes[] = [
                    'chunk' => $chunk,
                    'open' => $frame['open'],
                    'close' => $frame['close'],
                ];
            }
        }
    }

    public static function apply(string $html): string
    {
        // Locate each push in the original output. Searching the rewritten
        // HTML would match the first copy again when the next frame differs.
        $next = [];
        $matches = [];
        foreach (self::$notes as $note) {
            $chunk = $note['chunk'];
            $at = self::findUnwrapped($html, $chunk, $note['open'], $next[$chunk] ?? 0);
            if (false !== $at) {
                $matches[$at] = $note;
                $next[$chunk] = $at + strlen($chunk);
            }
        }
        self::reset();

        ksort($matches);
        $offset = 0;
        $out = '';
        foreach ($matches as $at => $note) {
            if ($at < $offset) {
                continue;
            }
            $out .= substr($html, $offset, $at - $offset).$note['open'].$note['chunk'].$note['close'];
            $offset = $at + strlen($note['chunk']);
        }

        return $out.substr($html, $offset);
    }

    public static function wrapOnce(string $html, string $chunk, string $open, string $close): string
    {
        $at = self::findUnwrapped($html, $chunk, $open, 0);

        return false === $at ? $html : substr_replace($html, $open.$chunk.$close, $at, strlen($chunk));
    }

    private static function findUnwrapped(string $html, string $chunk, string $open, int $from): int|false
    {
        if ('' === $chunk) {
            return false;
        }
        $length = strlen($chunk);
        $openLength = strlen($open);
        while (false !== ($at = strpos($html, $chunk, $from))) {
            if ($at >= $openLength && substr($html, $at - $openLength, $openLength) === $open) {
                $from = $at + $length;
                continue;
            }

            return $at;
        }

        return false;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function read(): array
    {
        $property = new \ReflectionProperty(\Kirby\Template\Stack::class, 'stacks');
        $value = $property->getValue();
        if (!is_array($value)) {
            return [];
        }

        /** @var array<string, list<string>> $value */
        return $value;
    }
}
