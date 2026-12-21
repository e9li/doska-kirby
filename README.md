<img src="assets/icon.svg" alt="Doska logo" width="75" height="75">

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
        'allowed_hosts' => [],
        'dock' => 'bottom',
        'editor' => 'none',
    ],
];
```

`editor` is `none`, `cursor`, `vscode`, `phpstorm`, or `zed`. **Settings** overrides the dock and editor for the current browser. `allowed_hosts` is empty by default, so an address such as `http://127.0.0.1:3000` keeps working. Set it to names such as `app.test` or `127.0.0.1` to answer only for those hosts and their subdomains. The package includes the bundled script, so your site needs no JavaScript build step. The toolbar skips the Panel preview iframe.

## Using the toolbar

Choose **Inspect** (Alt+Shift+I), select an element, describe the change, and click **Copy prompt**. Paste the prompt into your coding assistant. Copy uses only the clipboard.

- **Selecting:** With **Inspect** on, click a link to select it. Right-click to choose a parent element.
- **Across pages:** Turn **Inspect** off, follow a link within the same site and tab, then turn **Inspect** back on. You can continue at the end of your draft. Line breaks and each selection's original page are preserved.
- **Dialogs, popovers, and menus:** Open the overlay first, then click **Inspect**. For a hover menu, press Alt+Shift+I without moving the pointer. Select elements, click the prompt to type, and press Escape to return focus to the previous control.
- **Dev / Content:** Dev points to the PHP snippet under `site/`. Content points to the content file under `content/` and includes the field, block ID, and block type when available. Each selection keeps its own mode. The browser remembers your last choice.
- **Opening files:** With an editor selected, Command-click (Ctrl-click) or choose **Open** from the right-click list. On Kirby 6, even identical entries pushed onto a stack by different snippets keep their own source frames.
- **Optional notes:** **Add** saves a note to `site/cache/doska/notes.json` for a connected agent. **Notes** shows replies and numbered element references. Use **Select** and **Delete** to remove specific notes or **Delete all** to clear the list. If a draft exceeds 20 elements or 8,000 characters including reference markers, use **Copy prompt** to keep the whole draft.

See the [canonical Doska README](https://git.e9li.com/e9li/doska) for configuration, source mapping, notes, and agent setup. Development happens in that monorepo; this package repository is generated and is read-only. The published package contains the toolbar asset and all shared PHP classes.

## License

MIT
