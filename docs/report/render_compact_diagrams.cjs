const fs=require('fs'),path=require('path');
const sharp=require(path.join(process.env.USERPROFILE,'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/sharp'));
(async()=>{
  const dir=path.join(__dirname,'compact');
  const records=JSON.parse(fs.readFileSync(path.join(dir,'manifest.json'),'utf8'));
  for(const m of records){
    const stem=String(m.number).padStart(2,'0');
    for(const type of ['flowchart','flowgraph','matrix','analysis']){
      await sharp(fs.readFileSync(path.join(dir,`${stem}_${type}.svg`)),{density:216}).flatten({background:'white'}).png().toFile(path.join(dir,`${stem}_${type}.png`));
    }
  }
  console.log('5 rangkaian diagram selesai dirender');
})().catch(e=>{console.error(e);process.exitCode=1;});
