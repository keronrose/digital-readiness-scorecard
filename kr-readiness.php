<?php
/**
 * Plugin Name: Digital Readiness Scorecard
 * Description: The 2027 digital readiness assessment and private reporting dashboard.
 * Version: 1.2.11
 * Requires PHP: 7.4
 * Author: Keron Rose
 * Author URI: https://keronrose.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/bank.php';
require_once __DIR__.'/score-explanation.php';
require_once __DIR__.'/result-email.php';
const KRSC_VERSION='2027.2';
function krsc_table(){ global $wpdb; return $wpdb->prefix.'krsc_assessments'; }
register_activation_hook(__FILE__,function(){
    global $wpdb;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $table=krsc_table(); $charset=$wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint unsigned NOT NULL AUTO_INCREMENT,
        receipt char(36) NOT NULL,
        created datetime NOT NULL,
        version varchar(24) NOT NULL,
        mode varchar(8) NOT NULL DEFAULT 'live',
        name varchar(160) NOT NULL,
        email varchar(254) NOT NULL,
        company varchar(200) NOT NULL DEFAULT '',
        score tinyint unsigned NOT NULL,
        critical tinyint unsigned NOT NULL,
        help_choice varchar(12) NOT NULL DEFAULT '',
        payload longtext NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY receipt (receipt)
    ) $charset;");
    $page=absint(get_option('krsc_draft_id'));
    if($page && get_post($page)) return;
    $title='2027 Digital Readiness Scorecard';
    $desc='Assess your website, search and AI visibility, content, payments and analytics. Get a category breakdown and understand what shaped your score.';
    $page=wp_insert_post(array('post_type'=>'page','post_title'=>$title,'post_name'=>'2027-digital-readiness-scorecard','post_status'=>'draft','post_excerpt'=>$desc,'post_content'=>'<!-- wp:paragraph --><p>Use the 2027 Digital Readiness Scorecard to check how customers find your business, how easily they can buy or book, and what your data tells you to improve.</p><!-- /wp:paragraph -->'."\n".'<!-- wp:shortcode -->[kr_readiness]<!-- /wp:shortcode -->'),true);
    if(is_wp_error($page)) return;
    update_option('krsc_draft_id',$page,false);
    $meta=array('focuskw'=>'2027 digital readiness scorecard','title'=>$title.' | '.get_bloginfo('name'),'metadesc'=>$desc,'opengraph-title'=>$title.' | '.get_bloginfo('name'),'opengraph-description'=>$desc,'twitter-title'=>$title.' | '.get_bloginfo('name'),'twitter-description'=>$desc);
    foreach($meta as $key=>$val) update_post_meta($page,'_yoast_wpseo_'.$key,$val);

});
function krsc_path($answers){
    $branches=array('profile','core');
    if(isset($answers['local']) && (int)$answers['local'][0]<3) $branches[]='local';
    if(isset($answers['goals']) && array_intersect(array(1,2,3),$answers['goals'])) $branches[]='commerce';
    if(isset($answers['size']) && (int)$answers['size'][0]===2) $branches[]='enterprise';
    return array_filter(krsc_bank(),function($q)use($branches){return in_array($q['branch'],$branches,true);});
}
function krsc_evaluate($raw){
    $answers=array(); $cats=array(); $items=array(); $critical=0; $unknown=0;
    foreach(krsc_bank() as $id=>$q){
        if($q['branch']!=='profile' && !isset(krsc_path($answers)[$id])) continue;
        $v=$raw[$id]??null;
        if(!is_array($v)||!$v) return new WP_Error('invalid','Please answer: '.$q['label']);
        foreach($v as $n) if(!is_scalar($n)||!ctype_digit((string)$n)||!isset($q['options'][(int)$n])) return new WP_Error('invalid','Please revisit: '.$q['label']);
        $v=array_values(array_unique(array_map('intval',$v))); sort($v);
        $multi=in_array($q['type'],array('multi','list'),true);
        $selected=array_map(function($i)use($q){return $q['options'][$i];},$v);
        $exclusive=array('None of these','I don’t know','We use none of these platforms','We assessed AI and chose to defer use','Our service requires no payment');
        if(count($v)>1 && (!$multi||array_intersect($selected,$exclusive))) return new WP_Error('invalid','Choose a consistent answer: '.$q['label']);
        $answers[$id]=$v;
        if($q['branch']==='profile') continue;
        $unknownAnswer=in_array('I don’t know',$selected,true);
        $na=(bool)array_intersect($selected,array('We use none of these platforms','Our service requires no payment','We assessed AI and chose to defer use'));
        $isCritical=in_array($id,array('checkout','access','mobile'),true)&&$v[0]===0;
        $verify=$unknownAnswer||($id==='checkout'&&$v[0]===1)||($id==='mobile'&&$v[0]===1);
        $points=$unknownAnswer?0:($q['type']==='list'?(in_array('None of these',$selected,true)?0:1):$v[0]);
        $max=$q['type']==='list'?1:3;
        if(!$na && !$unknownAnswer && $q['type']!=='list'){
            $g=$q['group']; if(!isset($cats[$g])) $cats[$g]=array(0,0);
            $cats[$g][0]+=$points; $cats[$g][1]+=$max;
        }
        if($isCritical) $critical++;
        if($unknownAnswer) $unknown++;
        $status=$na?'Outside scope':($isCritical?'Critical':($verify?'Verify now':($points===0?'High priority':($points<$max?'Opportunity':'In place'))));
        $items[$id]=array('unknown'=>$unknownAnswer,'group'=>$q['group'],'question'=>$q['label'],'answer'=>implode(', ',$selected),'status'=>$status,'action'=>$q['action']);
    }
    $scores=array_map(function($p){return 100*$p[0]/$p[1];},$cats);
    $score=$scores?(int)round(array_sum($scores)/count($scores)):null;
    $rank=array('Critical'=>0,'Verify now'=>2,'High priority'=>1,'Opportunity'=>3,'In place'=>4,'Outside scope'=>5);
    $priorities=array_keys(array_filter($items,function($i){return !in_array($i['status'],array('In place','Outside scope'),true);}));
    usort($priorities,function($a,$b)use($items,$rank){$order=$rank[$items[$a]['status']]<=>$rank[$items[$b]['status']];return $order;});
    $profile=array();
    foreach(krsc_bank() as $id=>$q) if($q['branch']==='profile') $profile[$id]=implode(', ',array_map(function($n)use($q){return $q['options'][$n];},$answers[$id]));
    return compact('score','scores','items','profile','priorities','critical','unknown');
}
function krsc_band($s){return $s>=85?'Strong':($s>=70?'Good':($s>=40?'Needs work':'Critical gaps'));}
function krsc_result($r,$receipt){
    ob_start();
    include __DIR__.'/result-view.php';
    include __DIR__.'/next-steps.php';
    return ob_get_clean();
}
function krsc_submit(){
    global $wpdb;
    $input=wp_unslash($_POST);
    $receipt=sanitize_text_field($input['receipt']??'');
    if(!wp_is_uuid($receipt,4)||!empty($input['website_field'])) wp_send_json_error('Please reload the assessment.',400);
    $pid=absint(get_option('krsc_draft_id'));
    if(!is_user_logged_in() && get_post_status($pid)!=='publish') wp_send_json_error('Draft preview requires a signed-in editor.',403);
    if(get_post_status($pid)!=='publish'&&!current_user_can('edit_post',$pid)) wp_send_json_error('Preview is restricted.',403);
    check_ajax_referer('krsc_form','nonce');
    $name=sanitize_text_field($input['name']??''); $email=sanitize_email($input['email']??''); $company=sanitize_text_field($input['company']??'');
    if(!$name||strlen($name)>160||!is_email($email)||strlen($email)>254||strlen($company)>200) wp_send_json_error('Enter your name and a valid email address.',400);
    $raw=is_array($input['answers']??null)?$input['answers']:array();
    // Older open forms did not ask the listing maturity question.
    if(empty($input['edition']) && !isset($raw['discoveryEvidence'])) $raw['discoveryEvidence']=array(4);
    $r=krsc_evaluate($raw);
    if(is_wp_error($r)) wp_send_json_error($r->get_error_message(),400);
    $table=krsc_table(); $encoded=wp_json_encode($r);
    $stored=$wpdb->get_row($wpdb->prepare("SELECT email,payload FROM $table WHERE receipt=%s",$receipt));
    if(!$stored){
        $ok=$wpdb->insert($table,array('receipt'=>$receipt,'created'=>current_time('mysql',true),'version'=>KRSC_VERSION,'mode'=>get_post_status($pid)==='publish'?'live':'preview','name'=>$name,'email'=>$email,'company'=>$company,'score'=>$r['score']??255,'critical'=>$r['critical'],'payload'=>$encoded));
        if(!$ok) $stored=$wpdb->get_row($wpdb->prepare("SELECT email,payload FROM $table WHERE receipt=%s",$receipt));
        if(!$ok&&!$stored) wp_send_json_error('Could not save your scorecard. Your answers are still here. Please try again.',503);
    }
    if($stored&&($stored->email!==$email||$stored->payload!==$encoded)) wp_send_json_error('Please refresh to start a new assessment.',409);
    // Only the request that inserted this receipt may initiate delivery.
    if (!empty($ok) && get_post_status($pid) === 'publish') {
        if (!krsc_email_scorecard($email, $r)) {
            wp_schedule_single_event(time() + 60, 'krsc_retry_result_email', array($receipt));
        }
    }
    wp_send_json_success(krsc_result($r,$receipt));
}
function krsc_choice(){
    global $wpdb; check_ajax_referer('krsc_form','nonce');
    $value=sanitize_key($_POST['choice']??''); $receipt=sanitize_text_field($_POST['receipt']??'');
    if(!in_array($value,array('yes','no'),true)||!wp_is_uuid($receipt,4)) wp_send_json_error('',400);
    $wpdb->update(krsc_table(),array('help_choice'=>$value),array('receipt'=>$receipt)); wp_send_json_success();
}
foreach(array('krsc_submit','krsc_choice') as $fn){add_action('wp_ajax_'.$fn,$fn);add_action('wp_ajax_nopriv_'.$fn,$fn);}
add_action('wp_enqueue_scripts',function(){
    if(is_singular() && has_shortcode((string)get_post_field('post_content',get_queried_object_id()),'kr_readiness')){
        wp_enqueue_style('kr-readiness',plugins_url('style.css',__FILE__),array(),'1.2.8');
        wp_enqueue_script('kr-readiness',plugins_url('form.js',__FILE__),array(),'1.2.8',true);
    }
});
add_shortcode('kr_readiness',function(){
    ob_start(); ?>
    <div class="krsc" data-print-css="<?php echo esc_url(plugins_url('report-print.css', __FILE__)); ?>" data-endpoint="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('krsc_form')); ?>">
    <section class="krsc-intro">
      <div class="krsc-cover"><div class="krsc-cover-inner">
        <div class="krsc-lead"><small><?php echo esc_html(get_bloginfo('name')); ?> / Business assessment</small>
          <h1><span>2027</span>Digital readiness<br>scorecard.</h1>
          <p>Can buyers find you, trust what they find and complete a purchase or booking? See where your digital presence holds up and what needs work first.</p>
          <button type="button" data-start>Start my assessment <span aria-hidden="true">↗</span></button>
          <p class="krsc-facts">Free assessment · 36–46 questions · Printable results<br>Your results appear here and a copy is emailed to you. Name and email required.</p>
        </div>
        <aside class="krsc-specimen" aria-label="Illustrative scorecard"><div class="krsc-spec-head"><strong><?php echo esc_html(get_bloginfo('name')); ?></strong><small>Sample result</small></div>
          <p class="krsc-scoreline">Digital readiness</p><div class="krsc-number">64<span>%</span></div><strong>Needs work</strong>
          <div class="krsc-sample-bars"><div>Website <b>83%</b><progress max="100" value="83"></progress></div><div>Search visibility <b>58%</b><progress max="100" value="58"></progress></div><div>Measurement <b>33%</b><progress max="100" value="33"></progress></div></div>
          <small>Score gap</small><p>Measurement scored lowest. Traffic is recorded, but completed enquiries are not tracked.</p>
        </aside>
      </div></div>
      <div class="krsc-editorial"><div><small>Inside the assessment</small><h2>Follow your customer’s journey.</h2><p>Answer for the business you run today. The questions adapt to how you sell, where you operate and who manages the work.</p></div>
      <dl class="krsc-topics"><dt>How customers find you</dt><dd>Brand searches, business listings, AI answers, content research and channels beyond social media.</dd><dt>What happens when they act</dt><dd>Your mobile website, enquiries, bookings, payments, fulfilment and follow-up.</dd><dt>What your business can prove</dt><dd>Analytics, account ownership, tested workflows and the decisions you’ve made from the evidence.</dd></dl></div>
      <div class="krsc-notes"><details><summary>What will I receive?</summary><p>Your percentage score, category breakdown, your answers and an explanation of the gaps behind your score. Print your scorecard or save it as a PDF. </p></details>
      <details><summary>What do I need to complete it?</summary><p>Your most recent search audit or analytics report can help you check dates. Choose “I don’t know” for anything you need to verify. Your name and email are required for the assessment record. Company is optional.</p></details>
      <details><summary>How is readiness scored?</summary><p>Each category with a known maturity answer carries equal weight. Checklists describe your setup. Unknown answers appear separately and do not lower your score. You earn credit for capabilities in place, with additional points for use, testing and improvement. Unknowns appear for verification. A confirmed breakdown in a critical customer journey is flagged first.</p><p>0–39% Critical gaps · 40–69% Needs work · 70–84% Good · 85–100% Strong.</p></details></div>
    </section>
    <form hidden data-form><div class="krsc-top"><small data-section></small><b data-count></b></div><progress aria-label="Assessment progress" max="100" value="0" data-progress></progress><div data-fields></div><p role="alert" data-error></p><div class="krsc-controls"><button type="button" data-back>← Back</button><button type="submit" data-next>Continue →</button></div><input tabindex="-1" autocomplete="off" aria-hidden="true" class="krsc-trap" name="website_field"></form>
    <div data-result tabindex="-1"></div><noscript>Please enable JavaScript to complete the interactive scorecard.</noscript>
    <script type="application/json" class="krsc-bank"><?php echo wp_json_encode(krsc_bank(),JSON_HEX_TAG|JSON_HEX_AMP); ?></script></div>
    <?php return ob_get_clean();
});
require_once __DIR__.'/report.php';

add_filter('template_include',function($template){
    return is_page((int)get_option('krsc_draft_id')) && get_queried_object_id()===(int)get_option('krsc_draft_id') ? __DIR__.'/page.php' : $template;
});
