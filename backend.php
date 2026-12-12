<?php
 defined('ABSPATH')||exit;
function ds2_len($s){return function_exists('mb_strlen')?mb_strlen($s):strlen($s);}
function ds2_crm(){return get_option('ds2_crm')&&function_exists('krq_hs');}
function ds2_config(){return ['bank'=>ds2_bank(),'pillars'=>ds2_pillars(),'version'=>DS2_VER,'endpoint'=>admin_url('admin-ajax.php'),'privacy'=>get_privacy_policy_url(),'crm'=>ds2_crm(),'preview'=>current_user_can('manage_options')&&(isset($_GET['ds_test'])||get_post_status()!=='publish')?wp_create_nonce('ds2_test'):false];}
function ds2_events(){global $wpdb;return $wpdb->prefix.'krsc_activity';}
add_action('init',function(){global $wpdb;if(get_option('ds2_schema')!=='2'){
 $t=ds2_events();if($wpdb->query("CREATE TABLE IF NOT EXISTS $t (visitor char(64), event varchar(40), created datetime, PRIMARY KEY(visitor,event), KEY(created)) ".$wpdb->get_charset_collate())!==false)update_option('ds2_schema','2');}
 if(!wp_next_scheduled('ds2_clean'))wp_schedule_event(time()+86400,'daily','ds2_clean');});
