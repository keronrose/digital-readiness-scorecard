<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){add_menu_page('Readiness reports','Readiness reports','manage_options','kr-readiness','krsc_reports','dashicons-chart-bar',57);});
function krsc_reports(){
    if(!current_user_can('manage_options')) return;
    global $wpdb; $table=krsc_table(); $url=admin_url('admin.php?page=kr-readiness');
    echo '<div class="wrap"><h1>Digital readiness reports</h1>';
    $id=absint($_GET['assessment']??0);
    if($id){
        $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$id));
        echo '<p><a href="'.esc_url($url).'">← All assessments</a></p>';
        if(!$row){echo '<p>Assessment unavailable.</p></div>';return;}
        $r=json_decode($row->payload,true);
        echo '<h2>'.esc_html($row->name).'</h2><p>'.esc_html(implode(' · ',array_filter(array($row->company,$row->email,$row->created.' UTC',$row->version)))).'</p><p><strong>'.($row->score==255?'Awaiting evidence':(int)$row->score.'% · '.esc_html(krsc_band($row->score))).'</strong> · Critical findings: '.(int)$row->critical.' · Assistance: '.esc_html($row->help_choice?:'Undecided').'</p>';
        foreach($r['profile'] as $k=>$v) echo '<p><strong>'.esc_html(ucfirst($k)).'</strong> '.esc_html($v).'</p>';
        echo '<h2>Individual answers</h2><table class="widefat striped"><thead><tr><th>Question</th><th>Answer</th><th>Finding</th><th>Action</th></tr></thead><tbody>';
        foreach($r['items'] as $i) echo '<tr><td>'.esc_html($i['question']).'</td><td>'.esc_html($i['answer']).'</td><td>'.esc_html($i['status']).'</td><td>'.esc_html($i['action']).'</td></tr>';
        echo '</tbody></table></div>';return;
    }
    $scope=sanitize_key($_GET['scope']??'live');if(!in_array($scope,array('live','preview','all'),true))$scope='live';
    $where=$scope==='all'?'1=1':$wpdb->prepare('mode=%s',$scope);
    $tot=$wpdb->get_row("SELECT COUNT(*) n,AVG(NULLIF(score,255)) average_score,SUM(critical>0) flagged,SUM(help_choice='yes') interested FROM $table WHERE $where");
    echo '<p>Completed submissions, category performance and the capabilities respondents most often need to improve.</p><p>';
    foreach(array('live'=>'Live submissions','preview'=>'Draft tests','all'=>'All records') as $key=>$label)echo '<a class="button" href="'.esc_url(add_query_arg('scope',$key,$url)).'">'.esc_html($label).'</a> ';
    echo '</p><h2>'.esc_html(ucfirst($scope)).' results</h2><p><strong>'.(int)$tot->n.'</strong> completed · Average score <strong>'.($tot->average_score!==null?round($tot->average_score,1).'%':'—').'</strong> · With critical issues <strong>'.(int)$tot->flagged.'</strong> · Requested assistance options <strong>'.(int)$tot->interested.'</strong></p>';
    $cats=array();$gaps=array();$cursor=0;
    do{
        $batch=$wpdb->get_results($wpdb->prepare("SELECT id,payload FROM $table WHERE $where AND id>%d ORDER BY id LIMIT 100",$cursor));
        foreach($batch as $b){$cursor=$b->id;$r=json_decode($b->payload,true);
            foreach($r['scores'] as $g=>$s){if(!isset($cats[$g]))$cats[$g]=array(0,0);$cats[$g][0]+=$s;$cats[$g][1]++;}
            foreach($r['items'] as $i)if(in_array($i['status'],array('Critical','High priority','Verify now'),true)){$q=$i['question'];$gaps[$q]=($gaps[$q]??0)+1;}
        }
    }while(count($batch)===100);
    if($cats){echo '<h2>Average category scores</h2><table class="widefat striped"><tbody>';foreach($cats as $g=>$s)echo '<tr><td>'.esc_html($g).'</td><td>'.round($s[0]/$s[1],1).'%</td><td>'.$s[1].' assessed</td></tr>';echo '</tbody></table>';}
    if($gaps){arsort($gaps);echo '<h2>Most frequent priority gaps and verification needs</h2><ol>';foreach(array_slice($gaps,0,8,true) as $q=>$n)echo '<li>'.esc_html($q).' <b>('.(int)$n.')</b></li>';echo '</ol>';}
    $p=max(1,absint($_GET['paged']??1));$rows=$wpdb->get_results($wpdb->prepare("SELECT id,created,name,email,company,score,critical,help_choice FROM $table WHERE $where ORDER BY id DESC LIMIT 25 OFFSET %d",25*($p-1)));
    echo '<h2>Individual assessments</h2><table class="widefat striped"><thead><tr><th>Date (UTC)</th><th>Name</th><th>Email</th><th>Company</th><th>Score</th><th>Critical issues</th><th>Assistance</th></tr></thead><tbody>';
    foreach($rows as $row)echo '<tr><td>'.esc_html($row->created).'</td><td><a href="'.esc_url(add_query_arg('assessment',$row->id,$url)).'">'.esc_html($row->name).'</a></td><td>'.esc_html($row->email).'</td><td>'.esc_html($row->company).'</td><td>'.($row->score==255?'Awaiting evidence':(int)$row->score.'%').'</td><td>'.(int)$row->critical.'</td><td>'.esc_html($row->help_choice?:'Undecided').'</td></tr>';
    if(!$rows)echo '<tr><td colspan="7">No completed assessments in this view.</td></tr>';
    echo '</tbody></table><p>';if($p>1)echo '<a href="'.esc_url(add_query_arg(array('scope'=>$scope,'paged'=>$p-1),$url)).'">Previous</a> ';
    if(25*$p<$tot->n)echo '<a href="'.esc_url(add_query_arg(array('scope'=>$scope,'paged'=>$p+1),$url)).'">Next</a>';echo '</p></div>';
}
