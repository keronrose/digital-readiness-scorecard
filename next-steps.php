<?php
defined('ABSPATH') || exit;
$contact_url = esc_url(apply_filters('krsc_contact_url', ''));
$booking_url = esc_url(apply_filters('krsc_booking_url', ''));
?>
<?php if ($contact_url || $booking_url): ?>
<section class="krsc-help"><h3>Questions about your score?</h3>
<?php if ($contact_url): ?><p><a href="<?php echo $contact_url; ?>">Ask a question about your scorecard</a></p><?php endif; ?>
<?php if ($booking_url): ?><p><a href="<?php echo $booking_url; ?>">Book a 1-on-1 session to review your report</a></p><?php endif; ?>
</section>
<?php endif; ?>
<div class="krsc-restart"><button type="button" data-restart>Start over</button></div>
</section>
