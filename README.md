<img src="assets/icon.svg" alt="Doska logo" width="84" height="75">

# Doska for Kirby

Dev-only toolbar for a Kirby 5 or Kirby 6 site. Point at an element, write a note, and copy a prompt that names the PHP snippet and, in content mode, the content file and block. A connected agent can also read and resolve notes through the stateless MCP endpoint.

The plugin does nothing unless Kirby's `debug` option is true. It answers only local requests unless remote access is explicitly enabled. It has no Panel UI. PHP 8.2 or newer is enough for Kirby 5. Kirby 6 itself needs PHP 8.3 or newer.

## Install

```bash
composer require --dev doska/kirby
```

`getkirby/composer-installer` puts the plugin in `site/plugins/doska`.

```php
// site/config/config.php
return [
    'debug' => true,
    'doska.kirby' => [
        'enabled' => true,
        'allow_remote_access' => false,
        'dock' => 'bottom',
        'editor' => 'none',
    ],
];
```

`editor` is `none`, `cursor`, `vscode`, `phpstorm`, or `zed`. Command-click opens the file at the line. Dev opens the PHP file under `site/`. Content opens the content file under `content/`. Changing pages keeps one prompt. A link click follows the link. Alt+Shift+I starts or stops Inspect. Position in the toolbar overrides `editor` for the current browser. Right-click lists the elements under the pointer, including the source file and line, and Open. Help shows the short steps. Select marks notes, Delete removes them, and Delete all removes every note. A snippet that only pushes HTML is framed when Kirby 6 renders that stack. The Panel preview iframe is left alone.

A Kirby page has one Dev / Content toggle on the toolbar. Dev leads the prompt with the PHP snippet. Content leads with the content file, field, block id, and block type, so a note can change a title without editing PHP. The choice is saved in the browser.

See the [canonical Doska README](https://git.e9li.com/e9li/doska) for configuration, source mapping, notes, and agent setup. Development happens in that monorepo; this package repository is generated and is read-only. The published package contains the toolbar asset and all shared PHP classes.

## License

MIT
