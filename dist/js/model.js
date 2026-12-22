export const defaultFilters = Object.freeze({
  type: 'reel', niche: '', sub: '', days: '7', sort: 'views', hide: false,
  minViews: '', minLikes: '', language: '', account: ''
});
export const periods = {1:'Ultime 24 ore',7:'Ultimi 7 giorni',30:'Ultimi 30 giorni',90:'Ultimi 90 giorni',0:'Sempre'};
export const sortNames = {views:'Visualizzazioni',likes:'Mi piace',comments:'Commenti',recent:'Più recenti'};
export const sorts = {views:'play',likes:'heart',comments:'comment',recent:'calendar'};
export const fmt = new Intl.NumberFormat('it-IT',{useGrouping:'always'}).format;
export const short = n => n < 1000 ? String(n) : (n >= 1e6 ? +(n/1e6).toFixed(1)+'M' : +(n/1000).toFixed(1)+'K');
export const age = hours => hours < 24 ? hours+'h' : Math.floor(hours/24)+'g';
export const clean = v => v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim();
export const esc = v => String(v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export const uniq = (posts,key) => [...new Set(posts.map(p => p[key]))].sort((a,b)=>a.localeCompare(b,'it'));
export const extraCount = f => ['minViews','minLikes','language','account'].filter(k=>f[k]).length;
export const custom = f => Object.keys(defaultFilters).some(k => f[k] !== defaultFilters[k]);
export function filterPosts(posts, f, term, saved, collection = null) {
  const needles = clean(term).replace(/^@/,'').split(/\s+/);
  const result = posts.filter(p => {
    if (collection !== null) {
      if (!collection.includes(p.id)) return false;
    } else if ((f.type && f.type !== p.type) || (f.niche && f.niche !== p.niche) ||
      (f.sub && f.sub !== p.sub) || (+f.days && p.hours > f.days * 24) || (f.hide && saved.includes(p.id)) ||
      (f.account && p.handle !== f.account) || (f.language && p.language !== f.language) ||
      (p.views < Number(f.minViews)) || (p.likes < Number(f.minLikes))) return false;
    if (!term.trim()) return true;
    const text = clean([p.handle,p.niche,p.sub,p.caption,p.language].join(' '));
    return needles.every(word => text.includes(word));
  });
  if (collection) return result.sort((a,b)=>collection.indexOf(a.id)-collection.indexOf(b.id));
  return result.sort((a,b)=>f.sort === 'recent' ? a.hours-b.hours : b[f.sort]-a[f.sort] || a.hours-b.hours);
}
export function toggleSave(data,id) {
  if (!data.saved.includes(id)) {
    data.saved.unshift(id);
    return true;
  }
  data.saved = data.saved.filter(n=>n!==id);
  data.folders.forEach(folder=>{folder.ids=folder.ids.filter(n=>n!==id)});
  return false;
}
export function assignFolders(data,id,keys) {
  if (!data.saved.includes(id)) data.saved.unshift(id);
  for (const f of data.folders) {
    const selected = keys.includes(f.key);
    if (selected && !f.ids.includes(id)) f.ids.unshift(id);
    if (!selected) f.ids = f.ids.filter(n=>n!==id);
  }
}

