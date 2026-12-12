<?php
if(!defined('WP_CLI')||!WP_CLI)exit;
if(!function_exists('ds2_bank'))throw new Exception('Activate the plugin first');
$check=function($ok,$msg){if(!$ok)throw new Exception($msg);};$bank=ds2_bank();$count=0;$length=[];
foreach([0,1,2,3,4,5] as $m)foreach([0,1,2,3] as $s)foreach([0,1,2,3,4] as $v){$a=[];foreach($bank as $k=>$q)$a[$k]=[$q['type']==='scale'?$v:0];$a['model']=[$m];$a['site']=[$s];$a['goals']=[$m%4];$a['market']=[$m%4];$a['local']=[$m%4];$a['size']=[$m%2];$a['uses']=[$m%2];$a=array_intersect_key($a,ds2_route($a));$r=ds2_score($a);$check(count($r['parts'])===8&&$r['score']===[0,33,67,100,null][$v],'Score mismatch '.$m.' '.$s.' '.$v);$length[]=count($a);$count++;if($m===4&&$s===0&&$v===2){$example=$r;$answers=$a;}}
echo $count.' routes passed, '.min($length).'–'.max($length).' sampled questions'.PHP_EOL;
$a=$answers;$a['mobile']=[0];$check(ds2_score($a)['critical']>0,'Critical');foreach($a as $k=>$v)if($bank[$k]['group']==='market')$a[$k]=[4];$check(ds2_score($a)['score']===null,'Missing group');
$a=$answers;foreach(array_slice(array_keys($example['items']),0,8) as $k)$a[$k]=[4];echo 'Partial: '.ds2_score($a)['status'].PHP_EOL;
try{ds2_score([]);throw new Error('Empty accepted');}catch(Exception $e){}
echo 'Scoring checks passed'.PHP_EOL;
