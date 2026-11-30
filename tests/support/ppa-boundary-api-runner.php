<?php
// Synthetic definitions only. No WordPress bootstrap, database, network or native candidate.
// Keep declarations conditional too: PHPUnit discovers every support PHP file.
if (PHP_SAPI==='cli' && !defined('ABSPATH') && !class_exists('wpdb',false)
 && realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__ && isset($argv) && count($argv)===2
 && !extension_loaded('mysqli') && !extension_loaded('pdo_mysql') && is_file(__DIR__.'/.boundary-api-image')) {
$scenario = $argv[1];
$GLOBALS['scenario'] = $scenario;
$GLOBALS['getter_calls'] = 0;
$GLOBALS['traps'] = 0;
foreach (array('class-wp-object-cache.php','cache.php','load.php','class-wp-hook.php','formatting.php','functions.php') as $file) require __DIR__.'/core/wp-includes/'.$file;
require __DIR__.'/proof/scripts/ci/source-policy-ppa-boundary-projection.php';
class Boundary_Trap {
 public function __get($name){++$GLOBALS['traps'];throw new RuntimeException('protected magic');}
 public function __clone(){++$GLOBALS['traps'];throw new RuntimeException('protected clone');}
 public function __toString(){++$GLOBALS['traps'];throw new RuntimeException('protected stringify');}
 public function __serialize(){++$GLOBALS['traps'];throw new RuntimeException('protected serialize');}
}
$poison = new Boundary_Trap();
$payload = array('options'=>array('alloptions'=>array('blog_charset'=>'UTF-8'),'notoptions'=>array(),'blog_charset'=>'UTF-8','unrelated'=>$poison),'unrelated'=>$poison);
switch ($scenario) {
 case 'empty': $payload=array(); break;
 case 'root-object': $payload=$poison; break;
 case 'options-null': $payload['options']=null; break;
 case 'options-false': $payload['options']=false; break;
 case 'options-object': $payload['options']=$poison; break;
 case 'all-null': $payload['options']['alloptions']=null; break;
 case 'all-object': $payload['options']['alloptions']=$poison; break;
 case 'not-false': $payload['options']['notoptions']=false; break;
 case 'not-object': $payload['options']['notoptions']=$poison; break;
 case 'charset-null': $payload['options']['blog_charset']=null; break;
 case 'charset-object': $payload['options']['alloptions']['blog_charset']=$poison; break;
 case 'charset-lower': $payload['options']['blog_charset']='utf-8'; break;
 case 'negative-cache': $payload['options']['notoptions']['blog_charset']=false; break;
 case 'protected': $payload['options']['alynt_drime_backups_dashboard_source_policies']=$poison; break;
 case 'sentinel': $payload['options']['alloptions']['owned_non_target']=$poison; break;
 case 'protected-negative': $payload['options']['notoptions']['owned_non_target']=false; break;
 case 'options-alias': $alias=$payload['options'];$payload['options']=&$alias; break;
 case 'charset-alias': $alias='UTF-8';$payload['options']['blog_charset']=&$alias; break;
}
$GLOBALS['wp_object_cache']=new WP_Object_Cache($payload);
if($scenario==='foreign')$GLOBALS['wp_object_cache']=$poison;
if($scenario==='subclass')$GLOBALS['wp_object_cache']=new Boundary_Subclass($payload);
if($scenario==='counter-type')$GLOBALS['wp_object_cache']->cache_hits=$poison;
if($scenario==='counter-string')$GLOBALS['wp_object_cache']->cache_hits='0';
if($scenario==='counter-unset')unset($GLOBALS['wp_object_cache']->cache_hits);
$hook=new WP_Hook();
if($scenario!=='private-hook')$hook->callbacks=array(10=>array('_wp_specialchars'=>array('function'=>'_wp_specialchars','accepted_args'=>1),'_canonical_charset'=>array('function'=>'_canonical_charset','accepted_args'=>1)));
$GLOBALS['wp_filter']=array('option_blog_charset'=>$hook,'unrelated'=>$poison);
switch($scenario){
 case 'hook-foreign':$GLOBALS['wp_filter']['pre_option']=$poison;break;
 case 'hook-null':$GLOBALS['wp_filter']['all']=null;break;
 case 'hook-extra':$extra=new WP_Hook();$extra->callbacks=array(1=>array('x'=>$poison));$GLOBALS['wp_filter']['all']=$extra;break;
 case 'hook-missing':unset($GLOBALS['wp_filter']['option_blog_charset']);break;
 case 'hook-priority':$hook->callbacks=array(9=>$hook->callbacks[10]);break;
 case 'hook-order':$hook->callbacks[10]=array_reverse($hook->callbacks[10],true);break;
 case 'hook-arity':$hook->callbacks[10]['_canonical_charset']['accepted_args']=2;break;
 case 'hook-closure':$hook->callbacks[10]['_wp_specialchars']['function']=function(){throw new RuntimeException('callback');};break;
 case 'hook-alias':$alias=$hook->callbacks[10];$hook->callbacks[10]=&$alias;break;
 case 'hook-registry':$GLOBALS['wp_filter']=$poison;break;
 case 'hook-unset':unset($hook->callbacks);break;
}
$origin=array('model'=>'ppa-boundary-api-origin-v1','run'=>'owned-api-1','head'=>str_repeat('a',40),'expected_head'=>str_repeat('a',40),'image'=>str_repeat('b',64),'role'=>'server','exchange'=>1,'start'=>100,'deadline'=>60100);
if($scenario==='installer'){$origin['role']='installer';$origin['exchange']=0;}
if($scenario==='initializer'){$origin['role']='initializer';$origin['exchange']=0;}
if($scenario==='old-origin')$origin['model']='ppa-stock-charset-baseline-data-v2';
if($scenario==='wrong-head')$origin['expected_head']=str_repeat('c',40);
if($scenario==='origin-extra')$origin['provider']=$poison;
if($scenario==='origin-alias'){$alias=$origin['run'];$origin['run']=&$alias;}
if($scenario==='over-budget')$origin['deadline']=60101;
if($scenario==='cleanup-credit'){$origin['start']=570000;$origin['deadline']=570001;}
if($scenario==='wrong-exchange')$origin['exchange']=26;
if($scenario==='real-context')define('ABSPATH',__DIR__.'/');
if($scenario==='source-tamper')file_put_contents(__DIR__.'/core/wp-includes/load.php',"\n",FILE_APPEND);
if($scenario==='source-same-size'){$file=__DIR__.'/core/wp-includes/load.php';file_put_contents($file,str_replace('get_option','get_optioN',file_get_contents($file)));}
if($scenario==='helper-over-limit')file_put_contents(__DIR__.'/proof/scripts/ci/source-policy-ppa-boundary-fields.php',str_repeat(' ',65537),FILE_APPEND);
$phase=$scenario==='installer'?'after-install-seeding':'after-bootstrap-before-owner';
if($scenario==='wrong-phase')$phase='before-request';
$at=$scenario==='expired'?60100:($scenario==='early'?99:101);
try{
 $owner=new ADBP_Fixed_Boundary_Projection($origin);
 $first=$owner->snapshot($phase,$at);
 if($scenario==='source-drift')file_put_contents(__DIR__.'/proof/scripts/ci/source-policy-ppa-boundary-fields.php',"\n",FILE_APPEND);
 $next=$scenario==='replay'?$phase:'after-stock-shutdown';
 $second=$owner->snapshot($next,$scenario==='backwards'?100:102);
 $third=$owner->snapshot('after-stock-shutdown',103);
}catch(Throwable $error){$first=array('unavailable'=>true);$second=$first;$third=$first;}
function boundary_scalar_tree($value,$depth=0){
 if($depth>12||is_object($value)||is_resource($value))return false;
 if(is_array($value)){if(count($value)>64)return false;foreach($value as $item)if(!boundary_scalar_tree($item,$depth+1))return false;}
 return true;
}
// Test-only scalar transport, like the existing JSON-free isolated fixture packets.
// Unsupported values become null WITHOUT invoking them; scalar_only still flags the defect.
function boundary_json($value){
 if(is_array($value)){
  $list=$value===array()||array_keys($value)===range(0,count($value)-1);$parts=array();
  foreach($value as $key=>$item)$parts[]=($list?'':boundary_json((string)$key).':').boundary_json($item);
  return ($list?'[':'{').implode(',',$parts).($list?']':'}');
 }
 if(is_string($value)){
  $out='"';for($i=0;$i<strlen($value);++$i){$c=$value[$i];$n=ord($c);if($n>127)throw new RuntimeException('fixture ASCII only');$out.=$n<32?sprintf('\\u%04x',$n):(('"'===$c||'\\'===$c)?'\\'.$c:$c);}return $out.'"';
 }
 if(is_int($value))return (string)$value;
 return true===$value?'true':(false===$value?'false':'null');
}
$packet=array('first'=>$first,'second'=>$second,'third'=>$third,'calls'=>$GLOBALS['getter_calls'],'selector'=>$GLOBALS['getter_selector']??null,'traps'=>$GLOBALS['traps'],'scalar_only'=>boundary_scalar_tree(array($first,$second,$third)),'json_available'=>function_exists('json_encode'));
if($scenario==='transport')$packet['transport']=array("quote'\"",'back\\slash',"line\nfeed","nul\0",null,false,7,'7');
echo boundary_json($packet);
}
