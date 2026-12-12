# Release checks

Use a staging WordPress site. Run php -l for every PHP file and node --check form.js. Run wp eval-file verify-scorecard.php with the plugin enabled. The script uses synthetic answers and does not submit them.

Open the assessment as an administrator with ?ds_test=1. Check preview wording before submitting. Verify review and edit, keyboard navigation, save and resume, narrow screens, print, PDF if enabled, links and restart. Check zero, partial, unknown and maximum scores. Confirm that previews do not generate mail or CRM requests. On staging use a mail catcher for delivery tests and verify duplicate protection, expiry and version separation before launch.
