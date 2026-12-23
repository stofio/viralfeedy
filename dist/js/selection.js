// Stable IDs follow array order. Each first block is the launch cohort.
export const groups=[
 ['Cucina e ristorazione','Cucina','soniaperonaci ohsheglows devinahermawan nigellalawson jamieoliver massimobottura inagarten','chefaz gordongram oreo benandjerrys'],
 ['Moda e bellezza','Moda|Bellezza','kikomilano nikkietutorials cassandrabankson hudabeauty benetton maxmara elfcosmetics sephora','maybelline maccosmetics bondisands rayban kappa'],
 ['Fitness e benessere','Fitness|Salute e benessere','gymshark lululemon adlaurent_fit tavicastro renato_cariani','jaycutler'],
 ['Psicologia e crescita','Psicologia e relazioni|Crescita personale','brenebrown melrobbins robinsharma jayshetty mdmotivator mattdavella','eckharttolle'],
 ['Viaggi e ospitalità','Viaggi','getyourguide janetsworld3 _maxhaase_ airbnb tripadvisor ritzparis','expedia trivago'],
 ['Business e finanza','Marketing e social|Lavoro e carriera|Business|Finanza','canva neilpatel jeremyleeminer investopedia patrickbetdavid linkedin','patreon'],
 ['Tecnologia e IA','Tecnologia|Intelligenza artificiale','mkbhd ijustine chatgpt openai adobe logitech','github djiglobal asus'],
 ['Casa ed educazione','Immobiliare|Design|Educazione e curiosità','gianlucatorre01 ida_di_filippo archdigest skuolanet duolingo wikihow','ted britishcouncil coursera ikeausa dw_deutschlernen']
];
export function curate(items){
 const selected=new Map();let rank=0;
 groups.forEach(([niche,,pilot,more])=>{
   for(const handle of pilot.split(' '))selected.set(handle,{niche,sample:++rank});
   for(const handle of more.split(' '))selected.set(handle,{niche,sample:0});
 });
 return items.map(p=>{
   const pick=selected.get(p.handle);
   const group=groups.find(g=>g[1].split('|').includes(p.niche));
   return {...p,source:p.niche,niche:group?.[0]||'',sample:0,...pick,
     state:pick?'active':group?'review':'archive'};
 });
}
