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
        foreach (self::$notes as $note) {
            $html = self::wrapOnce($html, $note['chunk'], $note['open'], $note['close']);
        }
        self::reset();

        return $html;
    }

    public static function wrapOnce(string $html, string $chunk, string $open, string $close): string
    {
        if ('' === $chunk) {
            return $html;
        }

        $from = 0;
        $length = strlen($chunk);
        $openLength = strlen($open);
        while (false !== ($at = strpos($html, $chunk, $from))) {
            if ($at >= $openLength && substr($html, $at - $openLength, $openLength) === $open) {
                $from = $at + $length;
                continue;
            }

            return substr_replace($html, $open.$chunk.$close, $at, $length);
        }

        return $html;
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
