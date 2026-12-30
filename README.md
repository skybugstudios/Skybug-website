# Skybug Films website and panel

The Skybug Films website, plus a private panel at `/admin` for editing it. It runs on PHP 8.1 or newer with no database, so it works on the current Hostinger plan.

## What the panel covers

| Area | What you can change |
| --- | --- |
| Pages | All headings, text and buttons on Home, Work, Services, Skybug.ai, About and Contact |
| Library | Films, featured films, team, client logos, behind-the-scenes photos, media uploads |
| SEO | Search titles and descriptions, sharing images, hiding pages, Google and Bing verification, Google Analytics, redirects, and a check that lists what to fix |
| Settings | Contact details, social links, menu, footer, people who can sign in |
| History | The last 30 versions, each of which can be restored |

## Put it live on Hostinger

1. Back up the current WordPress website, both files and database.
2. In the file manager, open the folder that **contains** `public_html`. Move everything out of the old `public_html`, including hidden files such as `.htaccess`.
3. Upload `app`, `config`, `content` and `storage` next to `public_html`, and the contents of this repository's `public_html` into it. Include the hidden files.

   ```
   app/  config/  content/  storage/     <- visitors can't reach these
   public_html/                          <- the website
   ```
4. Set PHP to 8.1 or newer and turn on "Force HTTPS".
5. Open `https://skybugfilms.com/admin`. It asks for a setup key: open `storage/setup-key.txt` in the file manager and copy it. Create your account.
6. Submit `https://skybugfilms.com/sitemap.xml` in Google Search Console.

Don't change the MX, TXT or DKIM records. They run the Zoho email.

## Updating later

Upload the new files over the old ones, but **never delete `storage/` or `public_html/uploads/`**. They hold your saved content, accounts and photos, and they aren't in this repository. Back both up now and then.

## For developers

```bash
php -S 127.0.0.1:8000 -t public_html public_html/index.php
```

- `config/schema.php` defines every editable field. The editor builds itself from it.
- `content/default.json` is the starting content. Panel edits are saved over it in `storage/content.json`.
- `app/src` holds the code and `app/views` the templates.

Tests need Composer and Node:

```bash
composer install && composer test
```

```bash
npm install && npx playwright install chromium && npm test
```

Third-party files: Urbanist (OFL), three.js r128 (MIT) and Lucide icons (ISC).
