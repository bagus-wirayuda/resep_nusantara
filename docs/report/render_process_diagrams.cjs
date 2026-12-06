const fs=require('fs');const path=require('path');
const sharp=require(path.join(process.env.USERPROFILE,'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/sharp'));
const folder=path.join(__dirname,'processes');
const preview=path.join(__dirname,'../../storage/qa/process-previews');fs.mkdirSync(preview,{recursive:true});
(async()=>{
  const manifest=JSON.parse(fs.readFileSync(path.join(folder,'manifest.json'),'utf8'));
  if(manifest.models.some(m=>m.chart.issues.length || m.graph.issues.length)) throw new Error('Diagram audit must pass before rendering');
  for(const model of manifest.models){
    const stem=String(model.number).padStart(2,'0');
    for(const suffix of ['flowchart','flowgraph','matrix','analysis']){
      const name=stem+'_'+suffix;const source=fs.readFileSync(path.join(folder,name+'.svg'));
      await sharp(source,{density:216}).png().toFile(path.join(folder,name+'.png'));
      if(suffix==='flowchart'||suffix==='analysis') await sharp(source,{density:108}).png().toFile(path.join(preview,name+'.png'));
    }
  }
  console.log(manifest.models.length+' complete sets rendered');
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
