<?php
defined('ABSPATH') || exit;

function krsc_score_explanation($r) {
    $benchmarks = array(
        'aud'=>'buyer research has been used to change an offer',
        'goal'=>'performance against the target is reviewed and used to adjust the work',
        'web'=>'the website runs on a domain the business owns',
        'access'=>'account recovery has been tested and access is reviewed',
        'mobile'=>'the mobile journey and its confirmation are retested after changes',
        'discoveryEvidence'=>'priority listings are monitored and rechecked after changes',
        'brand'=>'a check took place within the past 90 days',
        'keyword'=>'a check took place within the past 90 days',
        'index'=>'indexing issues are corrected and the affected pages are confirmed back in search',
        'aiAudit'=>'a check took place within the past 90 days',
        'aiEvidence'=>'weak sources were corrected and the same AI checks were repeated',
        'researchDate'=>'research took place within the past 90 days',
        'researchUse'=>'the business measured the outcome of a research-led change',
        'proof'=>'published cases include current evidence, outcomes and someone responsible for updates',
        'email'=>'the business measures responses and uses them to improve follow-up',
        'outcomes'=>'recorded customer actions are matched to actual enquiries or revenue',
        'change'=>'the business checked whether its change improved the outcome',
        'leads'=>'someone tracks both response times and enquiry outcomes',
        'retention'=>'the business measures what happens after follow-up',
        'aiFlow'=>'the review process is tested and AI decisions are revisited',
        'backup'=>'recovery is retested and documented after changes',
        'handover'=>'another authorised person has tested the handover',
        'listing'=>'listings are checked after changes and customer responses are monitored',
        'reviews'=>'recurring feedback informs changes to the service',
        'localSearch'=>'the business acted on local search gaps and checked the results again',
        'terms'=>'the clarity of prices and terms is checked across devices and markets',
        'checkout'=>'the business tests key markets and monitors transaction failures',
        'fulfil'=>'handoff failures are monitored, resolved and retested',
        'service'=>'the business reviews resolution times and recurring causes',
        'owners'=>'decision rights are checked after staff or vendor changes',
        'release'=>'rollback and post-release checks have been rehearsed',
        'vendors'=>'vendor performance, renewals and exit plans are reviewed',
    );
    $bank = krsc_bank();
    $rows = array();
    $categories = array();
    foreach ($r['items'] as $id => $item) {
        $group = $item['group'];
        if (!isset($categories[$group])) $categories[$group] = array('earned'=>0,'possible'=>0,'unknown'=>0,'ids'=>array());
        $categories[$group]['ids'][] = $id;
        if ($item['unknown']) $categories[$group]['unknown']++;
        $points = null;
        $gap = '';
        if ($item['unknown']) {
            $label = 'Unknown · excluded from score';
        } elseif ($item['status'] === 'Outside scope') {
            $label = 'Outside scope · excluded from score';
        } elseif ($bank[$id]['type'] === 'list') {
            $label = 'Context only · unscored';
        } else {
            $points = array_search($item['answer'], $bank[$id]['options'], true);
            $label = $points === false ? 'Unscored' : $points.' of 3 points';
            if ($points !== false) {
                $categories[$group]['earned'] += $points;
                $categories[$group]['possible'] += 3;
            }
            if ($points !== false && $points < 3) {
                $gap = 'Full credit means '.$benchmarks[$id].'. Your answer did not establish that.';

            }
        }
        $rows[$id] = array('label'=>$label, 'gap'=>$gap);
    }
    return array($rows, $categories);
}
