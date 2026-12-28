# cestavlakem.cz

Web Cesta vlakem. Statická stránka postavená na [Hugo](https://gohugo.io/) se vzhledem původního webu (šablona Stone od Joke De Winter, licence GPL). Běží na hostingu Webglobe. Převedeno z WordPressu v prosinci 2026, adresy článků, rubrik, štítků a obrázků zůstaly stejné.

## Struktura

- `content/posts/`: články
- `content/pages/`: stránky O webu a Booking.com
- `static/wp-content/uploads/`: obrázky
- `layouts/`: šablony stránek
- `assets/css/stone.css`, `wp-bloky.css`, `genericons.css`: původní styly z WordPressu včetně stylů obsahu článků
- `assets/css/web.css`: vlastní doplňky stylů
- `config.toml`: nastavení, menu, reklamy a měření

## Nový článek

Soubor `content/posts/muj-clanek.md`:

```markdown
---
title: "Název článku"
date: 2027-01-15
slug: "muj-clanek"
author: "Michal Berg"
category: ["Vlakem po Česku"]
cover:
  image: "/wp-content/uploads/2027/01/foto.jpg"
---

Úvod, který se ukáže na hlavní stránce.

<!--more-->

Zbytek článku.
```

Starší články jsou uložené jako původní HTML z WordPressu, nové stačí psát v Markdownu.

## Náhled v počítači

`hugo server` a otevřít http://localhost:1313. Reklamy ani měření se v náhledu nenačítají.

## Nasazení

Odeslání do větve `main` spustí `.github/workflows/deploy.yml`: Hugo web sestaví, výsledek se uloží do větve `web` a GitHub zavolá https://cestavlakem.cz/nasadit.php. Skript na serveru si hotový web stáhne sám, FTP ani hesla se nepoužívají.

Ve složce `server/` jsou kopie souborů, které se na server nahrávají ručně: `nasadit.php` a `htaccess` (na serveru `.htaccess`). Nasazení je nepřepisuje.
