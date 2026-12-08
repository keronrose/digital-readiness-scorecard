<?php
defined('ABSPATH') || exit;
list($rows, $categories) = krsc_score_explanation($r);
$groups = array_unique(array_column($r['items'],'group'));
$coverage = count($r['scores']).' categories scored · '.$r['unknown'].' unknown answers';
?>
<section class="krsc-result">
<div class="krsc-summary">
<div class="krsc-mast"><b><?php echo esc_html(get_bloginfo('name')); ?></b><span>Business assessment / 2027</span></div>
<div class="krsc-verdict"><div><small>Your digital readiness</small><h2><?php echo $r['score']===null?'Awaiting evidence':esc_html(krsc_band($r['score'])); ?></h2><p><?php echo esc_html($coverage); ?></p><?php if($r['critical']): ?><b class="krsc-flag"><?php echo esc_html($r['critical'].' confirmed critical '.($r['critical']===1?'issue':'issues')); ?></b><?php endif; ?></div><strong class="krsc-grade"><?php echo $r['score']===null?'—':(int)$r['score'].'<sup>%</sup>'; ?></strong></div>
<h3>What explains your score?</h3>
<p class="krsc-method">Each scored answer earns 0–3 points. Each category percentage is its share of available points. The overall score is the average of the scored categories.</p>
<h3>Category scores</h3><div class="krsc-metrics">
<?php foreach($groups as $group): $value=$r['scores'][$group]??null; ?>
<div><span><?php echo esc_html($group); ?></span><b><?php echo $value===null?'Unscored':round($value).'% · '.$categories[$group]['earned'].'/'.$categories[$group]['possible']; ?></b><?php if($value!==null): ?><progress aria-label="<?php echo esc_attr($group); ?>" max="100" value="<?php echo (int)round($value); ?>"></progress><?php endif; ?></div>
<?php endforeach; ?></div>
<p class="krsc-method">Each scored category has equal weight. Only known maturity answers count. Checklists record capabilities, and unknowns are marked for verification.</p>
</div>
<div class="krsc-exports"><button type="button" data-print="summary">Print one-page summary</button><button type="button" data-print="full">Print full report</button></div>
<details class="krsc-appendix" open><summary>What contributed to each category score</summary>
<?php include __DIR__.'/category-breakdown.php'; ?></details>
