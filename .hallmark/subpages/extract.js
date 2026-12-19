// Paste this whole file as the `code` of a use_figma call, after setting PAGE_ID and FRAME_IDS on the first two lines.
const PAGE_ID = "__PAGE__";
const FRAME_IDS = ["__IDS__"];
const ex=(f)=>{
  const secs=[];
  for(const sec of f.children){
    const items=[]; let gid=0;
    const walk=(n,ctx)=>{
      if(n.visible===false) return;
      if(n.type==="INSTANCE"&&/^icon\//.test(n.name)){ items.push({r:"icon",x:n.name.slice(5),g:ctx.g}); return; }
      if(n.type==="TEXT"){
        const s=n.fontSize===figma.mixed?16:n.fontSize; const w=n.fontName===figma.mixed?"Regular":n.fontName.style;
        const x=n.characters.replace(/\u2028/g,"\n").trim(); if(!x) return;
        items.push({s,w:w[0],x,g:ctx.g,b:ctx.b?1:0}); return;
      }
      if(!("children" in n)) return;
      let c={...ctx};
      const hasFill=Array.isArray(n.fills)&&n.fills.some(p=>p.visible!==false&&p.opacity!==0);
      const img=Array.isArray(n.fills)&&n.fills.some(p=>p.type==="IMAGE"&&p.visible!==false);
      if(img) items.push({r:"img",x:n.name,g:ctx.g,wd:Math.round(n.width),ht:Math.round(n.height)});
      if(/button|btn|cta link|^link/i.test(n.name)) c.b=1;
      if(n!==sec && (/^card/i.test(n.name) || (hasFill && n.width>180 && n.height>90 && n.findAll(t=>t.type==="TEXT").length>=2))) { c.g=++gid; }
      for(const k of n.children) walk(k,c);
    };
    walk(sec,{g:0,b:0});
    secs.push({n:sec.name,h:Math.round(sec.height),i:items});
  }
  return {name:f.name,secs:secs.filter(s=>!/Site Header|Site Footer/.test(s.n))};
};
const pg=await figma.getNodeByIdAsync(PAGE_ID); await figma.setCurrentPageAsync(pg);
const out={};
for(const id of FRAME_IDS){ const f=await figma.getNodeByIdAsync(id); out[id]= f.name.startsWith("Notitie") ? {name:f.name, note:f.findAll(()=>true).map(n=>n.type==="TEXT"?n.characters:n.name).join(" | ")} : ex(f); }
return out;
