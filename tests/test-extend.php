<?php
// Run: php test-extend.php [plugin dir]. Overrides and hooks, with a small
// working copy of WordPress's hook functions.
define('ABSPATH',1); $D=$argv[1]??dirname(__DIR__); $n=0;$bad=0;
function ok($l,$got,$want=true){global $n,$bad;$n++;if($got!==$want){$bad++;echo "FAIL $l\n got ".json_encode($got)."\n want ".json_encode($want)."\n";}}

// --- the promise: every function can be replaced, every hook is documented ---
$doc=(string)@file_get_contents("$D/EXTENDING.md"); $code=''; $guarded=[];
foreach(array_merge(["$D/includes/settings.php"],glob("$D/modules/*/*.php")) as $f){
	$src=file_get_contents($f); $code.=$src;
	preg_match_all('/^[ \t]*function (\w+)\s*\(/m',$src,$m);
	foreach($m[1] as $fn){ $guarded[]=$fn; ok("$fn is guarded",strpos($src,"if ( ! function_exists( '$fn' ) ) {")!==false); ok("$fn is documented",strpos($doc,"`$fn(")!==false); }
}
$code.=file_get_contents("$D/pkwy-me-events.php");
ok('functions found',count($guarded)>10);
preg_match_all("/(?:apply_filters|do_action)\(\s*'(pkwy_me_events_\w+)'/",$code,$m); $hooks=array_unique($m[1]);
foreach($hooks as $h) ok("hook $h is documented",strpos($doc,"`$h`")!==false);
preg_match_all('/^\| `(pkwy_me_events_\w+)` \|/m',$doc,$m);
foreach($m[1] as $h) ok("documented hook $h exists",in_array($h,$hooks,true));
$main=file_get_contents("$D/pkwy-me-events.php");
ok('loads after functions.php',strpos($main,"add_action( 'after_setup_theme', 'pkwy_me_events_load', 20 )")!==false);

// --- behaviour --------------------------------------------------------------
$H=[];
function add_filter($t,$f,$p=10,$a=1){global $H;$H[$t][$p][]=[$f,$a];} function add_action($t,$f,$p=10,$a=1){add_filter($t,$f,$p,$a);}
function apply_filters($t,$v,...$x){global $H;$q=$H[$t]??[];ksort($q);foreach($q as $fs)foreach($fs as [$f,$a])$v=$f(...array_slice(array_merge([$v],$x),0,$a));return $v;}
function do_action($t,...$x){global $H;$q=$H[$t]??[];ksort($q);foreach($q as $fs)foreach($fs as [$f,$a])$f(...array_slice($x,0,$a));}
function is_admin(){return false;} function untrailingslashit($s){return rtrim($s,'/');} function wp_json_encode($v,$f=0){return json_encode($v,$f);}
function get_term_meta(){return '';} function wp_get_attachment_metadata(){return ['width'=>500];} function attachment_url_to_postid(){return 1;} function esc_url_raw($u){return $u;}
function get_post_meta($i,$k){return ['artists'=>'3','artists_0_name'=>'Ann','artists_1_name'=>'','artists_2_name'=>'Bea','mec_more_info'=>'https://t/9','mec_more_info_title'=>$GLOBALS['label']][$k]??'';}
function get_bloginfo(){return 'Org';} function home_url(){return 'https://s/';} function wp_specialchars_decode($s){return $s;} function get_option($k,$d){return $d;}
function sanitize_key($k){return $k;} function plugin_basename($f){return 'x';} function sanitize_text_field($s){return trim($s);} function sanitize_textarea_field($s){return trim($s);}
$label='Get tickets'; $shortcode_tags=[];

// What a theme's functions.php would do.
function pkwy_me_events_strip_shortcodes($text){return 'theme: '.$text;}
$mod=sys_get_temp_dir().'/pkwy-me-extra-'.getmypid().'.php'; file_put_contents($mod,'<?php $GLOBALS["extra"]=true;');
add_filter('pkwy_me_events_modules',fn($m)=>array_merge($m,['extra']));
add_filter('pkwy_me_events_module_file',fn($f,$m)=>$m==='extra'?$mod:$f,10,2);
$seen=[]; add_action('pkwy_me_events_module_loaded',function($m)use(&$seen){$seen[]=$m;}); add_action('pkwy_me_events_loaded',function()use(&$seen){$seen[]='all';});
require "$D/pkwy-me-events.php"; do_action('after_setup_theme'); unlink($mod);
ok('a module from outside the plugin loads',!empty($GLOBALS['extra'])); ok('load actions',$seen,['event-schema','extra','all']);

