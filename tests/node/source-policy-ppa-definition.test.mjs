import assert from 'node:assert/strict';
import test from 'node:test';
import {readFileSync,mkdtempSync,writeFileSync,rmSync,existsSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join,resolve,sep} from 'node:path';
import {spawnSync} from 'node:child_process';
import {fileURLToPath,pathToFileURL} from 'node:url';
import {definitionImage} from '../support/ppa-definition-api-image.mjs';
import {DEFINITION_KIND,definitionRows,definitionHash,prepareDefinition,validateDefinitionPacket,definitionCompletion} from '../../scripts/ci/source-policy-ppa-definition-controller.mjs';

const rows=definitionRows(readFileSync(new URL('../../scripts/ci/source-policy-ppa-definition-catalog.php',import.meta.url),'utf8'));
const context={repository:'NichlasB/alynt-drime-backups-dashboard',ref:'refs/heads/master',actor:'NichlasB',job:'definitions',attempt:'1',run:'123',head:'a'.repeat(40),expected_head:'a'.repeat(40)};
const hashes=Array(6).fill('b'.repeat(64)),runtime={path:fileURLToPath(new URL('../../',import.meta.url)),build:'8.3.30',sha256:'c'.repeat(64)};
const prepared=()=>prepareDefinition(context,rows,hashes,runtime);
const positive=(row,status)=>{
  assert.equal(status,0);assert.equal(row.unavailable,undefined,'An always-unavailable owner is not a positive');
  assert.equal(row.scalar_only,true,'No object/resource may reach the test transport');
  assert.equal(row.packet.evidence_kind,DEFINITION_KIND);assert.equal(row.calls,2);
  assert.deepEqual(row.trace,['load','_wp_specialchars','_canonical_charset','alloptions','notoptions','blog_charset']);
  assert.equal(row.packet.points[0].phase,'empty-fixture-prepared');assert.equal(row.packet.points[1].phase,'warm-fixture-prepared');
  assert.deepEqual(row.packet.points.map(point=>point.cache),[{alloptions:null,options:null,notoptions:false,protected_cache:false},{alloptions:'UTF-8',options:'UTF-8',notoptions:false,protected_cache:false}]);
  assert.equal(row.packet.production_eligible,false);assert.equal(row.packet.native_execution_enabled,false);
  assert.ok(Buffer.byteLength(JSON.stringify(row.packet))<8192);assert.doesNotMatch(JSON.stringify(row.packet),/Reflection|wpdb|DO-NOT|[A-Z]:\\|\/tmp\//);
};
const refused=(row,status)=>{assert.equal(status,1);assert.equal(row.unavailable,true);};

test('fixed nine-file catalog retains exact order, byte sum and old six pin identities',()=>{
  assert.equal(rows.length,9);assert.equal(rows.reduce((n,row)=>n+row.size,0),901357);
  const old=readFileSync(new URL('../../scripts/ci/source-policy-ppa-boundary-source.php',import.meta.url),'utf8');
  for(const row of rows.filter(row=>!['plugin.php','option.php','class-wp-filter-sentinel.php'].includes(row.name)))assert.ok(old.includes(row.sha256));
  assert.throws(()=>definitionRows(''));assert.throws(()=>definitionRows(readFileSync(new URL('../../scripts/ci/source-policy-ppa-definition-catalog.php',import.meta.url),'utf8').replace('901357','1').replace('56475','56476')));
});
test('synthetic-only normal fixture programme is available, source-bound and scalar',()=>definitionImage(positive));
test('default CI test interpreter resolves to its actual binary before hashing, without PHP_BINARY override',()=>{
  const previous=process.env.PHP_BINARY;delete process.env.PHP_BINARY;
  try{definitionImage(positive);}finally{if(previous===undefined)delete process.env.PHP_BINARY;else process.env.PHP_BINARY=previous;}
});
test('closed context and complete source gate refuse BEFORE any synthetic source/getter executes',()=>{
  for(const scenario of ['registry','symbol','function','autoload','ABSPATH','WPINC','MULTISITE','SUBDOMAIN_INSTALL','VHOST','SUNRISE','DOMAIN_CURRENT_SITE','PATH_CURRENT_SITE','SITE_ID_CURRENT_SITE','BLOG_ID_CURRENT_SITE','prior-include','job','head','runtime','marker','helper-drift','source-tamper','extra-member'])definitionImage((row,status)=>{refused(row,status);assert.equal(row.calls,0);assert.deepEqual(row.trace,[]);},{scenario});
  definitionImage((row,status)=>{refused(row,status);assert.deepEqual(row.trace,[]);},{rebind:false});
});
test('ordered include, normal registration, literal fixture writes and original shared expiry are enforced',()=>{
  for(const scenario of ['wrong-delta','wrong-hook','fixture-false','wrong-cache','expiry','deferred-call'])definitionImage(refused,{scenario});
});
test('worker import is inert and no ordinary CI, bootstrap or native entry selects genuine definitions',()=>{
  const worker=fileURLToPath(new URL('../../scripts/ci/source-policy-ppa-definition-worker.php',import.meta.url)).replaceAll('\\','/');
  const result=spawnSync(process.env.PHP_BINARY??'php',['-n','-r',`ob_start();require '${worker}';if(ob_get_clean()!==''||class_exists('ADBP_Genuine_Definition_Owner',false))exit(1);echo 'inert';`],{encoding:'utf8',timeout:15000});
  assert.equal(result.status,0,result.stderr);assert.equal(result.stdout,'inert');
  const ordinary=readFileSync(new URL('../../.github/workflows/ci.yml',import.meta.url),'utf8');assert.doesNotMatch(ordinary,/definition-worker|core-definitions|definition-controller/);
  const manual=readFileSync(new URL('../../.github/workflows/source-policy-ppa-core-definitions.yml',import.meta.url),'utf8');
  assert.match(manual,/workflow_dispatch:/);assert.doesNotMatch(manual,/^  (push|pull_request|schedule):/m);assert.match(manual,/--prepare-only/);assert.doesNotMatch(manual,/--definition-fixtures|curl|wget/);
});
test('preparation has no execution grant; job, exact-head and runtime descriptions are closed',()=>{
  assert.equal(prepared().execution_enabled,false);
  for(const [key,value]of [['repository','foreign'],['job','test'],['head','d'.repeat(40)],['attempt','2'],['run','0'],['extra','ready']])assert.throws(()=>prepareDefinition({...context,[key]:value},rows,hashes,runtime));
  for(const change of [{path:'php'},{build:'8.5.12'},{sha256:'bad'},{extra:true}])assert.throws(()=>prepareDefinition(context,rows,hashes,{...runtime,...change}));
});
test('independent Python supervisor packet fixture agrees with the existing strict JS DATA validator',()=>{
  const file=fileURLToPath(new URL('../support/source_policy_definition_proof_test.py',import.meta.url));
  const child=spawnSync(process.env.ADBP_PYTHON??'python3',['-I','-S','-B',file,'--emit-packet'],{encoding:'utf8',timeout:15000,maxBuffer:16384});
  assert.equal(child.error,undefined);assert.equal(child.status,0,child.stderr);assert.equal(child.stderr,'');
  assert.equal(validateDefinitionPacket(child.stdout,prepared(),rows).evidence_kind,DEFINITION_KIND);
  const row=JSON.parse(child.stdout);row.production_eligible=true;assert.throws(()=>validateDefinitionPacket(JSON.stringify(row),prepared(),rows));
});

// Distinct DATA-only controller fixture, NOT a materialized-source or physical observation.
function packet(){
  const prep=prepared(),slots=['option_blog_charset','pre_option_blog_charset','pre_option','default_option_blog_charset','pre_wp_load_alloptions','pre_cache_alloptions','alloptions','all','wp_autoload_values_to_autoload'];
  return {model:'ppa-definition-worker-v1',evidence_kind:DEFINITION_KIND,job:{run:prep.run,head:prep.head},helper:prep.helper,runtime:prep.runtime,core:prep.core,points:['empty-fixture-prepared','warm-fixture-prepared'].map((phase,i)=>({phase,cache:{alloptions:i?'UTF-8':null,options:i?'UTF-8':null,notoptions:false,protected_cache:false},hooks:slots.map((name,n)=>({name,callbacks:n?[]:['_wp_specialchars','_canonical_charset'].map((name,k)=>({name,priority:10,accepted_args:1,source:'core/wp-includes/'+['formatting.php','functions.php'][k],digest:rows.find(row=>row.name===['formatting.php','functions.php'][k]).sha256}))}))})),elapsed_ns:1000,physical_boundary_verified:false,registration_lifetime_verified:false,effective_charset_observed:false,consumer_closure_verified:false,dependency_closure_verified:false,native_execution_enabled:false,production_eligible:false};
}
const observed=wire=>({exit:0,eof:true,reaped:true,sources_unchanged:true,cleanup_verified:true,phase_ms:10,job_ms:20,stdout_total:Buffer.byteLength(wire),stderr_total:0});
test('strict packet and independent completion DATA joins reject replay, drift, extra/old kinds, late/partial/unclean completion',()=>{
  const wire=JSON.stringify(packet());assert.equal(validateDefinitionPacket(wire,prepared(),rows).evidence_kind,DEFINITION_KIND);
  const finish=definitionCompletion(prepared(),rows);assert.equal(finish(wire,observed(wire)).physical_qualification_verified,false);assert.throws(()=>finish(wire,observed(wire)));
  const changes=[row=>row.evidence_kind='isolated-api',row=>row.production_eligible=true,row=>row.helper='0'.repeat(64),row=>row.job.head='0'.repeat(40),row=>row.extra=true,row=>row.points[0].phase='after-bootstrap-before-owner',row=>row.points[0].cache.options={},row=>row.points[1].hooks[0].callbacks[1].accepted_args=2,row=>row.elapsed_ns=60000000000,row=>row.points.reverse()];
  for(const change of changes){const row=packet();change(row);assert.throws(()=>validateDefinitionPacket(JSON.stringify(row),prepared(),rows));}
  for(const change of [{exit:1},{eof:false},{reaped:false},{sources_unchanged:false},{cleanup_verified:false},{phase_ms:60000},{job_ms:570000},{stdout_total:8193},{stderr_total:1},{extra:true}])assert.throws(()=>definitionCompletion(prepared(),rows)(wire,{...observed(wire),...change}));
  assert.throws(()=>validateDefinitionPacket(wire+' '.repeat(8192),prepared(),rows));
});
test('new PHP guards have assertion-killed source-backed controls, not parser failures',()=>{
  const controls=[
    ['definition-context',"getenv( $key ) !== $value",'false','job', (row,status)=>{refused(row,status);assert.deepEqual(row.trace,[]);}],
    ['definition-context',"getenv( 'ADBP_EXPECTED_HEAD' ) !== $head",'false','head',refused],
    ['definition-context',"defined( $selector )",'false','SUBDOMAIN_INSTALL',refused],
    ['definition-context',"array_key_exists( $key, $GLOBALS )",'false','registry',refused],
    ['definition-context',"|| spl_autoload_functions()",'|| false','autoload',refused],
    ['definition-context',"hash_file( 'sha256', $file ) !== $pin[1]",'false','source-tamper',refused],
    ['definition-owner',"array_values( $this->binding['sources'] ) !== $delta",'false','wrong-delta',refused],
    ['definition-context',"hrtime( true ) - $this->started >= 60000000000",'false','expiry',refused],
    ['definition-owner',"$empty = $this->capture( 'empty-fixture-prepared' );","throw new RuntimeException( 'always-unavailable-control' );",'',positive],
  ];
  let killed=0;
  for(const [part,before,after,scenario,check]of controls){assert.throws(()=>definitionImage(check,{scenario,mutation:[part,before,after]}),error=>error.code==='ERR_ASSERTION',part+': '+before);++killed;}
  assert.equal(killed,9);
});

test('controller schema, shared output/phase credit, cleanup and replay guards are assertion-killed',async()=>{
  const source=readFileSync(new URL('../../scripts/ci/source-policy-ppa-definition-controller.mjs',import.meta.url),'utf8');
  const controls=[
    ["row.evidence_kind===DEFINITION_KIND",'true',api=>{const row=packet();row.evidence_kind='isolated-api';assert.throws(()=>api.validateDefinitionPacket(JSON.stringify(row),prepared(),rows));}],
    ["flags.every(key=>row[key]===false)",'true',api=>{const row=packet();row.production_eligible=true;assert.throws(()=>api.validateDefinitionPacket(JSON.stringify(row),prepared(),rows));}],
    ["Buffer.byteLength(wire)<=DEFINITION_LIMITS.receipt",'true',api=>assert.throws(()=>api.validateDefinitionPacket(JSON.stringify(packet())+' '.repeat(8192),prepared(),rows))],
    ["observed.phase_ms<DEFINITION_LIMITS.phase",'true',api=>{const wire=JSON.stringify(packet());assert.throws(()=>api.definitionCompletion(prepared(),rows)(wire,{...observed(wire),phase_ms:60000,job_ms:60001}));}],
    ["['eof','reaped','sources_unchanged','cleanup_verified'].every(key=>observed[key]===true)",'true',api=>{const wire=JSON.stringify(packet());assert.throws(()=>api.definitionCompletion(prepared(),rows)(wire,{...observed(wire),cleanup_verified:false}));}],
    ["requireFact(!consumed);",'',api=>{const wire=JSON.stringify(packet()),finish=api.definitionCompletion(prepared(),rows);finish(wire,observed(wire));assert.throws(()=>finish(wire,observed(wire)));}],
  ];
  let killed=0;
  for(const [before,after,check]of controls){
    const owned=mkdtempSync(join(tmpdir(),'adb-definition-control-'));
    try{
      assert.ok(resolve(owned).startsWith(resolve(tmpdir())+sep+'adb-definition-control-'));assert.ok(source.includes(before));
      const file=join(owned,'controller.mjs');writeFileSync(file,source.replace(before,after));
      const api=await import(pathToFileURL(file).href); // Import failure is NOT an assertion kill.
      assert.throws(()=>check(api),error=>error.code==='ERR_ASSERTION',before);++killed;
    }finally{rmSync(owned,{recursive:true,force:false});assert.equal(existsSync(owned),false);}
  }
  assert.equal(killed,6);
});
