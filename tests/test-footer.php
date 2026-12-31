<?php
// Run: php test-footer.php [plugin dir]. Footer buffering with WordPress stubbed.
define('ABSPATH',1); $H=[];
function add_action($t,$f,$p=10){global $H;$H[$t][$p][]=$f;} function add_filter(...$a){}
function fire($t,...$a){global $H;$q=$H[$t]??[];ksort($q);foreach($q as $fs)foreach($fs as $f)$f(...$a);}
$B=false; function apply_filters($t,$v){global $B; if($B&&$t==='pkwy_me_events_schema')throw new Exception('x'); return $v;}
function is_admin(){return false;} function untrailingslashit($s){return rtrim($s,'/');} function wp_json_encode($v,$f=0){return json_encode($v,$f);}
function get_term_meta(){return '';} function wp_get_attachment_metadata(){return [];} function attachment_url_to_postid(){return 0;} function get_post_meta($i,$k){return ['mec_more_info'=>'https://t/9','mec_more_info_title'=>'Get tickets'][$k]??'';} function esc_url_raw($u){return $u;}
function get_bloginfo(){return 'Org';} function home_url(){return 'https://s/';} function wp_specialchars_decode($s){return $s;} function get_option($k,$d){return $d;} $shortcode_tags=['vc_row'=>1];
$D=$argv[1]??dirname(__DIR__); require $D.'/includes/settings.php'; require $D.'/modules/event-schema/module.php';
$out=''; $json='{"@type":"Event","name":"A <\/script>","startDate":"2027-01-01","description":"[vc_row x=\"1\"]Hi[/vc_row] [2027]","image":"i.jpg","location":{"@type":"Place","name":"H","address":"1 Main"},"offers":{"url":"https://s/e/","price":"5"}}';
add_action('wp_footer',function(){global $out;echo $out;},9999); $n=0;$bad=0;
function run(){ob_start();fire('wp_footer');return ob_get_clean();}
function ok($l,$c){global $n,$bad;$n++;if(!$c){$bad++;echo "FAIL $l\n";}}
$tag=fn($j)=>'<script type="application/ld+json">'.$j.'</script>'; $other=$tag('{"@type":"Organization"}').'<b>x</b>';
$out=$other.$tag($json); ok('no event recorded: untouched',run()===$out);
fire('mec_schema',(object)['ID'=>9,'data'=>(object)['permalink'=>'https://s/e/'],'date'=>['start'=>[]]]);
$r=run(); ok('other markup kept',strpos($r,$other)===0); ok('one close tag each',substr_count($r,'</script>')===2);
preg_match_all('#ld\+json">(.*?)</script>#s',$r,$m); $e=json_decode($m[1][1],true);
ok('corrected',$e&&$e['offers']['url']==='https://t/9'); ok('shortcodes stripped, text kept',$e['description']==='Hi [2027]'); ok('name safe',$e['name']==='A </script>');
$out=$tag('{broken'); ok('bad JSON untouched',run()===$out);
$out=$tag($json);$B=true; ok('error falls back to MEC output',run()===$out);
ok('buffers balanced',ob_get_level()===0); echo "$n checks, $bad failed\n"; exit($bad?1:0);
