# Icon styles

The site has two icon styles. Switch with one line in `.env`, then run `php artisan config:clear`:

```
ICON_STYLE=illustrated   # solid colour icons in round badges (client request, 1 January 2027; default)
ICON_STYLE=classic       # the original thin line icons
```

Pages always use `<x-icon name="..." />`; the switch decides which set is drawn. No page needs changing.

## When the client has decided

**Keeping classic:** delete `config/icons.php`, `resources/css/icons-illustrated.css` (and its `@import` in `app.css`), `components/icon-illustrated.blade.php`, `components/icon-badge.blade.php`, `pages/partials/about-values-illustrated.blade.php` and the `@if` around it in `pages/about.blade.php`; then replace `components/icon.blade.php` with `icon-classic.blade.php`. Or simply `git revert` the commit named `K38-ICONS`.

**Keeping illustrated:** delete `components/icon-classic.blade.php`, the `@else` branches in `components/icon.blade.php` and `pages/about.blade.php`, and the `style` setting.

Illustrated shapes are from Phosphor Icons (MIT licence, © 2023 Phosphor Icons), copied into `config/icons.php`; no package was added. Icons smaller than 20px, and icons marked `nxi-plain`, take the colour of the text around them so they stay readable on buttons and dark tiles.
