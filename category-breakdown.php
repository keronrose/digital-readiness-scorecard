<?php defined('ABSPATH') || exit; ?>
<?php foreach ($categories as $group=>$category): ?>
<section style="margin:20px 0"><h3><?php echo esc_html($group.' · '.(isset($r['scores'][$group]) ? round($r['scores'][$group]).'%' : 'Unscored')); ?></h3>
<p><?php if ($category['possible']): ?>You earned <strong><?php echo (int)$category['earned'].' of '.(int)$category['possible']; ?> points</strong> in this category.<?php else: ?>There were no scored answers in this category.<?php endif; ?>
<?php if ($category['unknown']): ?><?php echo (int)$category['unknown']; ?> <?php echo $category['unknown']===1?'answer was':'answers were'; ?> unknown and excluded.<?php endif; ?></p>
<?php foreach ($category['ids'] as $id): $item=$r['items'][$id]; ?>
<article style="border-top:1px solid #d3d1c7;padding:9px 0"><small><?php echo esc_html($rows[$id]['label']); ?></small>
<h4 style="margin:3px 0"><?php echo esc_html($item['question']); ?></h4><p style="margin:3px 0">You selected “<?php echo esc_html($item['answer']); ?>”.</p>
<?php if ($item['status']==='Critical'): ?><p><strong>This answer reports a confirmed failure.</strong></p><?php endif; ?>
<?php if ($rows[$id]['gap']): ?><p style="margin:3px 0"><?php echo esc_html($rows[$id]['gap']); ?></p><?php endif; ?>
</article><?php endforeach; ?></section><?php endforeach; ?>
