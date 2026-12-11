![Keron Rose – Readiness Scorecard](cover.svg)

# Digital Readiness Scorecard

A free, self-hosted WordPress assessment by [Keron Rose](https://keronrose.com/). It helps business owners understand where their website, search and AI visibility, customer journey, and operations stand.

[Download the installable WordPress ZIP](https://github.com/keronrose/digital-readiness-scorecard/raw/refs/heads/main/digital-readiness-scorecard.zip) · [Try the assessment](https://keronrose.com/2027-digital-readiness-scorecard/)

![The original assessment on KeronRose.com](screenshot.jpg)

[Staging checklist](VERIFY.md) · [Report a vulnerability](SECURITY.md) · [Contribute](CONTRIBUTING.md) · [Website case study](https://github.com/keronrose/keronrose-website)

## Installation

1. Download **digital-readiness-scorecard.zip** from the link above.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**. Upload the ZIP and activate it.
3. Open the draft **2027 Digital Readiness Scorecard** under **Pages**. Preview it while signed in, then publish it when ready. Keep the `[kr_readiness]` shortcode on that page.
4. Open **Readiness reports** in the admin menu to view results. Draft preview submissions appear under **Draft tests**.

Use PHP 7.4 or later, HTTPS and a modern browser with JavaScript. The plugin uses WordPress mail for results. Verify delivery after publishing with an address you control.

## What it includes

- Questions that adapt to the respondent’s business and customer journey
- Category scores with an explanation of the points and gaps
- Printable reports and automatic result emails
- An administrator dashboard with aggregate and individual results

## Branding and follow-up links

The plugin uses your WordPress site name for branding. Replies default to the **Administration Email Address** under **Settings → General**. The optional contact and booking links appear once configured. Add these filters to a site-specific plugin and use your own destinations.

```php
add_filter('krsc_contact_url', function () {
    return home_url('/contact/');
});
add_filter('krsc_booking_url', function () {
    return home_url('/book/');
});
add_filter('krsc_reply_to_email', function () {
    return 'hello@example.com';
});
```

## Submission data

Names, emails, optional company names and answers are stored in your WordPress database. In-progress answers and contact fields are held in the browser’s session storage. Review your privacy notice, data retention and mail setup before collecting responses. Deactivating or deleting the plugin through WordPress leaves the submission table intact.

## License

[GPL-2.0-or-later](./LICENSE).
