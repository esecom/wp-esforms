# [ESeCom] esForms

![Banner](.wordpress-org/banner-1544x500.png)

WordPress plugin by [ES eCommerce](https://es-ecommerce.de) to embed forms from [esForms](https://forms.esecom.de):

- **Settings → esForms**: connect once (confirmation in esForms, read-only token)
- **Block „esForms Form“**: pick a form from the list, preview in the editor, in a frame or adapted to the website
- **Shortcode** `[esforms form="slug" mode="inline"]`

The counterpart in esForms is described in `docs/plan.md`, appendix WP, of the esForms repository
(`/wordpress/verbinden`, `/api/wp/v1`).

## Development

```bash
npm install
npm run build        # builds the block into build/
npm run start        # watch mode
composer install
composer lint        # PHP_CodeSniffer with WordPress Coding Standards
npm run plugin-zip   # installable ZIP
```

For a local esForms set `define( 'ESECOM_ESFORMS_SERVICE_URL', 'http://esforms.test' );` in `wp-config.php`.
The site must use https, or a development host (`localhost`, `*.test`, `*.local`).

Requires WordPress 6.5+ and PHP 8.1+.

## Support

Use the WordPress.org support forum or write to support@esecom.de.

## License

GPL-2.0-or-later © ES eCommerce
