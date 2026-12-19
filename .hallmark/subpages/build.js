const fs=require('fs');const {renderPage}=require('./gen.js');
const MAP=[
['21:1881','parkeren-rotterdam-airport',{airport:'RTM'}],
['21:2306','parkeren-schiphol',{airport:'AMS'}],
['21:2702','parkeren-eindhoven-airport',{airport:'EIN'}],
['21:3085','parkeren-brussel-airport',{airport:'BRU'}],
['21:3518','parkeren-dusseldorf-airport',{notify:{title:'Düsseldorf komt eraan',text:'Boeken kan nog niet. Laat je e-mailadres achter, dan hoor je het als eerste.'}}],
['21:4483','shuttle-parkeren',{}],['21:5018','valet-parkeren',{}],['21:5584','parkeren-cruise-terminal',{}],
['21:6202','shuttle-parkeren-rotterdam-airport',{airport:'RTM'}],['21:6874','shuttle-parkeren-schiphol',{airport:'AMS'}],['21:7547','shuttle-parkeren-zaventem',{airport:'BRU'}],
['21:8225','extra-services',{}],
['21:8626','valet-parkeren-rotterdam-airport',{airport:'RTM'}],['21:9185','valet-parkeren-schiphol',{airport:'AMS'}],['21:9723','valet-parkeren-eindhoven-airport',{airport:'EIN'}],['21:10337','valet-parkeren-brussel-airport',{airport:'BRU'}],
['21:13796','diensten',{}],
['21:10954','over-ons',{title:'Over ons'}],['21:11333','contact',{}],['21:11545','tarieven',{book:true}],['21:12297','groupon',{}],['21:13268','reserveren',{}],
['21:12459','algemene-voorwaarden',{}],['21:12806','privacybeleid',{}],['21:13056','sitemap',{}],
];
const only=process.argv[2];
for(const [fid,slug,o] of MAP){ if(only&&!slug.includes(only)) continue;
  const f='data/'+fid.replace(':','-')+'.json'; if(!fs.existsSync(f)){console.log('MISSING',fid,slug);continue;}
  try{console.log(JSON.stringify(renderPage(JSON.parse(fs.readFileSync(f)),slug,o)));}catch(e){console.log('ERR',slug,e.message);}
}
module.exports={MAP};
