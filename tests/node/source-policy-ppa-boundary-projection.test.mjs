import assert from 'node:assert/strict';
import test from 'node:test';
import {spawnSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {boundaryImage} from '../support/ppa-boundary-api-image.mjs';

test('fixture discovery/import and unowned direct CLI stay inert, including declarations',()=>{
  const file=fileURLToPath(new URL('../support/ppa-boundary-api-runner.php',import.meta.url)).replaceAll('\\','/').replaceAll("'","\\'");
  for(const prelude of ['',"define('ABSPATH','unused');"]){
    const result=spawnSync(process.env.PHP_BINARY??'php',['-n','-r',prelude+`ob_start();require '${file}';$out=ob_get_clean();if($out!==''||class_exists('Boundary_Trap',false)||function_exists('boundary_scalar_tree')||isset($GLOBALS['getter_calls']))exit(1);echo 'inert';`],{encoding:'utf8',timeout:15000,maxBuffer:16384});
    assert.equal(result.error,undefined);assert.equal(result.status,0,result.stderr+result.stdout);assert.equal(result.stdout,'inert');
  }
  const direct=spawnSync(process.env.PHP_BINARY??'php',['-n',file,'positive'],{encoding:'utf8',timeout:15000,maxBuffer:16384});
  assert.equal(direct.status,0,direct.stderr);assert.equal(direct.stdout,'');
});

const available=row=>{
  assert.equal(row.first.unavailable,undefined,'An always-unavailable owner is not a positive');
  assert.equal(row.first.model,'ppa-private-boundary-api-v1');assert.equal(row.first.evidence_kind,'isolated-api');
  assert.deepEqual(Object.keys(row.first),['model','evidence_kind','origin','phase','at','source_identity','cache','hooks','physical_boundary_verified','registration_lifetime_verified','effective_charset_observed','consumer_closure_verified','dependency_closure_verified','native_execution_enabled','production_eligible']);
  assert.equal(row.scalar_only,true,'PHP output has no objects/resources before JSON encoding');
  assert.equal(row.json_available,false,'JSON-free PHP 7.4 child compatibility is exercised on every runtime');
  assert.equal(row.second.unavailable,undefined);assert.equal(row.third.unavailable,true);
  assert.equal(row.calls,2);assert.equal(row.selector,'cache');assert.equal(row.traps,0);
  assert.equal(row.first.hooks.length,9);
  for(const key of ['physical_boundary_verified','registration_lifetime_verified','effective_charset_observed','consumer_closure_verified','dependency_closure_verified','native_execution_enabled','production_eligible'])assert.equal(row.first[key],false,key);
  assert.ok(Buffer.byteLength(JSON.stringify(row.first))<8192);
  const scalarTree=value=>{assert.notEqual(typeof value,'function');assert.ok(value===null||typeof value!=='object'||Array.isArray(value)||Object.getPrototypeOf(value)===Object.prototype);if(value&&typeof value==='object')for(const part of Object.values(value))scalarTree(part);};
  scalarTree(row.first);assert.doesNotMatch(JSON.stringify(row),/DO-NOT-EXPORT|protected magic|Reflection|Boundary_Trap/);
};
const refused=(row,calls)=>{assert.equal(row.first.unavailable,true);assert.equal(row.second.unavailable,true,'Refusal poisons owner');assert.equal(row.calls,calls);assert.equal(row.traps,0);assert.equal(row.scalar_only,true);};

test('JSON-free test transport preserves fixed ASCII quotes, slashes, controls and scalar types',()=>boundaryImage(run=>{
  const row=run('transport');available(row);assert.deepEqual(row.transport,[`quote'"`,'back\\slash','line\nfeed','nul\0',null,false,7,'7']);
}));

test('real adapter API positives for all roles, narrow results and exact single literal getter per snapshot',()=>boundaryImage(run=>{
  for(const scenario of ['positive','installer','initializer','empty']){const row=run(scenario);available(row);assert.deepEqual(row.first.cache,{alloptions:scenario==='empty'?null:'UTF-8',options:scenario==='empty'?null:'UTF-8',notoptions:false,protected_cache:false});}
}));
test('source, object, counter, hook and phase guards run before any getter',()=>boundaryImage(run=>{
  for(const scenario of ['foreign','subclass','counter-type','counter-string','counter-unset','source-tamper','source-same-size','helper-over-limit','hook-foreign','hook-null','hook-extra','hook-missing','hook-priority','hook-order','hook-arity','hook-closure','hook-alias','hook-registry','hook-unset','wrong-phase','expired','early','real-context'])refused(run(scenario),0);
}));
test('origin is closed, typed, immutable DATA with unchanged deadline/cleanup credit',()=>boundaryImage(run=>{
  for(const scenario of ['old-origin','wrong-head','origin-extra','origin-alias','over-budget','cleanup-credit','wrong-exchange'])refused(run(scenario),0);
}));
test('malformed/aliased cache containers and protected membership fail without invoking payloads',()=>boundaryImage(run=>{
  for(const scenario of ['root-object','options-null','options-false','options-object','all-null','all-object','not-false','not-object','charset-null','charset-object','charset-lower','negative-cache','protected','sentinel','protected-negative','options-alias','charset-alias','counter-drift','object-drift','getter-throws'])refused(run(scenario),1);
}));
test('metadata rejects private counters, by-reference getters and private hook fields before magic access',()=>{
  for(const variant of ['private-counter','reference-getter','private-hook','callback-source','class-source','size-pin'])boundaryImage(run=>refused(run(variant),0),{variant});
});
test('replay, time reversal and helper-byte drift poison terminal completion without another getter',()=>boundaryImage(run=>{
  for(const scenario of ['replay','backwards','source-drift']){const row=run(scenario);assert.equal(row.first.unavailable,undefined);assert.equal(row.second.unavailable,true);assert.equal(row.third.unavailable,true);assert.equal(row.calls,1);}
}));
test('shipped pins cannot accept the synthetic source image without explicit API-only rebinding',()=>boundaryImage(run=>refused(run('positive'),0),{rebind:false}));

const mutants=[
 ['always-unavailable','projection',"$cache_fields = $this->cache_fields( $cache->__get( 'cache' ) );","throw new RuntimeException( 'control' );",'positive',available],
 ['origin-head','projection',"$origin['head'] !== $origin['expected_head']","false",'wrong-head',row=>refused(row,0)],
 ['origin-domain','projection',"'ppa-boundary-api-origin-v1' !== $origin['model']","false",'old-origin',row=>refused(row,0)],
 ['budget','projection',"$origin['deadline'] - $origin['start'] > 60000","false",'over-budget',row=>refused(row,0)],
 ['api-only','projection',"defined( 'ABSPATH' ) || class_exists( 'wpdb', false )","false",'real-context',row=>refused(row,0)],
 ['single-use','projection',"$this->point > 1","false",'positive',available],
 ['origin-alias','projection',"! $this->plain_entry( $origin, $key )","false",'origin-alias',row=>refused(row,0)],
 ['time','projection',"$at >= $this->origin['deadline']","false",'expired',row=>refused(row,0)],
 ['phase','projection',"( 0 === $this->point ? $this->first_point() : 'after-stock-shutdown' ) !== $phase","false",'wrong-phase',row=>refused(row,0)],
 ['source-pin','source',"hash_file( 'sha256', $file ) !== $pin[1]","false",'source-same-size',row=>refused(row,0)],
 ['source-size','source',"filesize( $file ) !== $pin[0]","false",'size-pin',row=>refused(row,0),'size-pin'],
 ['helper-limit','source',"filesize( $file ) > 65536","false",'helper-over-limit',row=>refused(row,0)],
 ['exact-class','source',"'WP_Object_Cache' !== get_class( $cache )","false",'subclass',row=>refused(row,0)],
 ['reference-getter','source',"! $getter->returnsReference()","true",'reference-getter',row=>refused(row,0),'reference-getter'],
 ['initialized-counter','source',"$class->getProperty( 'cache_hits' )->isInitialized( $cache )","true",'counter-unset',row=>refused(row,0)],
 // PHP7.4 also denies private isInitialized metadata: remove BOTH barriers only in this negative image.
 ['public-counter','source',["$this->public_property( $class, 'cache_hits' )","$class->getProperty( 'cache_hits' )->isInitialized( $cache )"],['true','true'],'private-counter',row=>refused(row,0),'private-counter'],
 ['typed-counter','projection',"! is_int( $hits )","false",'counter-string',row=>refused(row,0)],
 ['hook-order','fields',"array( '_wp_specialchars', '_canonical_charset' ) !== array_keys( $entries[10] )","false",'hook-order',row=>refused(row,0)],
 ['hook-arity','fields',"1 !== $entry['accepted_args']","false",'hook-arity',row=>refused(row,0)],
 ['empty-hooks','fields',"0 !== count( $entries )","false",'hook-extra',row=>refused(row,0)],
 ['callback-source','fields',"str_replace( '\\\\', '/', ( new ReflectionFunction( $name ) )->getFileName() ) !== $sources[ $file ]","false",'callback-source',row=>refused(row,0),'callback-source'],
 ['alias','fields',"return null === ReflectionReference::fromArrayElement( $map, $key );","return true;",'charset-alias',row=>refused(row,1)],
 ['protected','fields',"array_key_exists( $key, $selected )","false",'protected',row=>refused(row,1)],
 ['negative-cache','fields',"array_key_exists( 'blog_charset', $not )","false",'negative-cache',row=>refused(row,1)],
 ['null-not-absence','fields',"! is_array( $backing['options'] )","false",'options-null',row=>refused(row,1)],
 ['literal-selector','projection',"$cache->__get( 'cache' )","$cache->__get( 'options' )",'positive',available],
 ['no-object-output','projection',"'cache'                          => $cache_fields,","'cache'                          => $cache,",'positive',available],
 ['counter-drift','projection',"$cache->cache_hits !== $hits","false",'counter-drift',row=>refused(row,1)],
 ['object-drift','projection',"( $GLOBALS['wp_object_cache'] ?? null ) !== $cache","false",'object-drift',row=>refused(row,1)],
 ['source-drift','projection',"null !== $this->sources && $this->sources !== $sources","false",'source-drift',row=>{assert.equal(row.second.unavailable,true);assert.equal(row.calls,1);}],
];
test('source-backed semantic controls must be assertion-killed, never parser/import failures',()=>{
  let killed=0;
  for(const [name,part,before,after,scenario,check,variant]of mutants){
    assert.throws(()=>boundaryImage(run=>check(run(scenario)),{variant,mutation:[part,before,after]}),error=>error.code==='ERR_ASSERTION',name);++killed;
  }
  assert.equal(killed,30);
});
