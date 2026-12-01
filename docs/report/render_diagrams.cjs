const fs=require('fs');
const path=require('path');
process.env.FONTCONFIG_FILE=path.join(__dirname,'fontconfig.xml');
fs.mkdirSync(path.join(__dirname,'../../storage/qa/font-cache'),{recursive:true});
const sharp=require(path.join(process.env.USERPROFILE,'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/sharp'));
const folder=path.join(__dirname,'diagrams');
const preview=path.join(__dirname,'../../storage/qa/diagram-previews');
fs.mkdirSync(preview,{recursive:true});
const manifest=JSON.parse(fs.readFileSync(path.join(folder,'refined-manifest.json'),'utf8'));
(async()=>{
  for(const item of manifest){
    const svg=fs.readFileSync(path.join(folder,item.name+'.svg'));
    await sharp(svg,{density:240}).png().toFile(path.join(folder,item.name+'.png'));
    await sharp(svg,{density:96}).png().toFile(path.join(preview,item.name+'.png'));
  }
  process.stdout.write(`${manifest.length} SVG and PNG diagrams ready\n`);
})().catch(e=>{process.stderr.write(e.stack);process.exit(1)});
