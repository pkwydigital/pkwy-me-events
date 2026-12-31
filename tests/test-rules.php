<?php
// Run: php test-rules.php [plugin dir]
define('ABSPATH',1); $D=$argv[1]??dirname(__DIR__); require $D.'/modules/event-schema/rules.php';
$S=require __DIR__.'/settings-fixture.php'; $n=0;$bad=0;
function t($l,$got,$want){global $n,$bad;$n++;if($got!==$want){$bad++;echo "FAIL $l\n got ".json_encode($got)."\n want ".json_encode($want)."\n";}}
$R='Pkwy_Event_Schema_Rules';
$ev=fn($o=[])=>array_replace_recursive(['@context'=>'http://schema.org','@type'=>'Event','name'=>'Show','eventStatus'=>'https://schema.org/EventScheduled','startDate'=>'2027-01-01T19:00:00-05:00','location'=>['@type'=>'Place','name'=>'Hall','image'=>'','address'=>'1 Main St'],'organizer'=>['@type'=>'Person','name'=>'','url'=>''],'offers'=>['url'=>'https://x/e','priceCurrency'=>'USD','availability'=>'https://schema.org/InStock','validFrom'=>'2027-01-01T00:00'],'description'=>'D','image'=>''],$o);
$fix=fn($o=[],$x=[],$s=[])=>$R::correct($ev($o),$x,array_merge($S,$s));
foreach([['10','10'],['0','0'],['$31.60','31.6'],['Free','0'],['$10 - $25','10'],['25–10','10'],['1,200.00','1200'],['Free for students',null],['$10 suggested',null],['',null],['TBD',null]] as [$i,$w]) t("price $i",$R::price($i),$w);
t('blank organizer dropped',isset($fix()['organizer']),false);
t('own org',$fix(['organizer'=>['name'=>'The Example School']])['organizer'],['@type'=>'Organization','name'=>'The Example School','url'=>'https://example.org/']);
t('other org untouched',$fix(['organizer'=>['name'=>'RPO']])['organizer'],['@type'=>'Person','name'=>'RPO']);
t('no price no link drops offer',isset($fix()['offers']),false);
t('free flag',$fix([],['is_free'=>true])['offers']['price'],'0');
t('typed price beats free flag',$fix(['offers'=>['price'=>'10']],['is_free'=>true])['offers']['price'],'10');
$o=$fix(['offers'=>['price'=>'10']],['ticket_url'=>'https://t/1'])['offers'];
t('ticket url',$o['url'],'https://t/1'); t('validFrom gone',isset($o['validFrom']),false); t('Offer type',$o['@type'],'Offer');
t('soldout kept',$fix(['offers'=>['price'=>'10','availability'=>'https://schema.org/SoldOut']])['offers']['availability'],'https://schema.org/SoldOut');
t('image kept',$fix(['image'=>'a.jpg'],['fallback_image'=>'b.jpg'])['image'],'a.jpg');
t('image fallback',$fix([],['fallback_image'=>'b.jpg'])['image'],'b.jpg');
t('image absent',isset($fix()['image']),false);
t('entities',$fix(['name'=>'A &#8211; B &amp; C'])['name'],'A – B & C');
t('online',$fix(['location'=>['name'=>'Online']]),null);
t('moved online',$fix(['eventStatus'=>'https://schema.org/EventMovedOnline']),null);
t('closed',$fix(['name'=>'CLOSED FOR HOLIDAY BREAK']),null);
t('closed exact',$fix(['name'=>'Closed']),null);
t('closedown kept',$fix(['name'=>'Closedown Party'])['name'],'Closedown Party');
t('closed captioned kept',$fix(['name'=>'Closed Captioned Movie Night'])['name']??null,'Closed Captioned Movie Night');
t('closed-captioned kept',$fix(['name'=>'Closed-Captioned Matinee'])['name']??null,'Closed-Captioned Matinee');
t('mid-title kept',$fix(['name'=>'Behind Closed Doors'])['name'],'Behind Closed Doors');
t('cancelled kept',$fix(['eventStatus'=>'https://schema.org/EventCancelled'])['eventStatus'],'https://schema.org/EventCancelled');
t('home address',$fix(['location'=>['name'=>'The Example School','address'=>'']])['location']['address']['postalCode'],'10001');
t('same address structured',$fix(['location'=>['address'=>'50 N. Sample Ave. Springfield, NY 10001']])['location']['address']['@type'],'PostalAddress');
t('other address kept',$fix()['location']['address'],'1 Main St');
t('unknown venue not guessed',isset($fix(['location'=>['name'=>'Elsewhere','address'=>'']])['location']['address']),false);
t('no location',isset($fix(['location'=>['name'=>'','address'=>'']])['location']),false);
t('no settings safe',$fix([],[],array_fill_keys(array_keys($S),''))['name'],'Show');
t('problems',$R::problems($fix(['location'=>['name'=>'','address'=>'']])),['required'=>['Location'],'recommended'=>['Photo','Price (enter 0 if free)','Organizer']]);
echo "$n checks, $bad failed\n"; exit($bad?1:0);
