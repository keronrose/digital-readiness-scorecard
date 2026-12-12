<?php
defined('ABSPATH')||exit;
function ds2_band($n){return $n===null?'Insufficient information':(['Early stage','Foundational','Developing','Established','Advanced'][min(4,(int)floor($n/20))]);}
function ds2_route($a){
 $x=function($id)use($a){return $a[$id][0]??-1;};$m=$x('model');$g=$a['goals']??[];
 $flags=[''=>true,'site'=>in_array($x('site'),[0,1]),'local'=>in_array($x('local'),[0,1,2])||in_array(4,$g),'commerce'=>!!array_intersect([1,2,3],$g),'physical'=>in_array($m,[2,4]),'services'=>in_array($m,[0,1,4]),'digital'=>$m===3,'border'=>$x('market')>=2,'team'=>$x('size')>0,'aiUsed'=>$x('uses')===0];
 return array_filter(ds2_bank(),function($q)use($flags){return $flags[$q['when']];});
}
function ds2_score($raw){
 $a=$profile=$items=$parts=$risk=$good=$gaps=$unknown=[];$sum=$known=$total=$weight=0;
 foreach(ds2_bank() as $id=>$q){if(!isset($raw[$id]))continue;$v=$raw[$id];if(!is_array($v)||!$v||count($v)>count($q['options'])||($q['type']!=='multi'&&count($v)!==1))throw new Exception('Check the answer for '.$q['label']);foreach($v as $i)if(!is_scalar($i)||!ctype_digit((string)$i)||!isset($q['options'][(int)$i]))throw new Exception('Invalid choice. Review your answers.');$a[$id]=array_values(array_unique(array_map('intval',$v)));}
 foreach(ds2_pillars() as $k=>$p)$parts[$k]=['name'=>$p[0],'weight'=>$p[1],'service'=>$p[2],'n'=>0,'count'=>0,'earned'=>0];
 foreach(ds2_route($a) as $id=>$q){if(empty($a[$id]))throw new Exception('Please answer “'.$q['label'].'”');$i=$a[$id][0];$answer=implode(', ',array_intersect_key($q['options'],array_flip($a[$id])));$k=$q['group'];
 if($q['type']!=='scale'){$profile[$id]=$answer;continue;}
 $score=$i===4?null:$i;$critical=$i===0&&in_array($id,['mobile','access','checkout','leads','digital']);
 $parts[$k]['count']++;$total++;
 if($score===null)$unknown[]=$id;else{$parts[$k]['n']++;$parts[$k]['earned']+=$score;$known++;if($critical)$risk[]=$id;elseif($score===3)$good[]=$id;else $gaps[]=$id;}
 $items[$id]=['group'=>$k,'question'=>$q['label'],'answer'=>$answer,'points'=>$score,'critical'=>$critical,'impact'=>$score===null?'This capability remains unverified.':($score===3?'':$q['impact']),'benchmark'=>$q['options'][3]];}
 foreach($parts as $k=>&$p){$p['score']=null;if(!$p['n'])continue;$v=$p['earned']/(3*$p['n']);$p['score']=(int)round($v*100);$sum+=$p['weight']*$v;$weight+=$p['weight'];}unset($p);
 $coverage=(int)round(100*$known/$total);$overall=$known/$total<.6||$weight<100?null:(int)round($sum);
 $status=$overall===null?'Insufficient information':($known/$total<.85?'Provisional':'Full assessment');$band=ds2_band($overall);
 $loss=function($id)use($items,$parts){$p=$parts[$items[$id]['group']];return (3-$items[$id]['points'])*$p['weight']/$p['n'];};
 usort($gaps,function($a,$b)use($loss){return $loss($b)<=>$loss($a);});
 $focus=$strength=[];foreach($gaps as $id)$focus[$items[$id]['group']]=$focus[$items[$id]['group']]??$id;foreach($good as $id)$strength[$items[$id]['group']]=$strength[$items[$id]['group']]??$id;
 $keys=['social'=>'social','formats'=>'social','ai'=>'ai','citation'=>'ai','aiRivals'=>'ai','benchmark'=>'search','checkout'=>'checkout','aiUse'=>'flow','automate'=>'flow','aiReview'=>'train','leads'=>'follow','services'=>'booking','localFind'=>'seo'];
 $services=[];foreach(array_merge($risk,array_values($focus)) as $id){$group=$items[$id]['group'];$key=$keys[$id]??$parts[$group]['service'];if($group==='sales'&&$id!=='checkout'&&!in_array($a['model'][0],[2,3,4]))$key='one';if($id==='checkout'&&in_array(1,$a['goals']))$key='booking';$services[$key]=$parts[$group]['name'];}
 return compact('profile','items','parts','known','total','coverage','status','band','risk','gaps','unknown','good','focus','strength','services')+['score'=>$overall,'critical'=>count($risk),'version'=>DS2_VER];
}
