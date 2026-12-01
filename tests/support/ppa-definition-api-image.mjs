import assert from 'node:assert/strict';
import {readFileSync,writeFileSync,mkdtempSync,mkdirSync,rmSync,existsSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,resolve,sep,isAbsolute} from 'node:path';
import {fileURLToPath} from 'node:url';
import {spawnSync} from 'node:child_process';
import {DEFINITION_HELPERS,definitionHash} from '../../scripts/ci/source-policy-ppa-definition-controller.mjs';

const root=fileURLToPath(new URL('../../',import.meta.url));
const source=part=>readFileSync(join(root,'scripts/ci/source-policy-ppa-'+part+'.php'),'utf8');
const interpreters=new Map();
function testInterpreter(){
  const command=process.env.PHP_BINARY??'php';
  if(!interpreters.has(command)){
    // Resolve the existing trusted TEST tool once; no candidate selection/fallback.
    const probe=spawnSync(command,['-n','-r','echo PHP_BINARY;'],{encoding:'utf8',timeout:5000,maxBuffer:4096});
    if(probe.error||probe.status!==0||probe.stderr||!isAbsolute(probe.stdout))throw new Error('Test interpreter identity unavailable');
    interpreters.set(command,probe.stdout);
  }
  return interpreters.get(command);
}

// Test-only decoder for PHP serialize's bounded scalar/array subset. Never eval/unserialize.
function scalarPacket(wire){
  let at=0,nodes=0;
  const until=delimiter=>{const end=wire.indexOf(delimiter,at);assert.ok(end>=at);const result=wire.slice(at,end);at=end+delimiter.length;return result;};
  const parse=(depth=0)=>{
    assert.ok(++nodes<2000&&depth<16);const kind=wire[at++];
    if(kind==='N'){assert.equal(wire[at++],';');return null;}
    assert.equal(wire[at++],':');
    if(kind==='s'){const size=Number(until(':'));assert.equal(wire[at++],'"');const value=wire.slice(at,at+size);at+=size;assert.equal(wire.slice(at,at+2),'";');at+=2;return value;}
    if(kind==='a'){
      const count=Number(until(':'));assert.ok(count<=64);assert.equal(wire[at++],'{');const pairs=[];
      for(let i=0;i<count;i++)pairs.push([parse(depth+1),parse(depth+1)]);
      assert.equal(wire[at++],'}');return pairs.every(([key],i)=>key===i)?pairs.map(([,value])=>value):Object.fromEntries(pairs);
    }
    assert.ok(kind==='b'||kind==='i','No objects/resources in private packet');const value=Number(until(';'));return kind==='b'?value===1:value;
  };
  const row=parse();assert.equal(at,wire.length);return row;
}

