"""Optional offline input for seed.mjs. Keep both files outside Git."""
import csv,json,sys
with open(sys.argv[1],encoding="utf-8-sig",newline="") as f:
    json.dump([dict(handle=r['handle'],name=r['name'],niche=r['niche_it'],sub=r['subniche_it'],
                    country=r['country_hint'],language=r['language_hint'],kind=r['account_kind'][0])
               for r in csv.DictReader(f)],sys.stdout)
