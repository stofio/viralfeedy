<?php
header('Cache-Control: private, no-store');
header('Vary: Cookie');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Strict-Transport-Security: max-age=31536000');

// Private beta. Keep this before all handlers, including data and embedded files.
ini_set('display_errors','0');

// One-time deployment migration with a fixed dataset and no request parameters.
function vfSeedCards(PDO $db):void {
    global $stage;
    $stage=500;
    $action='Pokémon TCG 20261226';
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            $stage=409;
            vfEnsureNiches($db);
            $stage=422;
            $data=<<<'CARDS'
0 en pokelytics tcg_science christyholds getcollectr pokebeardtcg tcg.tracker
1 en sellmeslabs cc_collectibles_sg retrorewinddd nxtlegaci pokemonpuller acetraineruk chumleecollects jdconsignments
2 en baejayrips pkmn2go aez_tcg blackbeltcollectibles mistcards thehoennbazaar pocketpalshub newarkcardshow jayswaycardshows bule_card_show
2 it mirmex.bergamo legapokemonbrotherscatania
3 en tcg_grading pg_grading tcg_trading_card_grading rocketcollect takemebacktopallettown revolutioncardgrading tgacards cgccards beckettcollect tcg.protection
3 it aigrading
4 en pokemonnewsuk tcg.metro peak.hobby parvytcg
4 it gccpokemon_it
5 en quicktcg bulbacards_tcg zardo_cards tcg_stadium cromatcg light_of_cards psydeck_shop bigpackhobbyshop cardlegacyuk totalcards airglowtcg luckbox_cardsandcollectables pokerand.co.uk secretcardsociety pokecollectcards dragonate_tcg lazy_trading_cards green_pokeverse
5 it mirmex.store draftmilano eclissi_fumetteria cicciogamer89tcg_milano top8comicsandgames manastore2025 federicstore dnacards.it pokevertu _card_em_all_ lolimpodelnerd
6 en japan_pokemon_.cards decked_out_collectibles_ pokemon_tcg_store_japanese poke_man_japan pokemon_tcgex_osaka_japan mintcardco pokatklog pokemongasky pokejapancollector pokeca_art_life
7 en pokerev leonhart unlistedleaf rogerrips brodieplayspokemon trainerxtre xdanireon savssavagerips
7 it federic95ita nick_e_ila poke__smash
8 en mbcollects_ poketens realkingpokemon 1eds.collectibles goldstar_salamence wotc_pokemon13 wotc251 joervintagepokemon gemmint10_ shadowlessabra giovannismew
9 en fullarttrainer deeppocketmonsterofficial viince pokechamp__ pokemomm_ pinky.pogo crezzelia jaredcollects collectingwithgules manewhell itsjoeysmall pokehoops eevee_douglas100 pokebaekc cleffangirl clodscards allycatastrophe badmeowth pokemonpattcg secretraresammi pokemonrobk
9 en pokemon_treasurefinder poke_buu charliecollects ashspidgeot pkmnflyingmaster ac_pokemart azul.ryu mthursty_ ceruleancitycards scarpokemon achromatic2313 oddse4 fiery_zb simensim1_collectibles tradenatural xzini_ ecruteak702 jyscards pokekuma13 pokemon_matt wheresmypokedex thetcgenius frosty.puppy quuador rybatony jonbo_pokemon rebursttt missing_no.000 kangspokemoncards neos_ex gymleadertaylor whale_ex twentyphosevencards
9 en kampes_cards iratepokemon hoaxpoke fireftw_tcg thadizz mcorey777 pokespinch sergios.collection _collectors_choice childhoodrecollected eacollectibles99 blueyespersian glennspokemoncards betapoketrader coops_collection spinner_pass_collectibles karmacutioner tealdawntcg nextlevelcollecting47 jaxwinston_collects seasidepokemon pokemon_jawsh pkmn.no kotoracollectibles pokefan_ty absolutepokemon_ cardstockpile vats_pkmn shinrutcg pjs_pokemon pwavycards
9 en cyberurchin_ mika.tcg deekboy33 johtogiraffe neverforget50in07 my_pokemon_collection_ amwolfmusic mrbubbles_tcg collectorsanctuary triple_tcg redsticktcg nppokemon poke_broe rockets_rares damskocards prereleaseray pkmnhawaii_collector moshibonkii fire.chicken.nest bl_pokemon.collection camrokthecollector mister.buddy ptcgsaver tcg.joseph dubsycollection rockabelltcg jopocollects pokellectibles
10 en 100charizards stephychu025 laprasdelivery lizardon_54 mega_shining_magikarp ken_kingler ptckarps zards_r_us pichucollector legendary_mewchu typhlosion_collector joyful_cubone hydreigon_chasm umbreonmagpie kabigon_cards tsunamisurskit dr.omanytetcg slowqueencollects doomrai491 thepikachucollector pikachu_icollectyou regigigagod nido_kingdom mr_magicarpe
CARDS;
            $rows=[];
            foreach(explode("\n",$data) as $line){
                [$index,$lang,$handles]=explode(' ',$line,3);
                $topic=VF_SUBTOPICS[12][$index];
                foreach(explode(' ',$handles) as $handle){
                    if(!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle))throw new RuntimeException();
                    $rows[$handle]=[$handle,$handle,$topic,$topic,$lang,$action.' · lingua indicativa'];
                }
            }
            if(count($rows)!==240)throw new RuntimeException();
            foreach(explode(' ','tem4elf nanp90 poketapp make_boredlord mdlsoares_cards fateatwork deekboy33 areestcg minorkeyjazz xzinih') as $handle){
                $topic=VF_SUBTOPICS[12][9];
                $rows[$handle]=[$handle,$handle,$topic,$topic,'en',$action.' · lingua indicativa'];
            }
            $stage=412;
            $keys=implode(',',array_fill(0,count($rows),'?'));
            $old=vfQuery($db,"SELECT handle FROM vf_account WHERE handle IN ($keys)",array_keys($rows))->fetchAll(PDO::FETCH_COLUMN);
            foreach($old as $handle)unset($rows[strtolower($handle)]);
            $rows=array_slice($rows,0,240,true);
            $stage=400;
            $insert=$db->prepare("INSERT INTO vf_account(handle,name,source_topic,subtopic,lang,kind,is_public,niche,state,reason) VALUES(?,?,?,?,?,'c',1,12,'active',?)");
            foreach($rows as $row)$insert->execute($row);
            $stage=417;
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,count($rows).' nuovi profili']);
        }
        $stage=424;
        if((int)$db->query("SELECT COUNT(*) FROM vf_account WHERE niche=12 AND state='active' AND is_public=1")->fetchColumn()!==240)throw new RuntimeException();
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
if(is_string($_GET['v']??null) && preg_match('/^[a-f0-9]{40}$/D',$_GET['v'])){
    $stage=503;
    try{vfSeedCards(vfDb());}catch(Throwable $e){http_response_code($stage);exit('Migrazione non completata');}
}

