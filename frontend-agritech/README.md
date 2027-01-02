# Farming-first look

The same NxTPerson website with farming in front. Technology and packaging are near the end of the home page and in
the "More" menu. Made on 2 January 2027 as an alternative; **it is not switched on** and no file outside this folder
was changed for it. Logins, orders, payments and the admin portal are the same code and the same database.

## See it next to the normal website

From the project folder, with the same settings (`.env` or `$env:` values) as the normal website:

    npx vite build --config frontend-agritech/vite.config.js
    php -S localhost:8001 -t public frontend-agritech/server.php

On Windows, double-click `start.bat` instead of the second command; it uses the practice database.
Open http://localhost:8001. The normal website stays on http://localhost:8000. Run the first command again after
changing the look of either version.

## What is inside

| File | What it does |
|---|---|
| `server.php` | Starts the website with this look |
| `config.php` | The menu |
| `views/home.blade.php` | The home page. A page placed in `views/` replaces the normal page of the same name |
| `lang/` | Texts in English, Hindi and Gujarati that differ from the normal website |
| `theme.css`, `theme.js` | Small changes to the shared pages: farming listed first, field photo behind headings |
| `vite.config.js` | Builds the style files and turns the navy blue into green |

`server.php` uses PHP's built-in server, which is for viewing only. If the client chooses this look, its four settings
move into `AppServiceProvider` before launch. If not, delete this folder and `public/build-agritech`.
