<?php

declare(strict_types=1);

namespace Doska\Kirby;

use Doska\Shared\Html;
use Kirby\Cms\App;

/**
 * Injects the toolbar into a full HTML document.
 */
final class Toolbar
{
    public static function inject(App $kirby, string $html, ?string $source, ?string $route): string
    {
        if (str_contains($html, 'id="doska-toolbar"')) {
            return $html;
        }
        $body = Html::bodyOffsets($html);
        if (null === $body) {
            return $html;
        }
        [$openAt, $closeAt] = $body;

        $dock = $kirby->option('doska.kirby.dock', 'bottom');
        if (!is_string($dock) || !in_array($dock, ['top', 'right', 'bottom', 'left'], true)) {
            $dock = 'bottom';
        }
        $editor = $kirby->option('doska.kirby.editor', 'none');
        if (!is_string($editor) || !in_array($editor, ['none', 'cursor', 'vscode', 'phpstorm', 'zed'], true)) {
            $editor = 'none';
        }
        $config = [
            'engine' => 'kirby',
            'controller' => null,
            'source' => $source,
            'route' => $route,
            'root' => Paths::project($kirby),
            'dock' => $dock,
            'editor' => $editor,
            'position' => ['bottom' => 16, 'left' => 16, 'top' => null, 'right' => null],
            'notes' => '/_doska/notes',
        ];
        $configAttr = htmlspecialchars(
            json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );

        $script = "\n".'<script type="module" id="doska-toolbar-script" src="/_doska/toolbar.js"></script>'."\n";
        $element = "\n".Html::pageMarker([
            'controller' => $config['controller'],
            'source' => $config['source'],
            'route' => $config['route'],
        ])."\n".'<doska-toolbar id="doska-toolbar" data-config="'.$configAttr.'"></doska-toolbar>'."\n";
        if (!str_contains($html, 'id="doska-toolbar-script"')) {
            $html = substr_replace($html, $script, $openAt, 0);
            $closeAt += strlen($script);
        }

        return substr_replace($html, $element, $closeAt, 0);
    }
}
