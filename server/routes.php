<?php
if(PHP_SAPI==='cli' && ($argv[1]??'')==='collect-history'){
    ini_set('display_errors','0');
    vfBatchLoop();
    exit;
}
header('Cache-Control: private, no-store');
header('Vary: Cookie');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Strict-Transport-Security: max-age=31536000');

// Private beta. Keep this before all handlers, including data and embedded files.
ini_set('display_errors','0');
try{$allowed=vfAccess();}catch(Throwable $e){http_response_code(503);exit('Accesso non disponibile');}
if(!$allowed){
    foreach(['login','admin','directory','posts','asset','saved_accounts'] as $route){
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

// Run once inside the private directory after access has been verified.
function vfSeedCards(PDO $db):void {
    $action='Pokémon TCG 20261226';
    if(vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn())return;
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            vfEnsureNiches($db);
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
            $keys=implode(',',array_fill(0,count($rows),'?'));
            $old=vfQuery($db,"SELECT handle FROM vf_account WHERE handle IN ($keys)",array_keys($rows))->fetchAll(PDO::FETCH_COLUMN);
            foreach($old as $handle)unset($rows[strtolower($handle)]);
            $insert=$db->prepare("INSERT INTO vf_account(handle,name,source_topic,subtopic,lang,kind,is_public,niche,state,reason) VALUES(?,?,?,?,?,'c',1,12,'active',?)");
            foreach($rows as $row)$insert->execute($row);
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,count($rows).' nuovi profili']);
        }
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
// Italian-language astrology research: one-time, idempotent directory import.
// Country denotes the target market, not the nationality of the creator.
function vfSeedItalianAstro(PDO $db):void {
    $action='Astrologia Italia 20261228';
    if(vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn())return;
    $db->beginTransaction();
    try{
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            vfEnsureNiches($db);
            // Source-backed handles, grouped by the existing taxonomy.
            $data=<<<'ITALIAN_ASTRO'
0 ilsegnozodiacale bianco_mat ivanadicosmo alessio.ballarini scorpione_nellanima rosa_scorpione ceciliasoleecc
1 simonandthestars unaparolabuonapertutti simonecarponi lumpa23 oroscopo_psycho oroscopodelmese.it oroscopostacce oroscopoletterario oroscocake astromostro_it astroscope_it _oroscopoday oroscopooggi2026 oroscopo.ufficiale il.mio.oroscopo.del.giorno oroscopo_luca francescoilprincipeastrologo oroscopolight oroscopo_luna oroscopodelgiorno oroscopo_branko alexandrasalinareal miooroscopodelgiorno labiondadelloroscopo astrologando_stefano_vighi matteopavesi
2 anna.maria.pignata jossastrology astromarco gabilussi ilcamminodellestelle astroflorarium coipiediincielo chiaravanni.astrologa la_rotta_di_ulisse i_racconti_del_cielo martimarchetti stella.astrologa astrologidellanuovaera astrieimpiastri galianoloredana ilmaestrodellestelle septimadomus astroaline__ astrobris laviadegliastri malapuella
3 auraluce_ francesca.tarologa ioverginetupesci
4 saturno_per_amico astrosaturno_ astrologiarivoluzionaria
5 fattidiluna iltempiodelsole
6 luigitorrescerciello ilmerdoscopo orosfumato astrimatti cosmicbbae laspocchiadicartesio luna.vega ilmariele
7 astrologiavedica.padma mukhya_dasi vivekriccardosardone
8 astrea.astrologiaevolutiva
9 astroguide.evo soleluna_astrocoach cristiana_ilcosmodentro ilsentierodellottavacasa chiediloachiara amsala_astrologia federica_reya roberta_pragma starsandthecity auroraastrologia
ITALIAN_ASTRO;
            $rows=[];
            foreach(explode("\n",$data) as $line){
                [$index,$handles]=explode(' ',$line,2);
                $topic=VF_SUBTOPICS[9][$index];
                foreach(explode(' ',$handles) as $handle){
                    if(!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle)||isset($rows[$handle]))throw new RuntimeException('Invalid Italian astrology seed');
                    $rows[$handle]=[$handle,$handle,$topic,$topic,$action.' · fonte pubblica, mercato indicativo'];
                }
            }
            $find=$db->prepare('SELECT id,niche,state,is_public,country,lang FROM vf_account WHERE handle=? LIMIT 1');
            $insert=$db->prepare("INSERT INTO vf_account(handle,name,source_topic,subtopic,country,lang,kind,is_public,niche,state,reason) VALUES(?,?,?,?,'IT','it','c',1,9,'active',?)");
            // Preserve existing accounts' niche, visibility, engagement data and bookmarks.
            $update=$db->prepare("UPDATE vf_account SET country='IT',lang='it' WHERE id=? AND niche=9 AND state='active' AND is_public=1");
            $created=0;$updated=0;$skipped=0;
            foreach($rows as $handle=>$row){
                $find->execute([$handle]);$existing=$find->fetch(PDO::FETCH_ASSOC);
                if(!$existing){$insert->execute($row);$created++;continue;}
                if((int)$existing['niche']===9 && $existing['state']==='active' && (int)$existing['is_public']===1 && ($existing['country']!=='IT'||$existing['lang']!=='it')){
                    $update->execute([$existing['id']]);$updated+=$update->rowCount();
                }else{$skipped++;}
            }
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,"$created nuovi profili · $updated aggiornati · $skipped già presenti/non modificati"]);
        }
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
if(isset($_GET['directory']) || isset($_GET['admin'])){
    try{vfSeedCards(vfDb());}
    catch(Throwable $e){error_log('Viralfeedy: Pokémon TCG import pending. Check directory database configuration and grants.');}
    try{vfSeedItalianAstro(vfDb());}
    catch(Throwable $e){error_log('Viralfeedy: Italian astrology import pending. Check directory database configuration and grants.');}
}
// Apply filters before paging. Limit the wide caption/thumbnail fetch to one page.
// Reserved private-beta administrator ID (no registered users yet).
const VF_SAVED_ACCOUNT_OWNER=0;
function vfSavedAccounts(PDO $db):array{
    return vfQuery($db,"SELECT a.handle FROM vf_follow f JOIN vf_account a ON a.id=f.account WHERE f.user_id=? AND a.is_public=1 AND a.state='active' AND a.niche IN (".vfNicheIds().") ORDER BY a.handle",[VF_SAVED_ACCOUNT_OWNER])->fetchAll(PDO::FETCH_COLUMN);
}
if(isset($_GET['saved_accounts'])){
    header('Content-Type: application/json');
    try{
        $db=vfDb();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_VF_CSRF']??''))){http_response_code(403);exit('{}');}
            $r=json_decode(file_get_contents('php://input',false,null,0,4096),true,8,JSON_THROW_ON_ERROR);
            $handle=$r['handle']??null;
            if(!is_string($handle)||!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle)||!is_bool($r['saved']??null)){http_response_code(400);exit('{}');}
            if($r['saved']){
                vfQuery($db,"INSERT IGNORE INTO vf_follow(user_id,account) SELECT ?,id FROM vf_account WHERE handle=? AND is_public=1 AND state='active' AND niche IN (".vfNicheIds().")",[VF_SAVED_ACCOUNT_OWNER,$handle]);
            }else{
                vfQuery($db,"DELETE f FROM vf_follow f JOIN vf_account a ON a.id=f.account WHERE f.user_id=? AND a.handle=?",[VF_SAVED_ACCOUNT_OWNER,$handle]);
            }
        }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit('{}');}
        echo json_encode(['accounts'=>vfSavedAccounts($db),'csrf'=>$_SESSION['csrf']],JSON_THROW_ON_ERROR);
    }catch(Throwable $e){http_response_code(503);echo '{}';}
    exit;
}
function vfBrowse(PDO $db,array $r):array{
    $f=$r['filters']??[];
    $saved=!empty($r['restore']);
    $order=['recent'=>'published','likes'=>'likes','views'=>'views','comments'=>'comments','score'=>'score'][$f['sort']??'']??'published';
    $where="p.visible=1 AND a.is_public=1 AND a.state='active' AND a.niche IN (".vfNicheIds().")";
    $join=" FROM vf_post p JOIN vf_account a ON a.id=p.account";
    $args=[];
    if(!$saved){
        $profile=$r['profile']??null;
        if($profile!==null){
            if(!is_string($profile)||!preg_match('/^[a-z0-9_.]{1,30}$/D',$profile))return ['rows'=>[],'count'=>0,'page'=>0];
            $where.=' AND a.handle=?';$args[]=$profile;
        }
        $scope=$r['accountScope']??'all';
        if($scope==='saved'||$scope==='selected'){
            $where.=' AND EXISTS(SELECT 1 FROM vf_follow sa WHERE sa.account=a.id AND sa.user_id=?)';
            $args[]=VF_SAVED_ACCOUNT_OWNER;
            if($scope==='selected'){
                $handles=array_values(array_unique(array_filter(array_slice(is_array($r['accounts']??null)?$r['accounts']:[],0,5000),fn($h)=>is_string($h)&&preg_match('/^[a-z0-9_.]{1,30}$/D',$h))));
                if(!$handles)return ['rows'=>[],'count'=>0,'page'=>0];
                $where.=' AND a.handle IN ('.implode(',',array_fill(0,count($handles),'?')).')';
                array_push($args,...$handles);
            }
        }
        $where.=match($f['type']??'reel'){
            'carousel'=>" AND p.format='carousel'",
            'all'=>$profile!==null?'':" AND p.format IN ('reel','video')",
            default=>" AND p.format IN ('reel','video')"
        };
        if(!empty($f['niche'])){$where.=' AND a.niche=?';$args[]=array_search($f['niche'],VF_NICHES,true)?:0;}
        foreach(['sub'=>'subtopic','country'=>'country','language'=>'lang'] as $k=>$col){
            if(!empty($f[$k])){$where.=" AND a.$col=?";$args[]=$f[$k];}
        }
        foreach(['minLikes'=>'p.likes','minViews'=>'p.views','minFollowers'=>'a.followers'] as $k=>$col){
            if(is_numeric($f[$k]??'')){$where.=" AND $col>=?";$args[]=max(0,(int)$f[$k]);}
        }
        if(!empty($f['sample']))$where.=" AND a.pilot IS NOT NULL";
        if(!empty($f['measured']))$where.=" AND a.followers IS NOT NULL";
        $where.=match($f['kind']??''){'org'=>" AND a.kind='o'",'people'=>" AND COALESCE(a.kind,'c')<>'o'",default=>''};
        $days=(int)($f['days']??0);
        if(in_array($days,[1,7,30,90],true))$where.=" AND p.published>=CURDATE()-INTERVAL $days DAY";
    }
    $q=$saved?'':ltrim(trim((string)($r['query']??'')),'@');
    $codes=[];
    foreach(array_slice($r['saved']??[],0,5000) as $id){
        if(preg_match('/^ig:([A-Za-z0-9_-]{5,32})$/D',$id,$m))$codes[]=$m[1];
    }
    if($saved&&!$codes)return ['rows'=>[]];
    if($q!==''||$codes)$join.=' JOIN vf_content x ON x.post=p.id';
    if($codes){
        $where.=" AND BINARY SUBSTRING_INDEX(TRIM(TRAILING '/' FROM SUBSTRING_INDEX(x.permalink,'?',1)),'/',-1) ".($saved?'':'NOT ')."IN (".implode(',',array_fill(0,count($codes),'?')).")";
        array_push($args,...$codes);
    }
    if($q!==''){
        $join.=' JOIN vf_niche n ON n.id=a.niche';
        foreach(array_slice(preg_split('/\s+/u',$q,-1,PREG_SPLIT_NO_EMPTY),0,12) as $word){
            $where.=" AND LOCATE(?,CONCAT_WS(' ',CONVERT(a.handle USING utf8mb4),a.name,n.label,a.subtopic,a.country,a.lang,x.caption,x.permalink))>0";
            $args[]=$word;
        }
    }
    $sql=$join.' WHERE '.$where;
    $count=(int)vfQuery($db,'SELECT COUNT(*)'.$sql,$args)->fetchColumn();
    $page=max(0,min((int)($r['page']??0),intdiv(max(0,$count-1),24)));
    $offset=24*$page;
    $window=$saved?'LIMIT 250':"LIMIT 24 OFFSET $offset";
    $rows=vfQuery($db,"SELECT a.handle,p.format,UNIX_TIMESTAMP(p.published) posted,DATE(p.published) published,p.likes,p.views,p.comments,p.score,
        LEFT(c.caption,500) caption,c.permalink url,c.thumbnail
        FROM (SELECT p.id $sql ORDER BY p.$order DESC,p.id DESC $window) hits
        JOIN vf_post p ON p.id=hits.id JOIN vf_account a ON a.id=p.account JOIN vf_content c ON c.post=p.id
        ORDER BY p.$order DESC,p.id DESC",$args)->fetchAll();
    return ['rows'=>$rows,'count'=>$count,'page'=>$page];
}
if(isset($_GET['posts'])){
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if(!getenv('VF_DIRECTORY'))exit('[]');
    try{
        if(isset($_GET['browse'])){
            if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            $params=json_decode(file_get_contents('php://input',false,null,0,300001),true,8,JSON_THROW_ON_ERROR);
            echo json_encode(vfBrowse(vfDb(),$params),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
            exit;
        }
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