try{$allowed=vfAccess();}catch(Throwable $e){http_response_code(503);exit('Accesso non disponibile');}
if(!$allowed){
    foreach(['login','admin','directory','posts','asset'] as $route){
        if(isset($_GET[$route])){

            http_response_code(401);
            exit;
        }
    }
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    header('Content-Type: text/html; charset=utf-8');
    echo <<<HTML
<!doctype html>
<html lang="it"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Viralfeedy</title>
<style nonce="$nonce">
*{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100svh;display:grid;grid-template-rows:auto 1fr;background:radial-gradient(ellipse at 50% 105%,#16382f,transparent 62%),#11161e;color:#fafbff;font-family:system-ui,sans-serif}
header{display:flex;align-items:center;justify-content:space-between;padding:clamp(20px,4vw,56px) 6%}
strong{font-size:clamp(23px,3vw,32px);letter-spacing:-.055em;font-weight:900}span,small{color:#79e1b3}
a{color:inherit;text-decoration:none;border:1px solid #ffffff40;padding:10px 20px;border-radius:24px;font-weight:600;font-size:14px}a:hover,a:focus-visible{background:#79e1b3;color:#11161e}
main{align-self:center;text-align:center;padding:32px 6% 14vh}small{letter-spacing:.18em;font-weight:700;font-size:12px}
h1{font-size:clamp(42px,8vw,100px);letter-spacing:-.065em;line-height:1.05;margin:22px 0}
p{max-width:470px;margin:auto;font-size:clamp(17px,2vw,21px);line-height:1.55;color:#c1cbd2;text-wrap:balance}
</style></head><body>
<header><strong>viral<span>feed</span>y</strong><a href="?login">Accedi</a></header>
<main><small>PROSSIMAMENTE</small><h1>Arriviamo presto<span>.</span></h1>
<p>Scopri quali post funzionano su Instagram nel tuo settore e trova idee per i tuoi prossimi contenuti.</p></main>
</body></html>
HTML;
    exit;
}
if(isset($_GET['posts'])){
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if(!getenv('VF_DIRECTORY'))exit('[]');
    try{
        $rows=vfDb()->query("SELECT a.handle,p.format,UNIX_TIMESTAMP(p.published) posted,DATE(p.published) published,p.likes,p.views,p.comments,p.score,
            LEFT(c.caption,500) caption,c.permalink url,c.thumbnail
            FROM vf_post p JOIN vf_account a ON a.id=p.account JOIN vf_content c ON c.post=p.id
            WHERE a.niche IN (".vfNicheIds().") AND p.visible=1 AND a.is_public=1 AND a.state='active'
            ORDER BY p.published DESC,p.id DESC LIMIT 1250")->fetchAll();
        echo json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    }catch(Throwable $e){http_response_code(503);echo '[]';}
    exit;
}
if(isset($_GET['admin'])||isset($_GET['directory'])){
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    try{
        if(isset($_GET['admin'])){
            vfAdmin(vfDb());
        }else{
            header('Content-Type: application/json');
            if(!getenv('VF_DIRECTORY'))exit('null');
            $rows=vfDb()->query("SELECT handle,name,avatar,niche,pilot AS sample,subtopic AS sub,
                COALESCE(country,'') AS country,COALESCE(lang,'') AS language,COALESCE(kind,'c') AS kind,
                followers,measured AS date FROM vf_account WHERE niche IN (".vfNicheIds().") AND state='active' AND is_public=1")->fetchAll();
            foreach($rows as &$row)$row['niche']=VF_NICHES[$row['niche']];
            unset($row);
            echo json_encode(isset($_GET['taxonomy'])?['items'=>$rows,'taxonomy'=>vfTaxonomy()]:$rows,JSON_THROW_ON_ERROR);
        }
    }catch(Throwable $e){http_response_code(503);exit('Servizio non disponibile');}
    exit;
}