function ds2_hash($s){return hash_hmac('sha256',$s,wp_salt('auth'));}
function ds2_log($receipt,$event){global $wpdb;$t=ds2_events();return $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $t VALUES(%s,%s,UTC_TIMESTAMP())",ds2_hash($receipt),$event));}
function ds2_row($receipt){global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.krsc_table().' WHERE receipt=%s AND version=%s',$receipt,DS2_VER));}
function ds2_token($row){return $row->receipt.'.'.ds2_hash('view'.$row->id.$row->receipt.$row->created);}
function ds2_fail($s='This private link is invalid or expired.'){wp_send_json_error($s);}
function ds2_limit($key,$max){$k='ds2_'.ds2_hash($key);$n=(int)get_transient($k);if($n>=$max)ds2_fail('Too many requests. Please try again later.');set_transient($k,$n+1,3600);}
function ds2_binary($r){$pdf=ds2_pdf($r);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="Digital-readiness-2027.pdf"');echo $pdf;exit;}
add_action('ds2_dispatch',function($receipt,$task,$retry=0){$row=ds2_row($receipt);if(!$row||$row->mode!=='live'||!ds2_log($receipt,$task.'-try'.$retry))return;
 $r=json_decode($row->payload,true);try{
 if($task==='mail'){$ok=ds2_email($r,ds2_token($row),$row->email);}
 elseif($task==='crm'&&$r['crm']&&ds2_crm()){
 $data=krq_hs('contacts/batch/upsert','POST',['inputs'=>[['idProperty'=>'email','id'=>$row->email,'properties'=>['email'=>$row->email]]]]);
 $id=$data['results'][0]['id']??0;if(!$id)throw new Exception();
 krq_hs('notes','POST',['properties'=>['hs_timestamp'=>gmdate('c'),'hs_note_body'=>esc_html($row->name.' · '.$row->company.' · Digital readiness 2027 · '.ds2_title($r).' · '.$r['coverage'].'% coverage. Requested follow-up.')],'associations'=>[['to'=>['id'=>$id],'types'=>[['associationCategory'=>'HUBSPOT_DEFINED','associationTypeId'=>202]]]]]);$ok=true;
 }else return;
 }catch(Throwable $e){$ok=false;}
 ds2_log($receipt,$task.($ok?'-ok':'-failed'));if(!$ok&&!$retry&&$task==='mail')wp_schedule_single_event(time()+600,'ds2_dispatch',[$receipt,$task,1]);
},10,3);
add_action('wp_ajax_ds2','ds2_handler');add_action('wp_ajax_nopriv_ds2','ds2_handler');
function ds2_handler(){global $wpdb;nocache_headers();$in=wp_unslash($_POST);$get=static function($key)use($in){return isset($in[$key])&&is_string($in[$key])?$in[$key]:'';};
 $op=$get('op');$id=$get('receipt');$token=$get('token');$event=$get('event');$ip=$_SERVER['REMOTE_ADDR']??'';
 if($op==='nonce')wp_send_json_success(wp_create_nonce('krsc_form'));
 if(!wp_verify_nonce($get('nonce'),'krsc_form'))ds2_fail('refresh');
 if($get('version')!==DS2_VER||!wp_is_uuid($id,4))ds2_fail('The assessment has changed. Please reload.');
 $test=current_user_can('manage_options')&&wp_verify_nonce($get('test'),'ds2_test');
 if($get('test')&&!$test)ds2_fail('Preview expired. Please reload.');
 if(!$test&&get_post_status((int)get_option('krsc_draft_id'))!=='publish')ds2_fail('This assessment is not published.');
 if(in_array($op,['view','pdf','click'],true)){
 if($test){$preview=get_transient('ds2_preview_'.ds2_hash($token));if(!$preview)ds2_fail();if($op==='pdf')ds2_binary($preview);wp_send_json_success(['token'=>$token,'html'=>ds2_render($preview)]);}
 $row=ds2_row(substr($token,0,36));if(!$row||!hash_equals(ds2_token($row),$token)||strtotime($row->created.' UTC')<time()-90*DAY_IN_SECONDS||($row->mode!=='live'&&!$test))ds2_fail();$r=json_decode($row->payload,true);
 if($op==='pdf'){ds2_limit('pdf'.$ip,40);ds2_binary($r);}
 if($op==='click'){if(in_array($event,['book','quote','email'],true)&&!$test)ds2_log($row->receipt,$event);wp_send_json_success();}
 wp_send_json_success(['token'=>$token,'html'=>ds2_render($r)]);}
 if($op==='event'){$g=$get('group');if(!$test&&($event==='start'||($event==='section'&&isset(ds2_pillars()[$g])))){ds2_limit('event'.$ip,1500);ds2_log($id,$event==='start'?'start':'area-'.$g);}wp_send_json_success();}
 if($op==='resume'){$d=get_transient('ds2_d_'.ds2_hash($token));if(!$d)ds2_fail();wp_send_json_success($d);}
 if(strlen($get('answers'))>8000||$get('trap')!==''||!in_array($op,['draft','submit'],true))ds2_fail('Please review your answers.');
 $a=json_decode($get('answers'),true,5);if(!is_array($a))ds2_fail('Invalid response.');
 if($op==='draft'){ds2_limit('draft'.$ip,40);$safe=[];foreach(ds2_bank() as $k=>$q)if(isset($a[$k])&&is_array($a[$k]))foreach($a[$k] as $i)if(is_int($i)&&isset($q['options'][$i]))$safe[$k][]=$i;
 $key=bin2hex(random_bytes(24));if(!set_transient('ds2_d_'.ds2_hash($key),['a'=>$safe,'pos'=>absint($get('pos'))],7*DAY_IN_SECONDS))ds2_fail('Could not save. Please retry.');wp_send_json_success($key);}
 $name=sanitize_text_field($get('name'));$company=sanitize_text_field($get('company'));$email=trim($get('email'));
 if(!$name||!is_email($email)||strlen($email)>254||ds2_len($name)>150||ds2_len($company)>150)ds2_fail('Check your name and email address.');
 try{$r=ds2_score($a);}catch(Exception $e){ds2_fail($e->getMessage());}
 $r+=['prepared'=>$name.($company?' · '.$company:''),'date'=>wp_date('j M Y'),'elapsed'=>min(86400,absint($get('elapsed'))),'research'=>$get('research')==='1','crm'=>!$test&&ds2_crm()&&$get('crm')==='1','fingerprint'=>ds2_hash(wp_json_encode([$name,$email,$company,$a]))];
 if($test){$token=bin2hex(random_bytes(24));set_transient('ds2_preview_'.ds2_hash($token),$r,900);wp_send_json_success(['token'=>$token,'html'=>ds2_render($r)]);}
 if(!($row=ds2_row($id))){ds2_limit('submit'.$ip,50);if(!$test)ds2_limit('mail'.strtolower($email),5);
 $ok=$wpdb->insert(krsc_table(),['receipt'=>$id,'created'=>gmdate('Y-m-d H:i:s'),'version'=>DS2_VER,'mode'=>$test?'preview':'live','name'=>$name,'email'=>$email,'company'=>$company,'score'=>$r['score']??255,'critical'=>$r['critical'],'payload'=>wp_json_encode($r)]);
 $row=ds2_row($id);if(!$row)ds2_fail('Unable to save your report. Please try again.');
 if($ok&&!$test){ds2_log($id,'complete');if($r['crm'])wp_schedule_single_event(time()+10,'ds2_dispatch',[$id,'crm',0]);do_action('ds2_dispatch',$id,'mail',0);}}
 $saved=json_decode($row->payload,true);if(!hash_equals($saved['fingerprint'],$r['fingerprint'])||($row->mode!=='live'&&!$test))ds2_fail('This attempt is already complete. Please start over.');wp_send_json_success(['token'=>ds2_token($row),'html'=>ds2_render($saved)]);
}
