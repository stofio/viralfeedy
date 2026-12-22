// The ID is also the filename in assets/posts. Metrics and creators are fictional.
const examples = [
  // id, creator, handle, niche, subniche, format, age in hours, views, likes, comments, caption, cover alt
  [1,1,'oltrelescale','Viaggi','Montagna','reel',17,14500000,582000,8200,'Il lago di Braies alle 6 del mattino. Ne vale la pena?','Un viaggiatore sul pontile del lago di Braies all’alba'],
  [2,2,'cucinaconmia','Cucina','Primi piatti','reel',22,12800000,461000,6300,'Il segreto per una pasta al pomodoro perfetta in 10 minuti.','Una forchettata di spaghetti al pomodoro e basilico'],
  [3,3,'runwithleo','Fitness','Corsa','reel',28,9700000,392000,4810,'Ho corso 5 km al giorno per 30 giorni. Ecco cosa è cambiato.','Un atleta corre sul lungomare al tramonto'],
  [4,4,'techdavi','Tecnologia','Setup','reel',41,8300000,314000,3700,'Come ho trasformato un angolo di casa nel mio studio.','Una postazione con monitor blu e lampada da tavolo'],
  [5,5,'cartolinedalia','Viaggi','Mare','reel',10,7200000,298300,2850,'Positano dall’alto. Il sentiero che ti fa evitare la folla.','Il golfo di Positano tra i fiori rosa'],
  [6,6,'marcoindiretta','Business','Imprenditoria','reel',73,6800000,262500,4320,'La domanda che faccio prima di accettare un nuovo cliente.','Un giovane imprenditore al microfono'],
  [7,7,'saraveste','Moda','Street style','reel',56,5900000,417900,6250,'Un blazer, tre modi di indossarlo per le strade di Milano.','Un look con blazer marrone e occhiali da sole'],
  [8,8,'spazioforma','Design','Architettura','reel',29,5400000,211700,1880,'Una casa tra i pini dove il confine fra dentro e fuori scompare.','Villa moderna con piscina tra gli alberi'],
  [9,9,'saltyline','Sport','Surf','reel',6,4800000,333500,2270,'Chasing the last wave of the day in Portugal.','Un surfista in un’onda turchese','Inglese'],
  [10,10,'fornodiluca','Cucina','Pizza','reel',95,3800000,163900,1260,'Perché il cornicione della tua pizza non si gonfia?','Pizza margherita appena sfornata'],
  [11,11,'motorepuro','Motori','Auto','reel',145,2700000,104300,826,'Lo Stelvio prima del tramonto, curva dopo curva.','Auto sportiva nera su una strada alpina'],
  [12,12,'viaconeli','Viaggi','Città','reel',136,1900000,92300,651,'Tre angoli di Roma da visitare a piedi la mattina presto.','Un vicolo romano al mattino'],
  [13,13,'cafestudio','Cucina','Caffè','post',19,2600000,117500,901,'La rosetta perfetta inizia dalla consistenza del latte.','Un barista versa la crema di latte nel caffè'],
  [14,14,'allenaticonbea','Fitness','Palestra','post',26,3910000,209400,1760,'Tre dettagli che hanno cambiato il mio stacco da terra.','Un’atleta solleva il bilanciere'],
  [15,15,'dietrolalente','Tecnologia','Fotografia','post',8,1860000,146300,840,'Tre impostazioni manuali da provare per i ritratti in esterna.','Un fotografo al lavoro tra gli alberi'],
  [16,1,'oltrelescale','Viaggi','Montagna','post',76,6800000,417900,4810,'Il Monte Fuji in autunno, visto dalla pagoda di Chureito.','Il monte Fuji tra le foglie rosse in Giappone'],
  [17,6,'marcoindiretta','Business','Imprenditoria','post',97,781000,97800,1260,'Come preparare la prima riunione con un investitore.','Un imprenditore durante una conversazione'],
  [18,2,'cucinaconmia','Cucina','Primi piatti','post',123,2100000,239500,3260,'Il dolce dopo la pasta della domenica? Tiramisù al limone.','Una fetta di tiramisù al limone'],
  [19,8,'spazioforma','Design','Architettura','reel',241,6500000,270600,4190,'Colore e luce in un appartamento di appena 45 metri quadri.','Divano color senape in un soggiorno verde'],
  [20,5,'cartolinedalia','Viaggi','Mare','reel',373,9500000,425500,7310,'Le calette della Sardegna viste da una barca a vela.','Una barca a vela nel mare cristallino'],
  [21,7,'saraveste','Moda','Street style','post',912,1460000,102000,1240,'My simple skincare routine before a street style shoot.','Una modella applica un siero sul viso','Inglese']
];

export const posts = examples.map(([id, creator, handle, niche, sub, type, hours, views, likes, comments, caption, alt, language = 'Italiano']) =>
  ({ id, creator, handle, niche, sub, type, hours, views, likes, comments, caption, alt, language, permalink: null }));

