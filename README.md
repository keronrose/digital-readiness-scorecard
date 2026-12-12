# Digital Readiness Scorecard 2.0

A WordPress assessment for digital marketing and ecommerce by Keron Rose. It explains what customers can discover, where the buying process breaks down and what the business can measure.

[Try the scorecard](https://keronrose.com/2027-digital-readiness-scorecard/) · [Download the WordPress plugin](https://github.com/keronrose/digital-readiness-scorecard/releases/latest/download/digital-readiness-scorecard.zip)

## Install

Upload digital-readiness-scorecard.zip under Plugins → Add New → Upload Plugin. Activate it, review the draft page and publish it over HTTPS. Keep the existing plugin directory when upgrading. Back up your database first. Use the generated page for [kr_readiness]. Clear page caches after updates. Use a modern browser, PHP 7.4+ and working WordPress email and scheduled tasks.

## Scoring

The eight areas are market research (15%), competitors (10%), website (15%), search and AI discovery (15%), content (10%), distribution (10%), commerce (15%) and analytics and automation (10%). Each area uses known points divided by possible known points. The weighted result needs at least 60% coverage and evidence in every area. Below 85% coverage it is provisional. Unknowns are excluded. Critical findings are separate. The bands start at 0, 20, 40, 60 and 80. These are self-reported results, not industry percentiles. Historical 2027.2 scores remain separate from 2027.3.

## Configuration and privacy

Configure krsc_quote_url, krsc_booking_url and krsc_reply_to_email filters for your site. The quote and booking links appear when their destinations exist. Email defaults to the site administrator. The quote URL may receive a service slug. Direct PDF downloads require compatible Dompdf or the supported WPO IPS namespace. Browser printing remains available independently. No PDF library is bundled.

Readiness reports is restricted to administrators. Submissions contain contact details, answers and optional consent flags. Saved drafts contain answer indexes for seven days. Anyone with the private report link can access the report for 90 days. Keep third-party tracking off private views. Configure your privacy notice, mail transport and data retention before launch. Automatic deletion is off by default. The optional CRM integration requires the separate krq_hs adapter and explicit consent. Activity counts track unique attempts per event, not unique people. Email accepted means WordPress accepted the request, not confirmed delivery.

[Verification](VERIFY.md) · [Security](SECURITY.md) · [Contributing](CONTRIBUTING.md) · GPL-2.0-or-later
