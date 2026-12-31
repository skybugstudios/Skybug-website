# Skybug Films website and panel

The Skybug Films website, plus a private panel at `/admin` for editing it. It is written in PHP. On Vercel it runs from the `Dockerfile` and saves to Postgres. On ordinary PHP hosting it saves to files and needs no database.

## What the panel covers

| Menu | What you edit there |
| --- | --- |
| Dashboard | Every section that holds photos or videos, and what each one still needs |
| Media | Showreel, films by category, Skybug.ai films, featured films, behind the scenes, team, client logos, all files |
| Page text | Headings and text on each page |
| Settings | Business details, Google and SEO, SEO check, history, account and people |

### Adding a video

Open the section, choose **Add film** and paste a link. The video shows up under the box, so you can see what visitors will see.

- **YouTube**: any link to one video, Shorts included. The video must be Public or Unlisted, with embedding allowed.
- **Google Drive**: the link to one video file. In Drive, choose Share and set General access to “Anyone with the link”. Google Drive videos can't play silently behind the showreel title, so there they only play when pressed.
- **Short clips**: upload an MP4 or WebM.
- **Vertical videos**: set Video shape to Vertical. Shorts links do this for you.

Links to other websites open in a new tab.

## Put it live on Vercel

`vercel.json` tells Vercel to build the `Dockerfile`, so no build settings are needed.

1. In the project, open **Storage**, create a **Neon** Postgres database and connect it to the **Production** environment only. Leave the prefix empty, so the variable is called `DATABASE_URL`.
2. In **Settings → Environment Variables**, add `ADMIN_EMAIL` and `ADMIN_PASSWORD` for Production. The password needs at least 10 characters. Mark it as sensitive.
3. Redeploy. New variables only reach new deployments.
4. Open `/admin` and sign in with that email and password.

The tables are created on the first visit. Good to know:

- You can change your password in the panel under **Account and people**. If you forget it, set a new `ADMIN_PASSWORD` in Vercel and redeploy.
- Vercel keeps each public page for up to 15 minutes, so most visits never start the server or the database. Visitors see a change within 15 minutes. **View website** in the panel shows it at once.
- Free limits each month: Neon gives 100 compute hours, 5 GB of reading and 1 GB of storage. Vercel gives 100 GB of traffic, 1 million requests and 4 hours of processor time. Neon stops the database when its hours or reading run out, and Vercel can pause the website.
- Uploads stop at 800 MB in total, before Neon is full. **All files** shows how much is used.
- The server runs in Singapore (`regions` in `vercel.json`), because the Neon database is there. If the database moves, change this too: a server far from its database makes the panel slow.
- Until a database is connected, the website shows its starting content and `/admin` asks for one.
- If the database can't be reached, visitors see the last copy or the starting content. The panel shows an error.
- Uploads stop at 4 MB, because Vercel refuses bigger requests. Bigger photos are shrunk in the browser. Put longer videos on YouTube or Google Drive.
- Content, accounts and photos are all in the database, so that is the only thing to back up.
- Vercel's free Hobby plan is for personal or non-commercial use only.

## Or put it live on Hostinger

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

On Vercel, push to the production branch. On Hostinger, upload the new files over the old ones, but **never delete `storage/` or `public_html/uploads/`**. They hold your saved content, accounts and photos, and they aren't in this repository. Back both up now and then.

## For developers

```bash
php -S 127.0.0.1:8000 -t public_html public_html/index.php
```

- `config/schema.php` defines every editable field. The editor builds itself from it.
- `config/panel.php` decides the menu and which fields are on which page.
- `app/src/Video.php` understands pasted video links. `app/src/Upgrade.php` updates content saved by older versions as it is read.
- `content/default.json` is the starting content. Panel edits are saved over it, in `storage/content.json` or in Postgres.
- `app/src/Platform.php` chooses between files and Postgres. `SKYBUG_HOSTED=1`, set in the `Dockerfile`, turns on Postgres.
- `app/src` holds the code and `app/views` the templates.

Tests need Composer and Node:

```bash
composer install && composer test
```

```bash
npm install && npx playwright install chromium && npm test
```

To include the database tests, point `SKYBUG_TEST_DB` at an **empty** Postgres database. The tests delete the website's tables in it. The same browser tests can run against the image:

```bash
SKYBUG_TEST_DB=postgres://user:pass@127.0.0.1/skybug_test composer test
```

```bash
docker build -t skybug .
```

```bash
SKYBUG_TEST_DB=postgres://user:pass@127.0.0.1/skybug_test SKYBUG_E2E_IMAGE=skybug node --test --test-concurrency=1 tests/e2e/*.test.js
```

Third-party files: Urbanist (OFL), three.js r128 (MIT) and Lucide icons (ISC).
