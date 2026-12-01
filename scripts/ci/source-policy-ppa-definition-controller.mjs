// Preparation/DATA joins only. No acquisition, subprocess launcher or core loading.
import {readFileSync,realpathSync,lstatSync} from 'node:fs';
import {createHash} from 'node:crypto';
import {execFileSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {isAbsolute,join} from 'node:path';

export const DEFINITION_KIND='genuine-core-definitions-hosttest-v1';
export const DEFINITION_LIMITS=Object.freeze({job:600000,phase:60000,cleanup:30000,child:15000,receipt:8192,diagnostic:65536,heap:'128M'});
export const DEFINITION_HELPERS=Object.freeze(['boundary-source','boundary-fields','definition-catalog','definition-context','definition-owner','definition-worker']);
export const definitionHash=bytes=>createHash('sha256').update(bytes).digest('hex');
const requireFact=(value)=>{if(!value)throw new Error('definition-admission-refused');};
const exact=(value,keys)=>value!==null&&typeof value==='object'&&!Array.isArray(value)&&Object.keys(value).join('|')===keys.join('|');
const flags=['physical_boundary_verified','registration_lifetime_verified','effective_charset_observed','consumer_closure_verified','dependency_closure_verified','native_execution_enabled','production_eligible'];

// Parse only fixed rows as DATA; never evaluate PHP to obtain the manifest.
export function definitionRows(catalog){
  requireFact(typeof catalog==='string'&&Buffer.byteLength(catalog)<=65536);
  const rows=[...catalog.matchAll(/'([a-z-]+\.php)'\s*=> array\( (\d+), '([a-f0-9]{64})' \)/g)].map(([,name,size,sha256])=>({name,size:Number(size),sha256}));
  requireFact(rows.map(row=>row.name).join('|')==='load.php|plugin.php|class-wp-hook.php|class-wp-filter-sentinel.php|formatting.php|functions.php|option.php|cache.php|class-wp-object-cache.php');
  requireFact(rows.reduce((total,row)=>total+row.size,0)===901357);
  return rows;
}

// A prepared descriptor is NOT authority to execute. The entry deliberately has no launcher.
export function prepareDefinition(context,rows,helperHashes,runtime){
  requireFact(exact(context,['repository','ref','actor','job','attempt','run','head','expected_head']));
  requireFact(context.repository==='NichlasB/alynt-drime-backups-dashboard'&&context.ref==='refs/heads/master'&&context.actor==='NichlasB'&&context.job==='definitions'&&context.attempt==='1');
  requireFact(typeof context.run==='string'&&typeof context.head==='string'&&/^[1-9][0-9]{0,19}$/.test(context.run)&&/^[a-f0-9]{40}$/.test(context.head)&&context.head===context.expected_head);
  requireFact(Array.isArray(helperHashes)&&helperHashes.length===6&&helperHashes.every(hash=>typeof hash==='string'&&/^[a-f0-9]{64}$/.test(hash)));
  requireFact(exact(runtime,['path','build','sha256'])&&typeof runtime.path==='string'&&isAbsolute(runtime.path)&&typeof runtime.build==='string'&&/^8\.3\.\d+$/.test(runtime.build)&&/^[a-f0-9]{64}$/.test(runtime.sha256));
  // Rows must be the exact catalog shape, not an arbitrary extra member/programme.
  requireFact(Array.isArray(rows)&&rows.length===9&&rows.map(row=>row.name).join('|')==='load.php|plugin.php|class-wp-hook.php|class-wp-filter-sentinel.php|formatting.php|functions.php|option.php|cache.php|class-wp-object-cache.php'&&rows.every(row=>exact(row,['name','size','sha256'])&&Number.isSafeInteger(row.size)&&row.size>0&&typeof row.sha256==='string'&&/^[a-f0-9]{64}$/.test(row.sha256)));
  return Object.freeze({model:'ppa-definition-preparation-v1',evidence_kind:'prepared-data-only',execution_enabled:false,run:context.run,head:context.head,helper:definitionHash(helperHashes.join('\n')),runtime:runtime.sha256,core:definitionHash(rows.map(row=>row.sha256).join('\n'))});
}

// Strict DATA receipt validation; callers cannot turn it into a physical capability.
export function validateDefinitionPacket(wire,prepared,rows){
  requireFact(typeof wire==='string'&&Buffer.byteLength(wire)<=DEFINITION_LIMITS.receipt);
  const row=JSON.parse(wire);
  requireFact(exact(row,['model','evidence_kind','job','helper','runtime','core','points','elapsed_ns',...flags]));
  requireFact(row.model==='ppa-definition-worker-v1'&&row.evidence_kind===DEFINITION_KIND&&exact(row.job,['run','head'])&&row.job.run===prepared.run&&row.job.head===prepared.head);
  requireFact(['helper','runtime','core'].every(key=>row[key]===prepared[key])&&flags.every(key=>row[key]===false));
  requireFact(Number.isSafeInteger(row.elapsed_ns)&&row.elapsed_ns>=0&&row.elapsed_ns<DEFINITION_LIMITS.phase*1e6&&Array.isArray(row.points)&&row.points.length===2);
  const slots=['option_blog_charset','pre_option_blog_charset','pre_option','default_option_blog_charset','pre_wp_load_alloptions','pre_cache_alloptions','alloptions','all','wp_autoload_values_to_autoload'];
  for(let i=0;i<2;i++){
    const point=row.points[i];
    requireFact(exact(point,['phase','cache','hooks'])&&point.phase===['empty-fixture-prepared','warm-fixture-prepared'][i]);
    requireFact(exact(point.cache,['alloptions','options','notoptions','protected_cache'])&&point.cache.alloptions===(i?'UTF-8':null)&&point.cache.options===(i?'UTF-8':null)&&point.cache.notoptions===false&&point.cache.protected_cache===false);
    requireFact(Array.isArray(point.hooks)&&point.hooks.length===9);
    for(let n=0;n<9;n++){
      const hook=point.hooks[n];
      requireFact(exact(hook,['name','callbacks'])&&hook.name===slots[n]&&Array.isArray(hook.callbacks)&&hook.callbacks.length===(n===0?2:0));
      if(n===0)for(let k=0;k<2;k++){
        const callback=hook.callbacks[k],file=['formatting.php','functions.php'][k];
        requireFact(exact(callback,['name','priority','accepted_args','source','digest'])&&callback.name===['_wp_specialchars','_canonical_charset'][k]&&callback.priority===10&&callback.accepted_args===1&&callback.source==='core/wp-includes/'+file&&callback.digest===rows.find(source=>source.name===file).sha256);
      }
    }
  }
  return row;
}

// Single-use closure in the controller, not an exportable execution/ready ticket.
export function definitionCompletion(prepared,rows){
  let consumed=false;
  return (wire,observed)=>{
    requireFact(!consumed);consumed=true;
    requireFact(exact(observed,['exit','eof','reaped','sources_unchanged','cleanup_verified','phase_ms','job_ms','stdout_total','stderr_total']));
    requireFact(observed.exit===0&&['eof','reaped','sources_unchanged','cleanup_verified'].every(key=>observed[key]===true));
    requireFact(Number.isSafeInteger(observed.phase_ms)&&observed.phase_ms>=0&&observed.phase_ms<DEFINITION_LIMITS.phase&&Number.isSafeInteger(observed.job_ms)&&observed.job_ms>=observed.phase_ms&&observed.job_ms<DEFINITION_LIMITS.job-DEFINITION_LIMITS.cleanup);
    requireFact(Number.isSafeInteger(observed.stdout_total)&&observed.stdout_total>=Buffer.byteLength(wire)&&observed.stdout_total<=DEFINITION_LIMITS.receipt&&observed.stderr_total===0);
    validateDefinitionPacket(wire,prepared,rows);
    return Object.freeze({model:'ppa-definition-completion-data-v1',evidence_kind:'isolated-controller-data',physical_qualification_verified:false,execution_enabled:false,production_eligible:false});
  };
}

// Manual PREPARATION only: no acquisition/materialization/dispatch/worker execution.
if(process.argv[1]&&realpathSync(process.argv[1])===fileURLToPath(import.meta.url)){
  try{
    requireFact(process.argv.length===3&&process.argv[2]==='--prepare-only'&&process.env.GITHUB_ACTIONS==='true');
    const root=fileURLToPath(new URL('../../',import.meta.url));
    const head=execFileSync('git',['rev-parse','HEAD'],{cwd:root,encoding:'utf8'}).trim();
    requireFact(head===process.env.GITHUB_SHA&&execFileSync('git',['status','--porcelain'],{cwd:root,encoding:'utf8'}).trim()==='');
    const fixed=part=>join(root,'scripts/ci/source-policy-ppa-'+part+'.php');
    const helpers=DEFINITION_HELPERS.map(part=>{const file=fixed(part);requireFact(lstatSync(file).isFile()&&!lstatSync(file).isSymbolicLink()&&lstatSync(file).size<=65536);return definitionHash(readFileSync(file));});
    const rows=definitionRows(readFileSync(fixed('definition-catalog'),'utf8'));
    const runtime={path:process.env.ADBP_TEST_PHP,build:process.env.ADBP_TEST_BUILD,sha256:process.env.ADBP_TEST_SHA256};
    requireFact(lstatSync(runtime.path).isFile()&&realpathSync(runtime.path)===runtime.path&&definitionHash(readFileSync(runtime.path))===runtime.sha256);
    const prepared=prepareDefinition({repository:process.env.GITHUB_REPOSITORY,ref:process.env.GITHUB_REF,actor:process.env.GITHUB_ACTOR,job:process.env.GITHUB_JOB,attempt:process.env.GITHUB_RUN_ATTEMPT,run:process.env.GITHUB_RUN_ID,head,expected_head:process.env.ADBP_EXPECTED_HEAD},rows,helpers,runtime);
    console.log(JSON.stringify(prepared));
  }catch{process.stderr.write('definition-preparation-refused\n');process.exitCode=1;}
}
