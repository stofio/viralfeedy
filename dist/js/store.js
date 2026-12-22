const key = 'vf.workspace.1';
const initial = () => ({
  name:'Marco Rossi', dark:false, compact:false, layout:'grid',
  saved:[2,7,16], folders:[{key:'ideas',name:'Ispirazione',ids:[2,16]}],
  notes:{}
});

export function loadWorkspace(validIds) {
  const exists = n => validIds.includes(n);
  try {
    const raw = JSON.parse(localStorage.getItem(key));
    if (!raw || !Array.isArray(raw.saved)) return initial();
    const saved = [...new Set(raw.saved.filter(exists))];
    const folders = raw.folders.filter(f=>typeof f.name==='string' && /^[\w-]+$/.test(f.key))
      .map(f=>({key:f.key,name:f.name.slice(0,35),ids:f.ids.filter(n=>saved.includes(n))}));
    return {
      name: typeof raw.name==='string' && raw.name.trim() ? raw.name.slice(0,42) : initial().name,
      dark:!!raw.dark, compact:!!raw.compact, layout:raw.layout==='list'?'list':'grid',
      saved, folders, notes:Object.fromEntries(Object.entries(raw.notes||{}).filter(([id,v])=>exists(+id)&&typeof v==='string'))
    };
  } catch {return initial()}
}
export function persist(data) {
  try {localStorage.setItem(key,JSON.stringify(data));return true}
  catch {return false}
}