$ev=['@type'=>'Event','name'=>'Show','startDate'=>'2027-01-01','description'=>'D','image'=>'i.jpg','location'=>['@type'=>'Place','name'=>'Hall','address'=>'1 Main'],'offers'=>['url'=>'https://s/e/','price'=>'5']];
$go=fn($o=[])=>pkwy_me_events_correct(array_replace($ev,$o),9,77);
$tag=fn($e)=>'<script type="application/ld+json">'.json_encode($e).'</script>';
do_action('mec_schema',(object)['ID'=>9,'data'=>(object)['permalink'=>'https://s/e/'],'date'=>['start'=>['timestamp'=>77]]]);
$live=function($e)use($tag){$h=Pkwy_Event_Schema_Output::correct_html($tag($e));return $h===''?null:json_decode(substr($h,35,-9),true);};
ok('function override reaches the page',$live($ev)['description'],'theme: D');
ok('unchanged without hooks',$go()['offers']['url'],'https://t/9');
$with=function($t,$f,$run,$a=5)use(&$H){$k=$H;add_filter($t,$f,10,$a);$r=$run();$H=$k;return $r;};
ok('raw_schema',$with('pkwy_me_events_raw_schema',fn($m,$id,$ts)=>array_replace($m,['name'=>"$id/$ts"]),$go)['name'],'9/77');
ok('raw_schema garbage ignored',$with('pkwy_me_events_raw_schema',fn()=>'x',$go)['name'],'Show');
ok('exclude can hide',$with('pkwy_me_events_exclude',fn()=>true,$go),null);
ok('exclude can keep',$with('pkwy_me_events_exclude',fn()=>false,fn()=>$go(['name'=>'Closed']))['name']??null,'Closed');
ok('schema adds a field',$with('pkwy_me_events_schema',fn($m,$id,$ts)=>$m+['performer'=>"$id/$ts"],$go)['performer'],'9/77');
ok('schema can hide',$with('pkwy_me_events_schema',fn()=>null,$go),null);
ok('schema garbage ignored',$with('pkwy_me_events_schema',fn()=>'x',$go)['name']??null,'Show');
ok('settings',$with('pkwy_me_events_settings',fn($s)=>['org_name'=>'Z']+$s,'pkwy_me_events_settings')['org_name'],'Z');
ok('settings garbage ignored',$with('pkwy_me_events_settings',fn()=>null,'pkwy_me_events_settings')['org_name'],'Org');
$f=fn($x)=>$x+['extra_key'=>['More','Extra','text','']];
ok('a new field has a default',$with('pkwy_me_events_fields',$f,'pkwy_me_events_settings')['extra_key']??null,'');
ok('a new field is saved',$with('pkwy_me_events_fields',$f,fn()=>pkwy_me_events_sanitize(['extra_key'=>' v ']))['extra_key']??null,'v');
ok('sanitize',$with('pkwy_me_events_sanitize',fn($c,$i)=>['org_name'=>$i['org_name'].'!']+$c,fn()=>pkwy_me_events_sanitize(['org_name'=>'A']))['org_name'],'A!');
$label='Details'; ok('plain label is not a ticket link',pkwy_me_events_ticket_url(9),'');
ok('ticket_label_pattern',$with('pkwy_me_events_ticket_label_pattern',fn()=>'/details/i',fn()=>pkwy_me_events_ticket_url(9)),'https://t/9');
ok('ticket_url',$with('pkwy_me_events_ticket_url',fn($u,$id)=>"https://box/$id",fn()=>pkwy_me_events_ticket_url(9)),'https://box/9');
$S=pkwy_me_events_settings();
ok('image_choices',$with('pkwy_me_events_image_choices',fn($c,$id)=>["https://i/$id.jpg"],fn()=>pkwy_me_events_fallback_image(9,$S)),'https://i/9.jpg');
ok('500 px is too small',pkwy_me_events_image_too_small('https://a'));
ok('min_image_width',$with('pkwy_me_events_min_image_width',fn()=>400,fn()=>pkwy_me_events_image_too_small('https://b')),false);
ok('performer list is read from the field',pkwy_me_events_performers(9,['performer_key'=>'artists','performer_name_key'=>'name']+$S),['Ann','','Bea']);
ok('no performer field, no names',pkwy_me_events_performers(9,$S),[]);
ok('performers',array_column($with('pkwy_me_events_performers',fn($p,$id)=>["P$id"],$go)['performer'],'name'),['P9']);
ok('facts',$with('pkwy_me_events_facts',fn($f,$id,$ts)=>['is_free'=>true,'ticket_url'=>"https://f/$ts"]+$f,$go)['offers']['url'],'https://f/77');
$boom=$with('pkwy_me_events_raw_schema',function(){throw new Exception('x');},fn()=>Pkwy_Event_Schema_Output::correct_html($tag($ev)));
ok('a hook that fails leaves MEC markup',$boom,$tag($ev));
echo "$n checks, $bad failed\n"; exit($bad?1:0);
