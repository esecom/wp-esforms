# Bilder für WordPress.org – [ESeCom] esForms

Die Dateien hier gehören ins SVN-Verzeichnis `assets/` auf WordPress.org, nicht ins Plugin-ZIP:

- `banner-1544x500.png`, `banner-772x250.png` (Englisch) und `…-de_DE.png` (Deutsch)
- `icon-128x128.png`, `icon-256x256.png`, `icon.svg`
- `screenshot-1.png` … `screenshot-5.png` – Reihenfolge wie im Abschnitt „Screenshots“ der readme.txt

Quellen in `src/`:

- `banner-en.html`, `banner-de.html`, `icon.svg`, `icon-*.html` – mit `render.sh` (Chrome headless) rendern.
  `form-card.png` ist ein Ausschnitt aus Screenshot 3.
- `shots.js` – Playwright-Skript für die Screenshots (`npm install playwright`, nutzt das installierte Chrome).
  Braucht das ddev-WordPress unter `http://localhost:32951` (WP_HOME in `wp-config.php`, mu-plugin mit
  `ESECOM_ESFORMS_SERVICE_URL=http://localhost:8123`) und esForms lokal mit `php artisan serve --port=8123`.
  Zugangsdaten kommen aus Umgebungsvariablen (`WP_USER`, `WP_PASS`, `ESF_USER`, `ESF_PASS`).
- Demo-Daten: erfundener Kunde „Sunny Side Bakery“ mit englischen Formularen (Contact us, Fresh from the oven,
  Catering request, How did we do? pausiert, Apply for a job als Entwurf).
