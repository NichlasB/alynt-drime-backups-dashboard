import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {mkdtempSync,mkdirSync,readFileSync,writeFileSync,rmSync,existsSync} from 'node:fs';
import {join,resolve,sep} from 'node:path';
import {tmpdir} from 'node:os';
import {fileURLToPath} from 'node:url';
import {spawnSync} from 'node:child_process';

const root=fileURLToPath(new URL('../../',import.meta.url));
const names=['source','fields','projection'];
const pathFor=part=>`scripts/ci/source-policy-ppa-boundary-${part}.php`;
export const boundarySources=()=>names.map(part=>readFileSync(join(root,pathFor(part)),'utf8'));
const hash=bytes=>createHash('sha256').update(bytes).digest('hex');

// EXPLICIT API IMAGE: six source identity DATA rows are rebound to synthetic PHP
// definitions. No stock core is loaded. Control flow and admission guards stay intact.
export function boundaryImage(run,{variant='',mutation=null,rebind=true}={}){
  const originals=boundarySources(),owned=mkdtempSync(join(tmpdir(),'adb-boundary-api-'));
  const checked=()=>assert.ok(resolve(owned).startsWith(resolve(tmpdir())+sep+'adb-boundary-api-'));
  checked();
  try{
    const core=join(owned,'core/wp-includes'),proof=join(owned,'proof/scripts/ci');
    mkdirSync(core,{recursive:true});mkdirSync(proof,{recursive:true});
    writeFileSync(join(owned,'.boundary-api-image'),'owned-synthetic-only');
    let cache=`<?php
class WP_Object_Cache {
 private $cache; public $cache_hits=0; public $cache_misses=0;
 public function __construct($payload){$this->cache=$payload;}
 public function __get($name){
  ++$GLOBALS['getter_calls']; $GLOBALS['getter_selector']=$name;
  if($name!=='cache')return null;
  if($GLOBALS['scenario']==='counter-drift')++$this->cache_hits;
  if($GLOBALS['scenario']==='object-drift')$GLOBALS['wp_object_cache']=new self(array());
  if($GLOBALS['scenario']==='getter-throws')throw new RuntimeException('DO-NOT-EXPORT');
  return $this->$name;
 }
}
class Boundary_Subclass extends WP_Object_Cache {}
`;
    if(variant==='private-counter')cache=cache.replace('public $cache_hits','private $cache_hits');
    if(variant==='reference-getter')cache=cache.replace('function __get','function &__get');
    const fixtures={
      'class-wp-object-cache.php':cache,
      'cache.php':"<?php function wp_cache_get(){throw new RuntimeException('forbidden cache API');}",
      'load.php':"<?php function get_option(){throw new RuntimeException('forbidden option API');}",
      'class-wp-hook.php':"<?php final class WP_Hook {public $callbacks=array();}",
      'formatting.php':"<?php function _wp_specialchars(){++$GLOBALS['traps'];throw new RuntimeException('callback executed');}",
      'functions.php':"<?php function _canonical_charset(){++$GLOBALS['traps'];throw new RuntimeException('callback executed');}",
    };
    if(variant==='private-hook')fixtures['class-wp-hook.php']=fixtures['class-wp-hook.php'].replace('public $callbacks','private $callbacks');
    if(variant==='callback-source'){
      fixtures['load.php']+=fixtures['functions.php'].replace('<?php','');fixtures['functions.php']='<?php /* wrong defining file */';
    }
    if(variant==='class-source'){
      fixtures['load.php']+=fixtures['class-wp-object-cache.php'].replace('<?php','');fixtures['class-wp-object-cache.php']='<?php /* wrong defining file */';
    }
    for(const [name,bytes]of Object.entries(fixtures))writeFileSync(join(core,name),bytes);
    let source=originals[0];
    if(rebind)for(const [name,bytes]of Object.entries(fixtures)){
      const pattern=new RegExp(`('${name.replaceAll('.','\\.')}'+\\s*=> array\\( )\\d+(, ')[a-f0-9]{64}(' \\))`);
      assert.match(source,pattern);source=source.replace(pattern,(_all,prefix,middle,suffix)=>prefix+(Buffer.byteLength(bytes)+(variant==='size-pin'&&name==='load.php'?1:0))+middle+hash(bytes)+suffix);
    }
    const copies=[source,...originals.slice(1)];
    if(mutation){
      const [part,before,after]=mutation,index=names.indexOf(part);assert.ok(index>=0);
      const pairs=Array.isArray(before)?before.map((item,i)=>[item,after[i]]):[[before,after]];
      for(const [from,to]of pairs){assert.ok(copies[index].includes(from));copies[index]=copies[index].replace(from,to);}
    }
    for(let i=0;i<names.length;i++)writeFileSync(join(proof,`source-policy-ppa-boundary-${names[i]}.php`),copies[i]);
    const runner=join(owned,'runner.php');writeFileSync(runner,readFileSync(join(root,'tests/support/ppa-boundary-api-runner.php')));
    return run(scenario=>{
      const result=spawnSync(process.env.PHP_BINARY??'php',['-n','-d','disable_functions=json_encode,json_decode',runner,scenario],{encoding:'utf8',timeout:15000,maxBuffer:16384});
      if(result.error||result.status!==0)throw new Error('API child execution failed: '+result.stderr+result.stdout);
      return JSON.parse(result.stdout);
    });
  }finally{
    assert.deepEqual(boundarySources(),originals,'Shipped source restored/unchanged');
    checked();rmSync(owned,{recursive:true,force:false});assert.equal(existsSync(owned),false,'Exact owned image removed');
  }
}
