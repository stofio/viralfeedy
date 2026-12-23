"""Build the public catalog and a separately encrypted evaluation supplement.

Run from the repository root. Keep the source CSV and link key outside Git.
Requires Python 3.10+ and cryptography. The normal Node build reuses these assets.
"""
import csv, json, gzip, os, sys, re, base64
from datetime import date
from pathlib import Path
from cryptography.hazmat.primitives.ciphers.aead import AESGCM

DIRECT = {
    'gianlucatorre01': 'Gianluca Torre', 'ida_di_filippo': 'Ida Di Filippo',
    'thedadlab': 'TheDadLab', 'theholdernessfamily': 'The Holderness Family',
}
PROVIDERS = {'FastSocial', 'Wikidata via InfluenceHub', 'Open History Map creators directory'}
KINDS = {'person':'p', 'organization':'o', 'creator_candidate':'c'}
OUTPUT = Path('dist/assets/catalog')
def pack(data):
    return json.dumps(data, ensure_ascii=False, separators=(',',':')).encode('utf-8')
def build(source):
    seen = set()
    public, extra, topics, patch = [], [], [], []
    with source.open(encoding='utf-8-sig',newline='') as src:
        for item in csv.DictReader(src):
            user = item['handle']
            if (not re.fullmatch('[a-z0-9._]{1,30}',user) or user in seen or '..' in user
                or user.strip('.')!=user or item['profile_url']!=f'https://www.instagram.com/{user}/'):
                raise ValueError(f'Invalid or duplicate handle at row {len(seen)+2}')
            seen.add(user)
            pair = [item['niche_it'],item['subniche_it']]
            if not all(pair): raise ValueError('Missing taxonomy')
            if pair not in topics: topics.append(pair)
            n = item['followers']
            followers = int(n) if n else None
            stamp = item['measured_on']
            if (followers is None) != (not stamp) or (stamp and (date.fromisoformat(stamp).isoformat()!=stamp or followers<0)):
                raise ValueError('Invalid follower measurement')
            country, language = item['country_hint'], item['language_hint']
            if not re.fullmatch('[A-Z]{2}|',country) or not re.fullmatch('[a-z]{2}|',language):
                raise ValueError('Invalid country or language hint')
            providers = set(item['sources'].split(' | '))
            in_public = bool(PROVIDERS & providers) or user in DIRECT
            position = int(item['test_position'] or '0')
            common = [user, DIRECT.get(user,item['name']), topics.index(pair), KINDS[item['account_kind']],country,language,followers,stamp]
            if in_public:
                if item['language_basis']=='bio_hint': common[5]=''
                public.append(common)
                if position or language!=common[5]: patch.append([user,position,language])
            else:
                extra.append(common[:6]+[position])
                if followers is not None: raise ValueError('Unreviewed observation')
    if not public or not extra or len(topics)<1: raise ValueError('Empty input')
    return {'topics':topics,'rows':public}, {'rows':extra,'patch':patch}

def main():
    if len(sys.argv)!=3: raise SystemExit('Usage: python3 tools/catalog.py /path/accounts.csv /outside/repo/new-link-file')
    source, keyfile = (Path(arg).resolve() for arg in sys.argv[1:])
    if source.is_relative_to(Path.cwd()) or keyfile.is_relative_to(Path.cwd()):
        raise SystemExit('Store input and access link outside the repo.')
    public, extra = build(source)
    key = AESGCM.generate_key(bit_length=256)
    nonce = os.urandom(12)
    data=pack(public)
    cipher = nonce + AESGCM(key).encrypt(nonce, gzip.compress(pack(extra), compresslevel=9,mtime=0),data)
    with os.fdopen(os.open(keyfile, os.O_WRONLY|os.O_CREAT|os.O_EXCL, 0o600),'w') as f:
        f.write('https://viralfeedy.com/#catalogo='+base64.urlsafe_b64encode(key).decode().rstrip('=')+'\n')
    OUTPUT.mkdir(exist_ok=True, parents=True)
    (OUTPUT/'accounts.json').write_bytes(data)
    (OUTPUT/'supplement.bin').write_bytes(cipher)
    print(len(public['rows']), 'public accounts,',len(extra['rows']),'additional,',len(public['topics']),'topics')
if __name__=='__main__':
    main()
