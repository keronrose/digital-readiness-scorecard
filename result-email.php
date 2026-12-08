<?php
defined('ABSPATH') || exit;

function krsc_email_scorecard($email, $r) {
    $score = $r['score'] === null ? 'Awaiting evidence' : $r['score'].'% · '.krsc_band($r['score']);
    list($rows, $categories) = krsc_score_explanation($r);
    $contact_url = esc_url(apply_filters('krsc_contact_url', ''));
    $booking_url = esc_url(apply_filters('krsc_booking_url', ''));
    $reply_to = sanitize_email(apply_filters('krsc_reply_to_email', get_option('admin_email')));
    ob_start();
    ?>
    <html><body style="margin:0;background:#f5f4ef;color:#191919;font:16px/1.5 Arial,sans-serif">
    <div style="max-width:600px;margin:0 auto;padding:28px;background:#fff">
    <p style="font-size:13px;letter-spacing:1px"><strong><?php echo esc_html(get_bloginfo('name')); ?></strong> / BUSINESS ASSESSMENT</p>
    <h1 style="line-height:1.1">Your 2027 Digital Readiness Scorecard</h1>
    <p style="font-size:24px"><strong><?php echo esc_html($score); ?></strong></p>
    <?php if ($contact_url || $booking_url): ?>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:12px 0 20px">
      <?php if ($booking_url): ?><tr><td bgcolor="#1769d2" style="background-color:#1769d2;border:2px solid #1769d2;border-radius:8px">
        <a href="<?php echo $booking_url; ?>" style="display:block;padding:13px 17px;font:bold 16px/20px Arial,sans-serif;color:#ffffff;text-decoration:none">Book a 1-on-1 report review&nbsp; ↗</a>
      </td></tr><?php endif; ?>
      <?php if ($contact_url && $booking_url): ?><tr><td height="10" style="font-size:0;line-height:0">&nbsp;</td></tr><?php endif; ?>
      <?php if ($contact_url): ?><tr><td style="border:2px solid #808080;border-radius:8px">
        <a href="<?php echo $contact_url; ?>" style="display:block;padding:13px 17px;font:bold 16px/20px Arial,sans-serif;color:#191919;text-decoration:none">Ask a question&nbsp; ↗</a>
      </td></tr><?php endif; ?>
    </table>
    <?php endif; ?>
    <p>Your answers show what you have in place and what needs attention as you prepare your business for 2027.</p>
    <?php if ($r['critical']): ?><p><strong>Confirmed critical issues:</strong> <?php echo (int)$r['critical']; ?></p><?php endif; ?>
    <h2>What explains your score?</h2>
    <p>Each scored answer earns 0–3 points. Each category percentage is its share of available points. The overall score is the average of the scored categories.</p>
    <h2>Category scores</h2>
    <table style="width:100%;border-collapse:collapse">
    <?php foreach (array_unique(array_column($r['items'],'group')) as $group): ?>
    <tr><th scope="row" style="text-align:left;padding:6px 0;border-bottom:1px solid #ddd"><?php echo esc_html($group); ?></th>
    <td style="text-align:right;border-bottom:1px solid #ddd"><?php echo isset($r['scores'][$group]) ? (int)round($r['scores'][$group]).'%' : 'Unscored'; ?></td></tr>
    <?php endforeach; ?></table>
    <p><?php echo (int)$r['unknown']; ?> answers marked for verification. Unknown answers are excluded from your score.</p>
    <?php include __DIR__.'/category-breakdown.php'; ?>
    <p><?php echo esc_html(get_bloginfo('name')); ?></p></div></body></html>
    <?php
    $headers = array('Content-Type: text/html; charset=UTF-8');
    if (is_email($reply_to)) $headers[] = 'Reply-To: '.$reply_to;
    return wp_mail($email, 'Your 2027 Digital Readiness Scorecard', ob_get_clean(), $headers);
}

add_action('krsc_retry_result_email', function($receipt) {
    global $wpdb;
    $table = krsc_table();
    $row = $wpdb->get_row($wpdb->prepare("SELECT email,payload FROM $table WHERE receipt=%s AND mode='live'", $receipt));
    if ($row) krsc_email_scorecard($row->email, json_decode($row->payload, true));
});
