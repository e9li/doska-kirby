<?php

declare(strict_types=1);

namespace Doska\Kirby;

use Doska\Mcp\McpEndpoint;
use Doska\Mcp\ToolRunner;
use Doska\Notes\NoteEndpoint;
use Doska\Notes\NoteStore;
use Doska\Shared\Files;
use Doska\Shared\RequestMeta;
use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Http\Response;

/**
 * Kirby plugin definition. The Symfony bundle is a separate package.
 */
final class Plugin
{
    public static function definition(): array
    {
        return [
            'options' => [
                'enabled' => true,
                'allow_remote_access' => false,
                'allowed_hosts' => [],
                'dock' => 'bottom',
                'editor' => 'none',
            ],
            'hooks' => [
                // Kirby binds the closure to the app. self:: would call App.
                'route:before' => function (string $path = ''): void {
                    Plugin::before($path);
                },
                'page.render:after' => function (string $html, Page $page, string $contentType = 'html'): string {
                    return Plugin::after($html, $page, $contentType);
                },
            ],
            'components' => [
                'snippet' => function (App $kirby, string|array|null $name, array $data = [], bool $slots = false): mixed {
                    return Plugin::snippet($kirby, $name, $data, $slots);
                },
            ],
            'routes' => self::routes(),
        ];
    }

    public static function before(string $path): void
    {
        $kirby = App::instance();
        Stacks::reset();
        if (!Gate::webPage($kirby, $path)) {
            Runtime::$on = false;

            return;
        }
        Runtime::$on = true;
        Gate::disablePageCache($kirby);
    }

    public static function after(string $html, Page $page, string $contentType): string
    {
        if (!Runtime::$on || 'html' !== $contentType || '' === $html) {
            return $html;
        }

        $kirby = $page->kirby();
        $html = Stacks::apply($html);
        $html = Frames::template($kirby, $page, $html);
        $file = $page->template()->file();
        $source = is_string($file) ? Paths::relative($file, Paths::project($kirby)) : null;

        return Toolbar::inject($kirby, $html, $source, $page->id());
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function snippet(App $kirby, string|array|null $name, array $data, bool $slots): mixed
    {
        try {
            $result = self::components($kirby)['snippet']($kirby, $name, $data, $slots);
        } finally {
            if (Runtime::$on && !$slots) {
                Stacks::record($kirby, $name, $data);
            }
        }
        if (!Runtime::$on || $slots || !is_string($result)) {
            return $result;
        }

        return Frames::around($kirby, $name, $data, $result);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function routes(): array
    {
        return [
            [
                'pattern' => '_doska/toolbar.js',
                'method' => 'GET',
                'action' => function (): Response {
                    $kirby = App::instance();
                    if (!Gate::allowed($kirby)) {
                        return new Response('Not found', 'text/plain', 404);
                    }
                    $file = Files::toolbar();
                    if (!is_file($file)) {
                        return new Response('Not found', 'text/plain', 404);
                    }

                    return new Response((string) file_get_contents($file), 'application/javascript', 200, [
                        'Cache-Control' => 'no-store',
                    ]);
                },
            ],
            [
                'pattern' => '_doska/notes',
                'method' => 'GET|POST',
                'action' => function (): Response {
                    return Plugin::notes(null);
                },
            ],
            [
                'pattern' => '_doska/notes/(:any)',
                'method' => 'DELETE',
                'action' => function (string $id): Response {
                    return Plugin::notes($id);
                },
            ],
            [
                'pattern' => '_doska/mcp',
                'method' => 'POST',
                'action' => function (): Response {
                    $kirby = App::instance();
                    if (!Gate::allowed($kirby)) {
                        return new Response('Not found', 'text/plain', 404);
                    }
                    $result = McpEndpoint::handle(
                        new ToolRunner(Plugin::notesStore($kirby)),
                        Plugin::meta($kirby),
                        'On a Kirby note, mode is dev or content. Dev edits the PHP. Content edits the field named in the element stack.',
                    );

                    return Plugin::respond($result['status'], $result['body']);
                },
            ],
        ];
    }

    public static function notes(?string $id): Response
    {
        $kirby = App::instance();
        if (!Gate::allowed($kirby)) {
            return new Response('Not found', 'text/plain', 404);
        }
        $result = NoteEndpoint::handle(self::notesStore($kirby), self::meta($kirby), $id);

        return self::respond($result['status'], $result['body']);
    }

    public static function notesStore(App $kirby): NoteStore
    {
        return new NoteStore(Paths::project($kirby), 'site/cache/doska/notes.json');
    }

    public static function meta(App $kirby): RequestMeta
    {
        $header = static fn (string $key): string => is_string($_SERVER[$key] ?? null) ? $_SERVER[$key] : '';

        return new RequestMeta(
            $kirby->request()->method(),
            self::raw($kirby),
            $header('CONTENT_TYPE') ?: $header('HTTP_CONTENT_TYPE'),
            $header('HTTP_ACCEPT'),
            $header('HTTP_ORIGIN'),
            $header('HTTP_SEC_FETCH_SITE'),
            array_values(array_filter([$header('HTTP_HOST'), $header('HTTP_X_FORWARDED_HOST')])),
            allowedHosts: self::allowedHosts($kirby),
        );
    }

    /**
     * @return list<string>
     */
    public static function allowedHosts(App $kirby): array
    {
        $hosts = $kirby->option('doska.kirby.allowed_hosts', []);
        if (!is_array($hosts)) {
            return [];
        }

        $listed = [];
        foreach ($hosts as $host) {
            if (is_string($host) && '' !== trim($host)) {
                $listed[] = $host;
            }
        }

        return $listed;
    }

    public static function raw(App $kirby): string
    {
        $contents = $kirby->request()->body()->contents();
        if (is_array($contents)) {
            return json_encode($contents, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
        }

        return $contents;
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public static function respond(int $status, ?array $body): Response
    {
        if (204 === $status || 202 === $status) {
            return new Response('', 'text/plain', $status);
        }

        return new Response(
            json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'application/json',
            $status,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function components(App $kirby): array
    {
        static $components = null;

        return $components ??= require $kirby->root('kirby').'/config/components.php';
    }
}