export function definitionImage(check,{scenario='',mutation=null,rebind=true}={}){
  const owned=mkdtempSync(join(tmpdir(),'adb-definition-api-'));
  const originals=Object.fromEntries(DEFINITION_HELPERS.map(part=>[part,source(part)]));
  const confined=()=>assert.ok(resolve(owned).startsWith(resolve(tmpdir())+sep+'adb-definition-api-'));
  confined();
  try{
    const proof=join(owned,'proof/scripts/ci'),core=join(owned,'core/wp-includes');mkdirSync(proof,{recursive:true});mkdirSync(core,{recursive:true});
    const fixtures={
      'load.php':"<?php $GLOBALS['synthetic_trace'][]='load'; function is_multisite(){return MULTISITE;}",
      'plugin.php':"<?php require __DIR__.'/class-wp-hook.php'; require __DIR__.'/class-wp-filter-sentinel.php'; foreach(array('wp_filter','wp_actions','wp_filters','wp_current_filter') as $key)$GLOBALS[$key]=array(); function add_filter($tag,$callback,$priority,$arity){$GLOBALS['synthetic_trace'][]=$callback; if(!isset($GLOBALS['wp_filter'][$tag]))$GLOBALS['wp_filter'][$tag]=new WP_Hook();$GLOBALS['wp_filter'][$tag]->add_filter($callback,$priority,$arity);}",
      'class-wp-hook.php':"<?php final class WP_Hook {public $callbacks=array(); public function add_filter($callback,$priority,$arity){$this->callbacks[$priority][$callback]=array('function'=>$callback,'accepted_args'=>$arity);}}",
      'class-wp-filter-sentinel.php':"<?php final class WP_Filter_Sentinel {}",
      'formatting.php':"<?php function _wp_specialchars(){throw new RuntimeException('DO-NOT-INVOKE');}",
      'functions.php':"<?php require ABSPATH.WPINC.'/option.php'; function _canonical_charset(){throw new RuntimeException('DO-NOT-INVOKE');}",
      'option.php':"<?php function get_option(){throw new RuntimeException('DO-NOT-READ');}",
      'cache.php':"<?php require_once ABSPATH.WPINC.'/class-wp-object-cache.php';function wp_cache_init(){$GLOBALS['wp_object_cache']=new WP_Object_Cache();}function wp_cache_set($key,$data,$group){$GLOBALS['synthetic_trace'][]=$key;return $GLOBALS['wp_object_cache']->set($key,$data,$group);}",
      'class-wp-object-cache.php':"<?php class WP_Object_Cache {private $cache=array();public $cache_hits=0;public $cache_misses=0;public function __construct(){if(is_multisite())throw new RuntimeException('forbidden');}public function __get($key){++$GLOBALS['synthetic_calls'];return $this->$key;}public function set($key,$data,$group){$this->cache[$group][$key]=$data;return true;}}",
    };
    if(scenario==='wrong-delta')fixtures['plugin.php']=fixtures['plugin.php'].replace("require __DIR__.'/class-wp-hook.php'; require __DIR__.'/class-wp-filter-sentinel.php';","require __DIR__.'/class-wp-filter-sentinel.php'; require __DIR__.'/class-wp-hook.php';");
    if(scenario==='wrong-hook')fixtures['plugin.php']=fixtures['plugin.php'].replace('$priority,$arity);','$priority,2);');
    if(scenario==='fixture-false')fixtures['class-wp-object-cache.php']=fixtures['class-wp-object-cache.php'].replace('return true;','return false;');
    if(scenario==='wrong-cache')fixtures['class-wp-object-cache.php']=fixtures['class-wp-object-cache.php'].replace('$data;return true;',"($key==='blog_charset'?'utf-8':$data);return true;");
    if(scenario==='deferred-call')fixtures['class-wp-object-cache.php']=fixtures['class-wp-object-cache.php'].replace('if(is_multisite())',"get_option('forbidden');if(is_multisite())");
    const copies={...originals};
    if(rebind)for(const [name,bytes] of Object.entries(fixtures)){
      const pattern=new RegExp(`('${name.replaceAll('.','\\.')}'+\\s*=> array\\( )\\d+(, ')[a-f0-9]{64}(' \\))`);
      assert.match(copies['definition-catalog'],pattern);copies['definition-catalog']=copies['definition-catalog'].replace(pattern,(_,a,b,c)=>a+Buffer.byteLength(bytes)+b+definitionHash(bytes)+c);
    }
    // Transport ONLY is test-rebound: PHP7.4 -n has no optional JSON. Actual owner/gates unchanged.
    const scalarTransport=`serialize( (static function($packet){$scalar=null;$scalar=static function($value,$depth=0)use(&$scalar){if($depth>12||is_object($value)||is_resource($value))return false;if(is_array($value)){if(count($value)>64)return false;foreach($value as $item)if(!$scalar($item,$depth+1))return false;}return true;};$safe=$scalar($packet);return array('packet'=>$safe?$packet:null,'scalar_only'=>$safe,'calls'=>$GLOBALS['synthetic_calls']??0,'trace'=>$GLOBALS['synthetic_trace']??array());})($packet) )`;
    copies['definition-worker']=copies['definition-worker'].replace("! function_exists( 'json_encode' )","false").replace('json_encode( $packet, JSON_THROW_ON_ERROR )',scalarTransport).replace("fwrite( STDERR, 'definition-refused' );","echo serialize( array( 'unavailable' => true, 'calls' => $GLOBALS['synthetic_calls'] ?? 0, 'trace' => $GLOBALS['synthetic_trace'] ?? array() ) );");
    let prelude="$GLOBALS['synthetic_calls']=0;";
    if(scenario==='registry')prelude+="$GLOBALS['wp_filter']=null;";
    if(scenario==='symbol')prelude+='class wpdb {}';
    if(scenario==='function')prelude+='function forbidden_fixture_symbol(){}';
    if(scenario==='autoload')prelude+='spl_autoload_register(static function($name){throw new RuntimeException("autoload");});';
    if(scenario==='ABSPATH')prelude+="define('ABSPATH','unused');";
    if(scenario==='WPINC')prelude+="define('WPINC','wp-includes');";
    if(scenario==='MULTISITE')prelude+="define('MULTISITE',false);";
    if(['SUBDOMAIN_INSTALL','VHOST','SUNRISE','DOMAIN_CURRENT_SITE','PATH_CURRENT_SITE','SITE_ID_CURRENT_SITE','BLOG_ID_CURRENT_SITE'].includes(scenario))prelude+=`define('${scenario}',false);`;
    if(scenario==='prior-include'){writeFileSync(join(owned,'prior.php'),'<?php /* deliberately inert */');prelude+="require dirname(__DIR__,3).'/prior.php';";}
    if(scenario==='expiry')copies['definition-context']=copies['definition-context'].replace('$this->started = hrtime( true );','$this->started = hrtime( true ) - 60000000000;');
    copies['definition-worker']=copies['definition-worker'].replace('<?php','<?php '+prelude);
    if(mutation){const [part,before,after]=mutation;assert.ok(copies[part].includes(before));copies[part]=copies[part].replace(before,after);}
    for(const [name,bytes]of Object.entries(fixtures))writeFileSync(join(core,name),bytes);
    if(scenario==='source-tamper')writeFileSync(join(core,'load.php'),fixtures['load.php'].replace("'load'","'LOAD'"));
    if(scenario==='extra-member')writeFileSync(join(core,'extra.php'),'<?php throw new RuntimeException("never load");');
    for(const [part,bytes]of Object.entries(copies))writeFileSync(join(proof,'source-policy-ppa-'+part+'.php'),bytes);
    const helper=definitionHash(DEFINITION_HELPERS.map(part=>definitionHash(copies[part])).join('\n'));
    const php=testInterpreter();const runtime=definitionHash(readFileSync(php));
    const head='a'.repeat(40),run='123';
    writeFileSync(join(owned,'.definition-owner'),`genuine-core-definitions-hosttest-v1\n${run}\n${head}\n${runtime}\n${helper}\n`);
    if(scenario==='marker')writeFileSync(join(owned,'.definition-owner'),'wrong');
    if(scenario==='helper-drift')writeFileSync(join(proof,'source-policy-ppa-boundary-fields.php'),copies['boundary-fields']+' ');
    const env={SYSTEMROOT:process.env.SYSTEMROOT??'',WINDIR:process.env.WINDIR??'',GITHUB_ACTIONS:'true',GITHUB_REPOSITORY:'NichlasB/alynt-drime-backups-dashboard',GITHUB_JOB:'definitions',GITHUB_REF:'refs/heads/master',GITHUB_ACTOR:'NichlasB',GITHUB_RUN_ATTEMPT:'1',GITHUB_RUN_ID:run,GITHUB_SHA:head,ADBP_EXPECTED_HEAD:head,ADBP_HELPER_IDENTITY:helper,ADBP_RUNTIME_HASH:runtime};
    if(scenario==='job')env.GITHUB_JOB='test';if(scenario==='head')env.ADBP_EXPECTED_HEAD='b'.repeat(40);if(scenario==='runtime')env.ADBP_RUNTIME_HASH='0'.repeat(64);
    const result=spawnSync(php,['-n','-d','memory_limit=128M','-d','disable_functions=json_encode,json_decode',join(proof,'source-policy-ppa-definition-worker.php'),'--definition-fixtures'],{encoding:'utf8',env,timeout:15000,maxBuffer:16384});
    if(result.error||result.stderr||![0,1].includes(result.status))throw new Error('Synthetic definition child failed: '+result.stderr+result.stdout);
    const row=scalarPacket(result.stdout);return check(row,result.status);
  }finally{
    for(const part of DEFINITION_HELPERS)assert.equal(source(part),originals[part],'Shipped helper unchanged');
    confined();rmSync(owned,{recursive:true,force:false});assert.equal(existsSync(owned),false,'Exact owned synthetic image removed');
  }
}
