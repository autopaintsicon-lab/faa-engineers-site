# FAA Engineers — marketing site

Static, dependency-free site for FAA Engineers and FAA Construction. Open any page
directly, or serve the folder:

```sh
cd site
python3 -m http.server 4180
# http://localhost:4180
```

## Pages

| Page | What it covers |
|---|---|
| `index.html` | Homepage: hero, stats, design-and-build process, services, selected projects, recent FAA Construction builds, about, why FAA, client feedback |
| `services.html` | Services overview: residential, commercial, industrial, inspections & certification — each linking to its own page |
| `residential.html` | Residential engineering: slabs (PT, Bondek, waffle, ground), steel/timber framing, house raising & restumping, retaining walls, pools; common projects; process; FAQ |
| `commercial.html` | Commercial engineering: unit developments, office & retail, childcare & education, suspended slabs, structural steel, footings & retaining; process; FAQ |
| `industrial.html` | Industrial engineering: portal frame and braced box warehouses, workshops, mezzanines, industrial slabs, extensions; process; FAQ |
| `inspections.html` | Inspections & certification: PT slab pre-pour, Bondek/suspended, waffle, ground slab & footings, timber & steel frames, retaining wall footings, pool shells; how a booking works; FAQ |
| `projects.html` | Selected structural work (6 projects) plus the recent FAA Construction builds table |
| `construction.html` | FAA Construction: what we build (house raise, slide & reposition, renovations, knockdown rebuilds, new homes, pools), process, recent builds, status |
| `about.html` | Faisal Azizi — CPEng, RPEQ, NER; previous firms and project experience; the FAA difference; the two arms (FAA Engineers + FAA Construction) |
| `contact.html` | Phone, email, service area, what to send, enquiry form |
| `privacy.html` | Plain-English privacy: what is collected, how it is used, no cookies/analytics, contact for access or deletion |
| `404.html` | Not found page with links back |
| `sitemap.xml`, `robots.txt` | Search-engine basics |

## Files

- `styles.css` — whole design system: tokens, type scale, header/nav, hero, page hero, sections, tables, FAQ, form, footer, responsive.
- `app.js` — mobile navigation, header hairline on scroll, soft reveal on scroll, enquiry form validation + mailto composition.
- `assets/fonts/` — self-hosted woff2 (Instrument Sans, Instrument Serif italic, IBM Plex Mono, Source Sans 3). No Google Fonts request at runtime.
- `assets/*.webp` — project photos, resized to 1100×825 (hero 1200×1500). Source originals are in the parent folder.
- `assets/logo.svg`, `logo-light.svg`, `favicon.svg`, `favicon-64.png`, `apple-touch-icon.png`, `og-image.jpg`.

## Standards this site keeps

- **Honest claims** — only what can be backed: 8+ years, 200+ projects, CPEng/RPEQ/NER, previous firms and named projects. No invented testimonials, awards or review counts.
- **No cookies, no analytics, no trackers.** The enquiry form composes an email in the visitor's own mail app; nothing is stored on the server. If a form backend is added later, update `privacy.html` and the note under the form at the same time.
- **The two brands are kept straight.** Engineering work is claimed for FAA Engineers; house raises, renovations and new homes are labelled *Delivered by FAA Construction*, with "structural design & certification by FAA Engineers" noted under the table.
- **Every page** has one `<h1>`, a unique title and meta description, canonical URL, Open Graph tags, breadcrumbs and the same nav/footer.
- **Accessibility** — skip link, visible focus rings, `aria-current` on the active nav item, `aria-expanded` on the mobile toggle, alt text on every image, reduced-motion support.
- **Performance** — no framework, no external requests, fonts preloaded, images lazy-loaded below the fold, CSS/JS cache-busted with `?v=`.

## Deploying

cPanel hosting on VentraIP (`s08ce.syd5.hostingplatform.net.au`, cPanel user `faaengin`, FTP
`ftp.faaengineers.com.au`). Upload the **contents** of `site/` into `public_html/` over
FTPS, replacing the old `index.html`. `.htaccess` redirects the bare domain to `www.`
(the AutoSSL certificate covers `faaengineers.com.au`, `www.` and `mail.`) and maps
`404` to `/404.html`. Canonicals use `https://www.faaengineers.com.au/`.

The contact form posts to `send-enquiry.php` (PHP 8 on the same host) which emails
`faisal@faaengineers.com.au` with the attachments (PDF, JPG, PNG, HEIC, DWG, DXF;
max 5 files / 10 MB each / 20 MB total). Sending relies on the domain's SPF record
including `spf.hostingplatform.net.au` (set 1 Jan 2027): `v=spf1 include:spf.protection.outlook.com include:spf.hostingplatform.net.au -all`.
GitHub Pages cannot run the PHP, so the form only works on the cPanel domain. Keep the old `FAA_FinalisedLogo/`, `faisal-photo.jpeg` and project JPGs
on the server until you confirm nothing links to them, then remove them.

After upload, check: `https://faaengineers.com.au/` home, `/services.html`,
`/residential.html`, `/construction.html`, `/contact.html`, and that `404` is set to
`404.html` in cPanel (Error Pages).

## Before launch — open items

1. **Registration numbers** — add RPEQ / CPEng / NER numbers to the About page and credentials block when confirmed. They lift trust more than anything else here.
2. **Testimonials** — the two home-page quotes are still attributed to "Commercial development client" and "Residential client". Replace with real names/companies or remove the section.
3. **Contact form** — currently opens the visitor's email app. If you want enquiries emailed directly without that step, point the form at a form service (Formspree/Web3Forms) or a small cPanel PHP handler, then update the privacy page.
4. **Project photos** — the six engineering photos are good. If you have the construction-page originals (Coorparoo, Kedron, Carina Heights, Logan Reserve, Yarrabilba), add them to the Recent builds section.
5. **Instagram** — do not link the accounts until they have consistent posts and follower counts; @faa_engineers currently has 7 posts / 14 followers.
