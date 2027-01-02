# Changelog

## 0.9.324
- Telefono: tolta la schedina dalla testata, resta il pulsante in basso a destra. Da computer non cambia.

## 0.9.323
- Radar della home: il bordo a destra del carosello si vede anche in modalità scura.

## 0.9.322
- Pulsante della schedina in basso a destra sempre visibile, anche a schedina vuota.
- Radar della home: bordo a destra del carosello.
- Recensioni con la barra dell'offerta: la freccia "torna su" non copre più la schedina.

## 0.9.321
- Modalità scura: contorno chiaro attorno agli stemmi delle squadre, barra di scorrimento del Radar in tinta.
- Pagina completa del Radar: squadre su una riga anche sul telefono, con gli stessi nomi brevi della home.

## 0.9.320
- Radar della home: schede tutte della stessa altezza, squadre sempre sulla stessa riga (anche sul telefono), campionato e data a capo.

## 0.9.319
- Finestra della quota: la correzione della 0.9.318 non funzionava con gli stili compressi da Velox. Riscritta.

## 0.9.318
- Finestra della quota: non si sposta più quando arriva il grafico (Core Web Vitals, CLS).

## 0.9.317
- Modalità scura: di nuovo leggibile la sigla del campionato quando manca il logo.

## 0.9.316
- Radar compatto della home: i nomi delle squadre non vanno più a capo. Nel riquadro stretto c'è una squadra per riga.

## 0.9.315 (Andrea)
- Radar compatto della nuova home: i campionati sopra le partite sono, in ordine, Serie A, Serie B, Premier League, Champions League e Tutti. Un campionato senza quote non compare.

## 0.9.314 (Andrea, nuova home)
- Classifica a schede: nuova impostazione "Schede compatte" (quante visibili prima di "Mostra tutti"). Logo, nome, voto, bonus, parere e pulsanti su una riga; il primo filtro usato apre tutte le schede. Con 0, com'era prima, non cambia nulla.
- Radar: "Versione compatta", solo 1X2 in fila a scorrimento, senza titolo, mercati e filtri.

## 0.9.313 (Andrea)
- Radar nella pagina della singola partita: c'è anche "Confronta i bookmaker", chiuso, con margine e pulsante Vai di ogni bookmaker. Tolta dal codice la frase "Nessuna partita con questo segnale", che serviva solo ai filtri.

## 0.9.312 (Andrea)
- Radar: "Per ora le quote sono stabili" è scritta una volta sola nel codice della pagina, anche quando vale per più mercati, e non compare più dove c'è già una quota di valore da segnalare. A schermo resta una frase per ogni mercato. Vale per tutti i Radar.

## 0.9.311 (Carmelo)
- Radar anche nella pagina della singola partita: subito sotto la testata, e negli articoli sopra le tabelle delle quote, si vedono quota media, movimento rispetto all'apertura e quota reale (no-vig) per 1X2, Under/Over, Goal/No Goal e Doppia chance. Solo nei campionati seguiti dal Radar e fino al calcio d'inizio.

## 0.9.310 (Andrea)
- Bet Builder: riquadro "Confronta" con la stessa combinazione sugli altri bookmaker, dalla vincita stimata piu' alta. Con meno del 4% di differenza dalla prima i bookmaker sono "in linea". Toccandone uno il Bet Builder passa li' (con "Annulla").
- Sotto il confronto si legge chi non compare e perche': ad esempio Betsson, Bgame e Marathonbet accettano al massimo 2 esiti per partita.
- Subito sotto, "Ho gia' un conto su…" con i soli bookmaker del Bet Builder: chi e' escluso sparisce dal confronto. La scelta e' la stessa della schedina.

## 0.9.309
- Comportamento: nell'elenco e nella ricerca ci sono tutte le pagine pubblicate, anche senza visite, con (0) accanto. Prima quelle con visite, poi le altre in ordine alfabetico.

## 0.9.308
- Comportamento: campo "Cerca una pagina" accanto all'elenco. Si scrive ad esempio "serie a" e si sceglie tra le pagine trovate; periodo, dispositivo e vista restano quelli scelti.

## 0.9.307
- Bet Builder, Betsson: 2 + No Goal dava una quota troppo alta del 13% (3,61 contro 3,20 vero); corretta anche 1 + No Goal. X + Over 1,5 piu' precisa. Altri 4 prezzi veri nei test.

## 0.9.306
- Bet Builder, Bgame e Marathonbet: anche X + Under 3,5, Goal + Under 3,5 e No Goal + Over 2,5 non si possono unire, come già per Betsson.

## 0.9.305
- Bet Builder, Bgame e Marathonbet: 2 + Over 1,5 dava una quota troppo alta dell'11% (2,35 contro 2,12 vero di Marathonbet). Altri 5 prezzi veri nei test.

## 0.9.304
- Bet Builder, Bgame e Marathonbet: X + Over 1,5 dava una quota troppo bassa del 20% (3,43 contro 4,31 vero di Bgame). Altri 3 prezzi veri nei test.

## 0.9.303
- Bet Builder, Betsson: anche X + Under 3,5, Goal + Under 3,5 e No Goal + Over 2,5 non si possono unire, come sul suo sito. Altri 3 prezzi veri nei test, scarto massimo 1,3%.

## 0.9.302
- Mappa dei clic: vista Calore (heatmap), con gli stessi dati dei riquadri. Nella mappa non compare piu' il banner cookie nuovo.

## 0.9.301
- Avviso sui tornei: niente avviso per il basket femminile, come gia' per il calcio (l'Eurolega femminile resta chiusa a Google).

## 0.9.300
- Mappa dei clic: vista con numeri di esempio, segnata come finta e solo per chi amministra; le pagine principali si scelgono anche prima dei primi dati.

## 0.9.299
- Avviso in wp-admin quando arriva un torneo importante (calcio, tennis, basket, volley) che il robots.txt tiene chiuso, con "Ignora" (Andrea).

## 0.9.298
- Banner dei cookie di Betnero, spento: Rifiuto e Accetto uguali, "Preferenze cookie" in fondo a ogni pagina, scelta valida 180 giorni. Prova solo per chi amministra con ?prova-banner=1.
- Comportamento: scheda Percorsi per chi accetta, con un codice casuale. Dati separati dai conteggi, cancellati dopo 90 giorni o subito con "Rifiuto". Raccolta solo con banner e conteggi accesi.
- robots.txt (Andrea): Champions League di volley aperta anche senza girone nel nome, stessa forma per mondiali, europei e Nations League; chiuso anche /wp-admin senza barra finale.

## 0.9.297
- Comportamento: cambiando periodo o dispositivo la pagina scelta resta, anche se non ha ancora dati.

## 0.9.296
- Operatori > Comportamento: mappa dei clic sopra la pagina vera, per telefono e per computer. Si conta anche il punto toccato (tipo di elemento, indirizzo del link, posizione), sempre senza dati sulle persone.

## 0.9.295
- robots.txt: Champions League di volley (maschile e femminile) con gli indirizzi veri, uno per girone, piu' la fase finale. Di conseguenza index e sitemap.

## 0.9.294
- robots.txt (Andrea): Superlega e Serie A1 femminile con l'indirizzo vero (volley/italy-superlega, volley/italy-serie-a1-women).
- Supercoppa Italiana: il fornitore l'ha rinominata e le partite erano finite sotto calcio/italy-supercoppa. Tornano sotto calcio/supercoppa-italiana, con un 301 dall'altro indirizzo.
- Indicizzazione (Andrea): vale il robots.txt. Le partite e le pagine dei campionati in Allow (es. Serie A di basket, Eurolega, Superlega, Serie A1 femminile) passano a index, follow ed entrano nella sitemap, anche se non sono tra i Campionati principali.
- eventi-sitemap.xml: tornano le partite. Dalla 0.9.216 l'asterisco finale delle righe Allow le scartava tutte, anche dalle segnalazioni a IndexNow.
- Comportamento: i conteggi oltre i 400 giorni si cancellano da soli, senza aprire la pagina.

## 0.9.293
- Nuova pagina Operatori > Comportamento: cosa toccano, fin dove scorrono, da dove arrivano e dove vanno i visitatori, clic verso i bookmaker, uso degli strumenti, clic a vuoto. Solo conteggi: niente cookie, IP o codici del visitatore. Spenta finché non si accende dalla pagina.

## 0.9.292
- Schedina e Bet Builder: il pannello si apre e si chiude scorrendo, da destra su computer e tablet, dal basso sul telefono. Con "riduci movimento" attivo nel dispositivo resta immediato.

## 0.9.291
- Radar: il "+" apre la finestra della quota (schedina, Bet Builder, andamento) come nelle altre pagine. Prima aggiungeva subito alla schedina.

## 0.9.290
- Avvisi Telegram sulla quota (Andrea): nelle card del Radar "Avvisami se la quota sale", con esito e quota. AVVIA su Telegram solo la prima volta; un solo messaggio per avviso, a ogni aggiornamento delle quote. Bot con /alert (vedi, elimina) e /stop (cancella tutto).
- Pagina Operatori > Avvisi Telegram: token del bot, collegamento, in prova o visibile a tutti. Senza bot collegato sul sito non cambia niente.

## 0.9.289
- Archivio del Radar (ancora spento): quota media, esiti attesi e resa a puntata fissa accanto alla percentuale; conta da quando c'e' il registro, non solo 30 giorni. Quando si accende esce solo sotto le FAQ, quindi nella pagina Calcio e non in ogni campionato.

## 0.9.288
- Pagina Calcio: spazio sopra le FAQ del Radar.

## 0.9.287
- Radar in pagina (Andrea): nella pagina Calcio con tutti i campionati e le FAQ, nelle pagine quote dei campionati seguiti solo il loro. Senza partite quotate non si vede.

## 0.9.286
- Radar, 4 indicatori (Andrea): quanti bookmaker sono in calo (o "Movimento isolato"), quando e' avvenuto il calo (crollo lampo, ultime 24 ore, oltre 24h fa), margine di ogni bookmaker nella tabella.
- Radar: "bookmaker fermo" esce solo se gli altri sono scesi di almeno il 2% dopo che si e' fermato, e non oltre 24 ore.

## 0.9.285
- Radar: il testo iniziale cita un calo o un valore solo se supera la stessa soglia dei filtri (5% e 2%).
- Radar: l'etichetta Valore dice su quale bookmaker, che sta in cima alla tabella "Confronta i bookmaker".
- Radar: il testo segue il mercato scelto (prima parlava solo dell'1X2), con articoli e preposizioni giusti: "il segno X", "sull'Over 2,5", "la Doppia chance 1X".

## 0.9.284
- Scommesse Live da telefono: il carosello dei bookmaker al posto della lista di card, come nelle altre pagine Scommesse.

## 0.9.283
- Modalita' scura: la freccetta che apre e chiude i mercati della partita e' bianca, prima si vedeva poco.
- Sigla BB sui loghi: resta nella colonna del suo bookmaker (quella di Bgame sembrava di Bwin) e non e' piu' tagliata in alto.
- Pagine Scommesse da telefono: il carosello dei bookmaker e' in cima, come nelle pagine campionato (prima era molto piu' in basso, o mancava).

## 0.9.282
- Pulsante in basso: sigla BB al posto dell'icona del Bet Builder, come sui loghi dei bookmaker.

## 0.9.281
- Pulsante in basso: icone al posto dei testi "Schedina" e "Bet Builder".

## 0.9.280
- Il pulsante "Schedina" non copre piu' la freccia "torna su": con la schedina piena la freccia si sposta sopra.

## 0.9.279
- Classifica da telefono: bonus ed etichette allineati a sinistra col logo, non piu' centrati. La Single CTA resta centrata.
- Radar: il testo conta tutte le partite seguite, non solo le card mostrate.

## 0.9.278 (Andrea)
- Multipla equilibrata: dalla schedina vuota si crea una multipla di 2, 3 o 4 partite, "Prudente" (dal 30% in su) o "Equilibrata" (tra 8% e 30%), con le stesse probabilita' del Bet-Check. Tutti i campionati nei prossimi 3 giorni, uno solo nei prossimi 7; se le partite non bastano si completa con gli altri campionati e lo si scrive. "Rigenera altre partite" sotto la combinazione.
- Pulsante "Schedina" nella testata, visibile anche a schedina vuota (serve il tema 0.12.0).
- In fondo alla schedina: dipendenza patologica, probabilita' di vincita e commissioni.
- Bet-Check anche per Over e Under 3,5.

## 0.9.277
- Bet Builder, nota sul bonus multipla: "dell'8%" e "dell'11%" al posto di "del 8%" e "del 11%".

## 0.9.276 (Andrea)
- Bet Builder di Sisal: calcolato il bonus multipla. Il Bet Builder di una partita vale un evento solo, con la sua quota totale; su Eurobet conta invece ogni esito.

## 0.9.275 (Andrea)
- Bet Builder: aggiunto Sisal. Quota stimata come per Eurobet, dai risultati esatti e dal primo tempo di Sisal: su 6 prezzi veri di Bologna-Juventus lo scarto va da -2,5% a +5,3%. Senza bonus multipla finche' non sappiamo se il Bet Builder conta.

## 0.9.274 (Andrea)
- Bet-Check: "Primo e ultimo bookmaker" diventa "Differenza vincita tra 1° e ultimo bookmaker".

## 0.9.273 (Andrea)
- Radar: un crollo forte torna a partire dal 10%. Col 15% il filtro restava vuoto.

## 0.9.272 (Andrea)
- Bet Builder, X finale con 1 o 2 nel primo tempo: la stima di Eurobet era tra il 5 e il 10% troppo alta. Ora e' la media tra il nostro calcolo e quello col parziale/finale di Bwin. Arezzo-Vicenza, X + 2 nel primo tempo: 14,55 invece di 15,03, contro 14,50 vero.

## 0.9.271
- Bet-Check: una probabilita' sotto lo 0,05% si legge "<0,1%" e non piu' "0%".

## 0.9.270 (Andrea)
- Radar: un crollo forte parte dal 15% (prima 10%), anche nella domanda frequente e nell'archivio.
- Bet-Check, Split-Slip: con almeno 10 partite e una probabilita' sotto il 5% si vede la multipla divisa in due schedine su due bookmaker diversi, con probabilita', quote, bonus e vincite accanto a quelle della multipla intera. Non compare se un evento non ha una probabilita' o se nella schedina c'e' un Bet Builder.

## 0.9.269 (Andrea)
- Bet Builder con un esito del primo tempo: la stima di Eurobet usa le quote del primo tempo di Eurobet, non la media con Bwin. Il parziale/finale di Bwin resta solo per le rimonte (1 nel primo tempo e 2 finale, o il contrario). Arezzo-Vicenza, X + 2 nel primo tempo: 15,03 invece di 13,31, contro 14,50 vero.

## 0.9.268 (Andrea)
- Bet Builder con un esito del primo tempo: abbassate le quote stimate molto alte (Modena-Palermo, 2 + Over 2,5 + No Goal + X nel primo tempo: 189 invece di 208, contro 189,62 vero su Eurobet). Sotto circa quota 31 non cambia nulla.

## 0.9.267 (Andrea)
- Bet-Check del Bet Builder: nella multipla con bonus, tra Probabilita' e Profilo c'e' il riquadro "Valore bonus" in euro, che segue la puntata.

## 0.9.266 (Andrea)
- Bet Builder: sotto la quota stimata si legge da dove viene: dai risultati esatti (Eurobet) o dalle quote singole (Betsson, Bgame, Marathonbet). Se un esito comprende tutti gli altri la quota e' quella vera, quindi l'etichetta e' solo "Quota".
- Bet-Check del Bet Builder: la nota finale spiega che la probabilita' viene dai risultati esatti, senza il margine dei bookmaker.

## 0.9.265
- Bet Builder: il menu Duplica o Converti non si chiude piu' da solo se la stima arriva mentre e' aperto.

## 0.9.264 (Andrea)
- Bet Builder, Bet-Check: "Verifica la quota del tuo bookmaker". Si scrive la quota letta sul sito e si vede se e' sopra, in linea (entro il 4%) o sotto la nostra stima.
- Bet Builder: quando un esito comprende da solo tutti gli altri (3-0 con 1, No Goal e Over 2,5) c'e' un solo avviso, con i pulsanti per toglierlo o per tenere solo quello come quota singola in schedina.

## 0.9.263
- Elenchi delle partite: quelle in programma ancora senza quote mostrano "Quote in arrivo" al posto dei tre trattini. Partite iniziate, finite e annullate restano come prima.

## 0.9.262
- Modalita' scura (con il tema 0.11.0): colori scuri per quote, schedina, tabelle, schede e home. Il file assets/css/scuro.css e' generato da tools/scuro.py: va rigenerato a ogni modifica dei CSS.

## 0.9.261 (Andrea)
- Bet Builder, Bgame e Marathonbet: corrette le quote stimate di 1 + No Goal (3,34 contro 3,63 vero su Bgame) e X + Over 2,5 (4,90 contro 6,36). La correzione del No Goal vale anche per il 2.

## 0.9.260 (Andrea)
- Bet Builder, Bgame e Marathonbet: la quota stimata tiene conto del tipo di esiti. Con il Goal era troppo bassa (1 + Goal: 3,97 contro 4,90 vero).
- Bgame e Marathonbet rifiutano le stesse quattro coppie di Betsson; Bgame anche X + Goal.

## 0.9.259
- Quote: "Aggiorna adesso" non parte se un aggiornamento e' gia' in corso, e un aggiornamento lungo non perde il blocco.
- Schedina da telefono: il pannello e' dichiarato come finestra modale e il tasto Tab resta al suo interno.
- Copertura Live: calcolo sulla puntata arrotondata al centesimo, si mostra il saldo dell'uscita peggiore ("almeno").
- Tolta cop.png, una schermata di prova finita nel plugin con la 0.9.177.

## 0.9.258
- Bet Builder anche con Bgame e Marathonbet: massimo 2 esiti per partita, quota stimata dal prodotto delle due quote singole.
- Bonus multipla nel Bet Builder anche per Eurobet (conta ogni esito del Bet Builder, tutto entro 7 giorni), Bgame e Marathonbet (il Bet Builder non conta).
- Un avviso dice quanti eventi mancano al bonus, o al gradino successivo, con le regole di quel bookmaker.

## 0.9.257
- Schedina, bonus multipla di Eurobet: se una partita si gioca oltre 7 giorni da adesso il bonus è zero, come da regolamento. In Confronta un avviso lo spiega.

## 0.9.256
- Bet Builder multipla su Betsson: la vincita comprende il bonus multipla. Contano solo le quote singole da 1,25 in su, non il Bet Builder; la percentuale vale su tutta la vincita.
- Bet Builder, Betsson: tolto il tetto della quota equa, un prezzo vero (6,29) lo supera.

## 0.9.255
- Bet Builder, Betsson: X + Under 2,5, Over 2,5 + Goal, Under 2,5 + No Goal e X + No Goal non si possono unire, come sul suo sito. Un avviso lo spiega e la stima non compare.

## 0.9.254
- Bet Builder, Betsson: la quota stimata è il prodotto delle due quote singole meno il 5,5%, come fa il suo sito (7 prezzi veri, scarto massimo 5%), e mai sopra la quota equa. Sostituisce il margine del 24% della 0.9.252, che su X + Over 2,5 dava quasi il doppio.

## 0.9.253
- Pronostici all'indirizzo della partita: a partita finita title e description diventano "Risultato e Statistiche Casa-Ospite (risultato)", come le pagine partita senza articolo (regola di Andrea del 15/12). I testi scritti a mano, l'H1 e i dati salvati non cambiano.

## 0.9.252
- Bet Builder, Betsson: al massimo 2 esiti per partita (con 3 il suo sito toglie il Bet Builder). Un avviso lo dice quando si aggiunge, si converte o si duplica.
- Bet Builder, Betsson: margine suo, 24% invece del 15% di Eurobet; le stime erano troppo alte. Provvisorio: tarato su 2 prezzi veri.
- Bet Builder, vittorie larghe e rare senza gol subiti (es. 2 + Over 2,5 + No Goal): stima più alta e più vicina a Eurobet, scarto massimo dal 43% al 7% sui 4 prezzi veri.

## 0.9.251

- Bet Builder (Andrea): la stima usa i risultati esatti del bookmaker scelto, non la media con gli altri. Se non li fornisce (Betsson), resta la media.
- Bet Builder: sui risultati rari (3-0, 0-3...) si toglie piu' margine, come fanno i bookmaker; il margine del 23% sulle quote alte vale solo con un esito del primo tempo, altrimenti 15%. Tarato su 17 prezzi veri di Eurobet: Udinese-Atalanta, 1 + Over 2,5 + No Goal da 26,93 a circa 35, Eurobet 38,38.

## 0.9.250

- Popup della quota: colori nel grafico. Apertura blu, piu' alta verde, piu' bassa arancio, con i punti dello stesso colore sulla linea; area sfumata sotto la curva; quota ferma in evidenza.
- Popup della quota: con variazioni di pochi centesimi la scala non ripete piu' lo stesso numero, e la media dei bookmaker non si mostra se si e' mossa di un solo centesimo.

## 0.9.249

- Popup della quota: storico per tutti i mercati e tutti i campionati, non solo 1X2, Under/Over 1,5 e 2,5, Goal/No Goal e Doppia chance dei campionati principali. Nuova tabella bnc_quote_linee (una riga per partita), nessuna richiesta in piu' a odds-api.io. Lo storico dei mercati nuovi parte dall'installazione.
- Popup della quota: se la quota e' ferma lo dice in una riga e il grafico mostra la media dei bookmaker, quando quella si e' mossa. Niente piu' grafico piatto con tre riquadri uguali.
- Popup della quota: linea del grafico con le variazioni arrotondate.
- Tab Bet Builder: il titolo del pannello e' "Le tue combinazioni".

## 0.9.248

- Bet Builder: con piu' partite nello stesso riquadro, ognuna ha la sua × per toglierla in un colpo solo (con "Annulla").

## 0.9.247 (mai installata, compresa nella 0.9.248)

- Bet Builder: la scelta di Duplica e Converti ha un titolo ("Crea una copia su", "Passa a un altro bookmaker") e dice che restano gli stessi esiti con le quote del bookmaker scelto.

## 0.9.246

- Schedina, Bet Builder e popup della quota: "Esito 1", "Esito X" e "Esito 2" diventano "Vince Cagliari (1)", "Pareggio (X)" e "Vince Genoa (2)". Anche negli avvisi, nel Bet-Check e nel testo da condividere.

## 0.9.245

- Tabella dei mercati: il segno BB sul logo solo nei mercati che entrano nel Bet Builder. Via da Handicap, Rimborso in caso di pareggio, calci d'angolo e cartellini, e dalle partite gia' iniziate.
- Tab Bet Builder: l'etichetta "In schedina" sta a sinistra dell'esito, come "Bet Builder".

## 0.9.244 (comprende la 0.9.243, mai installata)

- Tabella dei mercati: il segno BB e' un'etichetta in alto a destra del logo, che cosi' resta allineato agli altri.

## 0.9.243

- Schedina: due tab, "Schedina" e "Bet Builder", ognuno con il suo cestino. Dal popup di una quota si sceglie "Aggiungi alla schedina" o "Aggiungi al Bet Builder" (solo calcio e solo operatori che lo offrono), con la scelta di quale Bet Builder usare e la quota che diventa.
- Tab Bet Builder: uno per operatore o piu', con quota stimata, puntata e due vincite, "Solo Bet Builder" e "Bet Builder multipla" (con le quote di altre partite dello stesso bookmaker, che entrano da sole dalla schedina). Duplica, Converti, Bet-Check e guida.
- Schedina: piu' esiti della stessa partita non formano piu' un Bet Builder da soli: un avviso permette di spostarli nel tab Bet Builder.
- Schedina: "Confronta" (classifica dei bookmaker) a fisarmonica, spazi verticali ridotti, "Annulla" dopo ogni modifica al posto della richiesta di conferma.
- Schedina: due risultati esatti, due multigol o due esiti opposti dei gol di una squadra ora si sostituiscono, prima si sommavano.
- Operatori: nuovo campo "Offre il Bet Builder". Vuoto vale Si' solo per Eurobet e Betsson. Nella tabella dei mercati di calcio c'e' il segno BB sotto il logo.
- Sicurezza: le virgolette nei testi di una schedina condivisa non possono piu' uscire dagli attributi della pagina.

## 0.9.242

- Bet Builder: con un risultato esatto la stima parte dalla sua quota vera e aggiunge solo la parte del primo tempo. Scarto massimo da Eurobet sceso da 24% a 11% su 5 casi (7% con la sola quota di Eurobet).

## 0.9.241

- Pagina partita (calcio): nuovi mercati "Multigol casa" e "Multigol ospite" (0-1, 1-2, 1-3... 5+). Entrano anche nella schedina, nella stima del Bet Builder e negli avvisi.

## 0.9.240 (comprende la 0.9.239, mai installata)

- Bet Builder: margine tarato su 13 quote vere di Eurobet, 15% fino a quota equa 7,5 e 23% da 12. Prima la stima era sempre piu' alta di Eurobet (dal 3% al 24%), ora quasi sempre entro il 5%.

## 0.9.239

- Controllo bet builder per gli amministratori: `/quote/prova-sgp` accetta anche `book` e `gambe` e restituisce le quote vere dei Bet Builder, per confrontarle con la nostra stima. Nessun cambiamento visibile agli utenti.

## 0.9.238 (Andrea; comprende la 0.9.237, mai installata)

- Bet Builder: primo tempo (esito 1X2, Under/Over) e parziale/finale entrano nella stima insieme al risultato finale, prima si moltiplicavano a parte. Roma-Frosinone, 1 + Over 2,5 + No Goal + X nel primo tempo: da 19,86 a circa 53, Eurobet 53,11.
- Bet Builder: il margine cresce sulle quote alte (8% fino a quota equa 7,5, 21% da 10), tarato su 15 partite e 1.447 quote vere. Le rimonte (1/2, 2/1) usano le quote del parziale/finale.
- Bet Builder: una selezione in piu' non abbassa mai la quota; con una sola selezione che conta vale la sua quota.
- Bet Builder: segnala anche le selezioni del primo tempo superflue o impossibili. Le combinazioni molto rare non risultano piu' impossibili.
- Schedina: 1X2 e Under/Over del primo tempo si possono aggiungere insieme, prima uno prendeva il posto dell'altro.
- Parziale/finale: etichette 1/X, X/1... prima due esiti diversi avevano lo stesso nome (1X, 12, X2).

## 0.9.236

- Pagina partita (calcio): nuovo mercato "Multigol" (1-2, 1-3, 2-4... 7+) con le quote dei bookmaker che lo danno.
- Schedina e Bet Builder: il multigol si aggiunge come gli altri, entra nella stima e segnala le selezioni gia' contenute o impossibili.

## 0.9.235 (Andrea)

- Bet Builder: stima ricalibrata sulle quote vere di Eurobet. Un solo margine dell'8% alla fine (prima due margini sommati), sulle probabilita' dei risultati esatti senza margine.
- Si aggiungono i risultati larghi che le tabelle dei bookmaker non hanno (5-0, 0-5...). Roma-Frosinone, 1 + Over 2,5 + No Goal: da 4,91 a circa 6,7, Eurobet 6,64.

## 0.9.234

- Pagina partita (calcio): nuovi mercati "Gol casa" e "Gol ospite", Under/Over dei gol di una sola squadra. Per ora li danno Eurobet e Bwin.
- Schedina: si aggiungono con il "+" come gli altri. Il Bet Builder li usa nella stima e segnala le selezioni gia' contenute o che non possono uscire insieme.

## 0.9.233

- Controllo multigol per gli amministratori (`/wp-json/betnero/v1/quote/prova-mercati?evento=`): quali dei nostri bookmaker danno le quote sul numero di gol. Nessun cambiamento per i visitatori.

## 0.9.232

- Popup della quota nella pagina partita: se un altro bookmaker paga di piu', si legge subito "Più alta: 3,75 su DomusBet · usa questa". Un tocco e il popup passa a quella quota.

## 0.9.231 (segnalazione di Andrea)

- Schedina: dalla pagina partita entra la quota cliccata, con il suo bookmaker. Prima entrava sempre la piu' alta. Se un altro paga di piu', sotto compare "Più alta: 3,75 su DomusBet · usa questa".
- Se il bookmaker cliccato e' tra quelli di "Ho già un conto su", vale la regola di prima: la migliore tra gli altri.

## 0.9.230

- Pronostici: "Programma" con giorno e ora, come per gli articoli. Fino all'uscita la partita mostra la pagina automatica; all'uscita la cache si svuota da sola. Orario passato o dopo l'inizio della partita: resta in bozza con un avviso.
- Tolta l'importazione da JetEngine (poteva sovrascrivere tutti gli operatori), con l'inventario Crocoblock e il ripiego sulle query di JetEngine. Resta "Recensioni a blocchi".
- /aggiorna: ref obbligatorio. Senza, installava main (0.8.5).
- Quote piu' alte: titolo fuori dalla chiave della cache e niente cache per i campionati senza partite, cosi' le chiamate pubbliche non riempiono il database.
- tools/test-core.php: prova dell'orario di uscita e della cache delle quote piu' alte (fuori dallo zip).

## 0.9.229

- Ho gia' un conto su: un bookmaker escluso dall'utente e poi tolto dal sito non si conta piu' tra gli esclusi (testo e classifica).
- tools/test-schedina.js: prova automatica degli esclusi e degli 8 casi della Copertura (fuori dallo zip).

## 0.9.228

- Classifica: righe centrate in verticale (loghi, nomi, numeri e Ultime 5). Prima il tema le allineava in alto.

## 0.9.227

- Testi piu' neutri, senza inviti a giocare: "Gioca su X" diventa "Vai su X", "Gioca" diventa "Vai al sito" (schedina, popup, Prossime partite, marcatori, maggiorate). "Dove giocare questa multipla" diventa "Confronto bookmaker per questa multipla".
- Copertura Live e Cash-Out: niente piu' "punta", "devi puntare", "guadagno garantito", "conviene"; ora "servono", "richiede", "saldo netto", "piu' favorevole", "sconsigliata".
- Riquadro bonus nelle pagine campionato e partita: "Scommetti sulla X con i bonus di benvenuto" diventa "Bonus di benvenuto per la X".

## 0.9.226 (documento "correzioni schedina" di Andrea)

- Ho gia' un conto su: sottotitolo che spiega lo stato (nessuno escluso, N esclusi con "Ripristina tutti", tutti esclusi). Il bookmaker toccato diventa grigio scuro "✕ Nome (escluso)".
- Copertura Live e Cash-Out: verde solo con un guadagno vero (copertura o Cash-Out, con i testi del documento), giallo quando si perde comunque, anche nel caso in cui il Cash-Out perde meno della copertura. Quota live non valida: "Inserisci una quota live superiore a 1,00".

## 0.9.225

- Prossime partite (pagina partita): la riga intera porta alla partita, come nelle liste quote. Le quote aprono sempre il popup.

## 0.9.224

- "Sampdoria Genoa" / "Sampdoria Genova" diventa "Sampdoria" ovunque passino i nomi delle squadre (liste, pagine partita, schedina, popup, Radar).
- Marcatori: anche qui i nomi delle squadre passano per la stessa pulizia.

## 0.9.223

- Popup delle quote: dopo "Aggiungi alla schedina" (o "togli") si chiude da solo.

## 0.9.222

- Copertura Live e Cash-Out: la vincita potenziale e' la stessa del piede della schedina (bookmaker scelto in classifica, bonus compreso), non piu' quella con le quote migliori di bookmaker diversi.

## 0.9.221

- Pagine campionato: le partite in programma arrivano fino ai giorni impostati in Operatori > Quote (ora 14), non piu' solo 7. La prossima giornata di Serie A dopo la sosta compare subito.

## 0.9.220

- Schedina: su desktop non si riapre piu' da sola cambiando pagina. Con Velox compariva al primo movimento del mouse e la pagina si stringeva di colpo. Resta il pulsante "Schedina" in basso per aprirla.

## 0.9.219

- Quote compatte a schedina aperta solo sugli schermi fino a 1440 px (Andrea). Sopra le quote restano come prima.

## 0.9.218

- Desktop a schedina aperta (Andrea, proposta C): quote piu' compatte nelle liste, cosi' i nomi delle squadre si leggono anche su schermi da 1280 px con zoom al 100%. Il tasto Quote resta.

## 0.9.217

- Schedina (Andrea): ogni esito resta con la sua quota migliore e il suo bookmaker anche quando se ne aggiungono altri. La quota del bookmaker primo in classifica compare solo come nota ("su Betsson 2,30").
- Pagina partita: niente piu' "+" accanto agli esiti dei mercati. Ogni quota apre il popup con il bookmaker della cella, "Gioca su" e "Aggiungi alla schedina". Un esito gia' in schedina mostra la spunta.
- Moduli Prossime partite e Partite in evidenza: le quote aprono lo stesso popup e si aggiungono alla schedina.
- Desktop a schedina aperta: nascosta la colonna dei banner operatori, cosi' i nomi delle squadre restano leggibili.

## 0.9.216

- robots.txt (Andrea): asterisco finale su tutte le righe Allow delle competizioni (/scommesse-sportive/.../*). Per Google e' equivalente a prima.

## 0.9.215

- Archivio del Radar: l'elenco mostra tutte le segnalazioni dei 30 giorni, non solo le ultime 40 (il titolo diceva "Vedi le 60" e ne mostrava 40).

## 0.9.214

- Podio operatori di nuovo come prima (Francesco): il popup delle quote della 0.9.210 usava le stesse classi (.bnp, .bnp-go) e lo rendeva bianco, senza titoli e piu' stretto. Le classi del popup ora sono .bnqp-*.

## 0.9.213

- robots.txt (Andrea): Allow /scommesse-sportive/calcio/supercoppa-italiana/ nella sezione Calcio, per far indicizzare le partite di Supercoppa.

## 0.9.212

- Operatori > Pronostici: la partita si sceglie con i filtri al posto del menu a tendina. Sport, campionato (principali in cima, con il numero di partite), ricerca squadra, quando (oggi, domani, prossimi 7 giorni, weekend, tutte o una data) e stato (da giocare, in corso, finite negli ultimi 7 giorni, senza pronostico). Elenco per giorno con lo stato del pronostico: se c'e' gia', "Modifica" apre quello. I filtri restano salvati nel browser. Nuovo endpoint /pronostici/partite (solo per chi scrive articoli).

## 0.9.211

- Menu Partita (Operatori > Pronostici e riquadro Quote): prima le partite da giocare, poi quelle finite nella settimana. Le finite riempivano il limite di 2000 righe e le partite dei campionati non principali piu' avanti nel tempo sparivano (Inter-Lazio di Supercoppa).

## 0.9.210

- Liste quote come Oddspedia: niente "+" sulle quote. Toccando una quota si apre un popup (in basso su mobile, al centro su desktop) con "Gioca su", "Aggiungi alla schedina", l'andamento della quota (grafico, apertura, piu' alta, piu' bassa) e il link a tutte le quote della partita. La quota in schedina resta bordata di verde.
- Andamento dallo storico del Radar (nuovo endpoint /quote/andamento): fuori dai campionati del Radar il popup lo dice.
- La riga della partita porta alla pagina della partita (o all'articolo, se c'e').
- Pulsante "Quote" senza pronostico con sfondo e bordo azzurri, come "Mostra tutti".
- Schedina (Carmelo): nella classifica "Dove giocare questa multipla" compaiono solo i bookmaker che quotano tutte le partite.

## 0.9.209

- Schedina (Andrea): da 2 eventi in su la classifica "Dove giocare questa multipla". Per ogni bookmaker la multipla con le sue quote e il suo bonus, ordinata per vincita; le selezioni mostrano le quote del bookmaker scelto, in fondo "Vincita su" e "Gioca su". Primi 3 bookmaker e "Mostra tutti". Il riquadro Bonus multipla separato non c'e' piu'.
- Bet-Check a fisarmonica, con i riquadri Probabilita', Valore bonus e Profilo, quota media per evento e differenza tra primo e ultimo bookmaker.
- Condivisione con icone tonde; "Svuota la schedina" diventa un cestino nella testata, con conferma.

## 0.9.208

- Supercoppa: indirizzo /calcio/supercoppa-italiana/ e nome "Supercoppa Italiana" al posto di "Super Cup Italia".
- Bet Builder: quando gli esiti sono incompatibili l'avviso compare una volta sola (in cima), non anche in fondo.

## 0.9.207
Correzioni dal documento di Andrea "Radar e bet builders correzioni".
- Radar: nuova domanda nelle FAQ "Cos'è un crollo forte?" (soglie lette da bnc_radar_soglie).
- Schedina, "Ho già un conto su": i bookmaker messi da parte non compaiono piu' tra i consigliati del bonus multipla (se li segni tutti restano tutti).
- Schedina: a ogni aggiornamento (filtro conti, Bet-Check, rimozioni) resta nella posizione in cui era, senza saltare.
- Bet-Check: finito il controllo la schedina si porta all'inizio del riquadro; nuovo pulsante "Chiudi" per tornare a prima.
- Bet Builder: esiti incompatibili (1 con 0-3, 1 con 1-2) segnalati con "Gli esiti selezionati sono incompatibili" e icona rossa su ogni esito in conflitto, con il nome dell'esito con cui litiga, come Eurobet. Risultato esatto riconosciuto nel Bet Builder (codice R21 = 2-1, anche nella stima sul server): 1 + Over 2,5 + 2-1 segna 1 e Over 2,5 come gia' contenuti.
- Pagina partita: il risultato esatto 1-2 era scritto "12" (scambiato per la doppia chance).

## 0.9.206
- Schedina aperta su computer: la pagina si bloccava perche' la classe bns-side messa sulla pagina era la stessa del riquadro bonus laterale (overflow: hidden, sfondo blu). Classe rinominata in bns-col. Il difetto c'era dalla 0.9.178 sugli schermi da 1280px in su.

## 0.9.205
- Schedina: da 641px in su (computer e tablet) e' un pannello a destra senza velo, la pagina sotto resta scorrevole e si possono aggiungere altre quote a schedina aperta (Andrea). Sotto i 1280px il pannello copre la parte destra della pagina; da 1280px la pagina si sposta come prima. Da telefono resta il pannello dal basso.
- Prossime partite (pagina partita): 6 partite di riserva nascoste; quando quelle in elenco iniziano, entrano le successive, fino a 6 (prima su Benevento-Pisa ne restavano 2).

## 0.9.204
- Tabella partite: negli sport senza pareggio (tennis, pallavolo, basket e gli altri diversi dal calcio) due colonne, 1 e 2, piu' larghe, se nessun bookmaker quota la X (richiesta di Andrea). Il calcio resta a tre colonne.

## 0.9.203
- Pagine campionato (Serie A e le altre): la scheda Partite si ricarica dopo l'apertura della pagina, come la tabella di Scommesse Sportive, e ogni minuto se c'e' una partita in corso. Prima restava ferma alla copia in cache (da mobile anche di ore: Andrea non vedeva Frosinone-Lazio finita e Lecce-Inter live).

## 0.9.202
- Pagine Scommesse per sport: "Partite in evidenza" mostra le partite dello sport della pagina (Volley mostrava il calcio). Pagina Volley riconosciuta come pallavolo anche nel menu. Negli sport diversi dal calcio niente ripiego sulle partite di calcio: se non ce ne sono, il riquadro non compare (anche nelle pagine partita).
- Commenti di versione corretti in betnero-core.php (match-state 0.9.182, registro 0.9.195).

## 0.9.201
- Archivio storico del Radar (Andrea, Fase 2 punto 4): sotto le FAQ del blocco, i crolli oltre la soglia degli ultimi 30 giorni con risultato finale e percentuale di esiti usciti, in un <details> (nella pagina per Google). Spento finche' Andrea non da' l'ok (filtro bnc_radar_archivio); anteprima per gli amministratori su /wp-json/betnero/v1/radar/archivio.

## 0.9.200
- Bet Builder: stima piu' prudente. Margine dell'1X2 una volta piu' 20% per ogni selezione oltre la prima (filtro bnc_bb_margine_extra), tarato sull'esempio Eurobet di Andrea (Lecce-Inter 2 + No Goal + Over 3,5: 7,78 da Eurobet, stima da 10,90 a circa 8,5).

## 0.9.199
- Bet Builder (Andrea, esempio Eurobet): le selezioni gia' contenute nelle altre (Over 2,5 con Over 3,5, X2 con 2, Over 1,5 con Goal...) sono segnalate e non contano nella stima. Riconosciute tutte le linee Under/Over (0,5...9,5) nella stima.
- REST /schedina/combo: numeri corti nel JSON.

## 0.9.198
- Bet Builder: la stima dai risultati esatti si riallinea alle probabilita' di 1X2 e Under/Over 2,5 (la tabella dei bookmaker non ha i risultati larghi e sottostimava le vittorie nette: Lecce-Inter, 2 stimato a 1,45 contro 1,28). Numeri puliti nella risposta REST.

## 0.9.197
- Bet Builder nella schedina: piu' esiti della stessa partita restano insieme (un esito nuovo dello stesso mercato sostituisce il vecchio) e formano una riga "Bet Builder" con la quota stimata dalle quote dei risultati esatti e dal margine medio dei bookmaker (REST /schedina/combo). Selezioni incompatibili segnalate. Quota totale, Bet-Check e bonus multipla contano il Bet Builder come un evento.

## 0.9.196
- Bet-Check sugli altri mercati: oltre a 1X2 e Doppia chance (ora anche 12 e gli esiti aggiunti dalla pagina partita), controlla Under/Over 1,5 e 2,5 e Goal/No Goal. Alternativa piu' prudente anche per Over 2,5 e Goal (Over 1,5).
- Radar (Andrea): di base 8 card, ordinate per rilevanza (prima le partite con piu' segnali) anche sul singolo campionato.

## 0.9.195
- Registro dei segnali del Radar (base dell'archivio storico verificato, Andrea Fase 2 punto 4): a fine sync salva in una tabella nuova gli esiti con calo o valore oltre soglia, con il calo piu' forte e il valore piu' alto visti prima della partita. Le soglie si applicano in lettura. Nessuna uscita sul sito; controllo per gli amministratori su /wp-json/betnero/v1/radar/registro.

## 0.9.194
- Radar da telefono (Andrea, Fase 1 punto 1): le partite scorrono in un carosello orizzontale (scroll-snap), una card per volta con la successiva che si intravede. Da computer resta l'elenco.

## 0.9.193
- Radar su piu' campionati (Andrea, pagina Scommesse Sportive): con campionato "tutti" il blocco unisce tutti i campionati del Radar, prima le partite con piu' segnali e poi le piu' vicine; ogni card mostra il campionato. Titolo "Radar quote calcio".

## 0.9.192
- Schedina, bonus multipla (Andrea, Fase 1 punto 7): quando a un bookmaker manca un solo evento per il bonus, il pulsante "+ Aggiungi un evento" ne aggiunge uno con un tap. Lo sceglie /schedina/suggerisci: partita dei campionati del Radar nei prossimi 3 giorni non gia' in schedina, esito 1X2 o doppia chance di quel bookmaker con la quota piu' bassa sopra la minima (almeno 1,25).

## 0.9.191
- Pagina partita: Risultato esatto mostrava una sola riga "odds" (righe "labelled" dell'API): ora una riga per risultato ("2-1", "0-0"...), anche con il "+" della schedina.
- Handicap europeo: la X porta la linea, es. "X · Pareggio (-1)", cosi' le linee non si confondono nella schedina.

## 0.9.190
- Pagina partita (Andrea): il "+" della schedina su tutti i mercati e tutte le linee, non solo sull'1X2. Esiti con lo stesso nome del Radar ("1", "Over 2,5", "Goal", "1X"); gli altri col nome del mercato ("Risultato esatto: 2-1").

## 0.9.189
- Radar: aggiunto Under/Over 1,5 (Andrea). bnc_odds_price accetta la linea dell'Under/Over; mercati del Radar descritti in bnc_radar_mercati() con chiavi uniche nello storico.

## 0.9.188
- Radar: oltre all'1X2 segue Under/Over 2,5, Goal/No Goal e Doppia chance, con schede per mercato; filtri e conteggi per mercato; quota reale della Doppia chance normalizzata su 2. Lo storico salva anche questi mercati (colonna esito varchar(5)).
- Schedina, "Ho già un conto su…" (Andrea): i bookmaker segnati si mettono da parte e si mostra la quota migliore tra gli altri operatori; se nessun altro ha l'esito, o sono segnati tutti, la migliore tra i conti dell'utente. FAQ aggiornate.

## 0.9.187
- Pagine partita senza quote: tolto il riquadro "BONUS Scommetti su Casa-Ospite"; torna da solo quando arrivano le quote (Andrea, 16/12).
- FAQ del Radar: aggiunte "Ho già un conto su…", Saldo Reale e Fun Bonus, Copertura Live e Cash-Out (dal manuale, riscritte come funziona la schedina).

## 0.9.186
- Caroselli di articoli (blocco Query, es. "Articoli sulle Slot" in sidebar): escluso l'articolo che si sta leggendo (Francesco, 16/12). Il suo filtro nel functions.php del tema si perdeva a ogni aggiornamento del tema.

## 0.9.185
- Schema SportsEvent: se API-Football non ha ancora lo stadio di una partita (es. Milan-Como, Sassuolo-Parma) si usa lo stadio di casa della squadra che gioca in casa.

## 0.9.184
- Schema SportsEvent (Search Console di Andrea, 16/12): aggiunto lo stadio (location) dal calendario di API-Football; tolto superEvent, che Google leggeva come un secondo evento senza data e senza luogo, sostituito da organizer. Aggiunti description, endDate (inizio + 2 ore), performer e image (stemmi).
- Il calendario della Serie A e quello dei prossimi giorni salvano lo stadio di ogni partita; dopo l'aggiornamento la lettura dei dati calcio parte subito, una volta.

## 0.9.183
- Schema SportsEvent anche sui pronostici che stanno all'indirizzo della partita (es. Roma-Juventus).

## 0.9.182
- Pagine partita (Andrea, 15/12): title, H1 e description secondo lo stato. Senza quote "Calendario e Precedenti Casa-Ospite (data)", con le quote "Quote e Bonus Scommesse Casa-Ospite (data) | Torneo", finita "Risultato e Statistiche Casa-Ospite (risultato)".
- Riquadro in cima che rimanda all'altra sfida tra le stesse squadre a campi invertiti, secondo il suo stato; "Match concluso" mostra il risultato e il ritorno.
- Schema SportsEvent con la data d'inizio.
- Tolta bnc_cal_waiting_seo, sostituita da bnc_ms_head (inc/match-state.php).

## 0.9.181
- Trasferimento: si possono scrivere anche i titoli social di Yoast (Facebook e X) di una pagina.

## 0.9.180

- Pagine partita: un solo `<link rel="canonical">`. Da quando sono indicizzate Yoast stampava anche il suo, uguale al nostro; ora resta solo quello del plugin (indirizzo della partita).

## 0.9.179

- IndexNow: lo stesso articolo o pagina si invia al massimo una volta ogni 10 minuti. Prima ogni salvataggio partiva due volte (l'editor salva in due richieste) e ogni salvataggio ravvicinato ripartiva da capo.

## 0.9.178

- Schedina su desktop (da 1280 px): il cassetto diventa una colonna laterale a destra, senza velo scuro; la pagina si stringe e resta scorrevole e cliccabile. Se è aperta, resta aperta cambiando pagina (nella stessa scheda del browser) finché non si chiude. Su telefono e tablet resta il cassetto di prima.
- Dati strutturati FAQPage per le domande frequenti stampate da PHP: quelle della pagina campionato (prima non avevano i dati strutturati) e quelle nuove del Radar, uniti in un solo FAQPage con le eventuali FAQ Betnero della pagina. Nessun FAQPage se la pagina ne ha già uno scritto a mano o il blocco FAQ di Yoast.
- Blocco Radar: sezione "Domande frequenti sul Radar quote" (calo, quota reale, valore, bookmaker fermo, schedina, nessuna vincita garantita e 18+), con interruttore nel blocco. Testi in bozza da rileggere con Andrea e Francesco.

## 0.9.177

- Copertura Live e Cash-Out nel cassetto della schedina (riquadro apribile). Puntata e vincita potenziale già compilate dalla schedina (modificabili), si scrivono la quota live dell'esito opposto e, se c'è, l'offerta di Cash-Out. Calcolo: copertura = vincita potenziale / quota live, risultato uguale comunque finisca (vincita meno copertura meno puntata), confronto con Cash-Out meno puntata e quale conviene. Suggerisce l'ultima partita della schedina e il suo esito opposto (1 diventa X2, 2 diventa 1X, X diventa 12).

## 0.9.176

- Condivisione della schedina nel cassetto: WhatsApp, Telegram, Facebook, X e "Copia link". Il link è la pagina corrente con `?bns=` (la schedina codificata: partite, esiti, quote, bookmaker). Chi lo apre ritrova la schedina nel cassetto aperto, il parametro sparisce dall'indirizzo; se ha già una sua schedina, gli chiede se sostituirla. Link e loghi dei bookmaker vengono sempre dal sito, non dal link. Nel testo di WhatsApp e Telegram gli eventi con esito e quota e "18+ Gioca responsabilmente".

## 0.9.175

- Bet-Check di base nella schedina (`inc/betcheck.php`, REST `betnero/v1/schedina/check`): pulsante "Controlla la schedina". Dalle quote salvate calcola la probabilità di ogni esito senza margine (media 1X2 dei bookmaker, probabilità normalizzate) e la probabilità che la schedina vinca.
- Avvisi: evento più rischioso con alternativa più prudente dalle quote vere (1 diventa doppia chance 1X, 2 diventa X2, X diventa Under 2,5) e pulsante "Sostituisci"; partite della stessa giornata dello stesso campionato (3 o più); stessa squadra in più partite; quota totale alta (probabilità sotto il 5%). Le quote maggiorate e gli eventi senza 1X2 di più bookmaker restano fuori dal calcolo, e lo dice.

## 0.9.174

- Quote maggiorate in schedina: nelle quote maggiorate collegate a una partita c'è il "+" per metterle in schedina. In schedina hanno l'etichetta "Maggiorata", la quota normale barrata e si giocano solo sul loro bookmaker (avviso se non è tra i propri conti).
- Trasparenza: con almeno una maggiorata, sotto la vincita potenziale la divisione tra Saldo Reale (calcolato con le quote normali) e Fun Bonus (la parte in più), con la nota di controllare le condizioni del bookmaker. Se una maggiorata non ha la quota normale, solo la nota.

## 0.9.173
- Schedina: "Ho già un conto su…". L'utente sceglie i bookmaker dove è registrato (salvati nel browser) e ogni evento mostra la quota migliore solo tra quelli; se nessuno ha la quota resta la migliore in assoluto, con un avviso. Quota totale, vincita e bonus multipla seguono le quote scelte.
- I pulsanti "+" di tabelle quote, pagina partita e Radar portano le quote di tutti i bookmaker dell'esito.

## 0.9.172
- Operatori > Bonus multipla: nuovi campi "Quota minima per evento (calcolo)" e "Scala del bonus" (una riga per numero di eventi: eventi = percentuale).
- Schedina: da 2 eventi in su compare il riquadro Bonus multipla con la percentuale e l'importo di ogni bookmaker, quanti eventi mancano e quanto si guadagna con un evento in più; nel piede della schedina il bonus migliore sempre in vista.

## 0.9.171
- eventi-sitemap.xml: le partite della Serie A seguono la stessa regola degli altri campionati principali (solo partite con le quote, dal giorno prima in avanti) invece di tutta la stagione. Le pagine del calendario restano online.

## 0.9.170
- FAQ "Ogni quanto si aggiornano le quote?" (pagine partita e campionato) e nota delle quote a partita iniziata: niente più "calcio d'inizio" o "fischio d'inizio", testo valido per tutti gli sport.

## 0.9.169
- Testo dinamico Serie A: posizione al femminile per le squadre femminili ("l'Inter, 2ª in graduatoria"). Sulle partite finite la frase "alla luce di questo risultato" compare solo se la classifica attuale è quella subito dopo la partita; altrimenti una frase neutra sulla classifica di oggi.

## 0.9.168
- Serie A: testo dinamico in 3 paragrafi sulle pagine partita secondo lo script di Andrea (pre partita e partita finita), con correzioni: favorita decisa dalle quote, vincente e perdente, accordo di genere, conteggio reale dei precedenti, articoli corretti. Durante il live resta il paragrafo breve.

## 0.9.167

- IndexNow: nel registro degli invii anche il messaggio che IndexNow restituisce, per capire il 403 "chiave non valida" del primo invio.

## 0.9.166

- IndexNow (file Miglioramenti di Andrea): ogni ora gli indirizzi nuovi di eventi-sitemap.xml (stesse regole della sitemap, solo campionati in Allow nel robots.txt) vengono segnalati a api.indexnow.org; articoli e pagine quando vengono pubblicati o aggiornati (tranne i noindex). Chiave servita su /<chiave>.txt. Stato per gli amministratori su /wp-json/betnero/v1/seo/indexnow (?invia=1 per lanciare subito).

## 0.9.165

- Pagine partita (file Miglioramenti di Andrea): il breadcrumb passa da sport e campionato, per esempio Home » Scommesse » Scommesse Calcio » Serie A » Quote Parma-Atalanta, anche nei dati strutturati BreadcrumbList. Prima era solo Home » Quote Parma-Atalanta.

## 0.9.164

- Schedina: gli esiti aggiunti prima della 0.9.157 (o da una pagina rimasta in cache) non avevano il link al bookmaker. Ora link e logo si ricavano dal nome del bookmaker, quindi ogni quota ha il pulsante "Gioca".

## 0.9.163

- /blog/pronostici/ (file Miglioramenti di Andrea): sopra le schede degli articoli, tab a pillola verso le pagine quote dei campionati (Quote Serie A, Quote Champions, Quote E. League, Quote Serie B, Quote P. League, Quote Liga, Quote Bundesliga), con il nome completo nel title. Al massimo 7 e solo campionati con partite nei prossimi 14 giorni: quando le coppe sono ferme entrano Ligue 1 e le altre; durante uno Slam il tennis passa davanti alla Bundesliga. Su mobile scorrono in orizzontale.

## 0.9.162

- Prossime partite su mobile: "Quote scommesse" su una riga sua sopra le squadre, e i nomi possono andare a capo (con la 0.9.161 si tagliavano con i puntini).

## 0.9.161

- Prossime partite (file Miglioramenti di Andrea): il link della partita ora dice "Quote scommesse Casa – Ospite", con "Quote scommesse" in piccolo davanti alle squadre, anche su mobile.

## 0.9.160

- Partite in evidenza (richieste di Andrea, file Miglioramenti): nei pronostici mostra prima le partite dello stesso campionato e mai la partita del pronostico stesso; se non bastano, pesca come prima dagli altri tornei principali. La partita (squadre e loghi) ora e' cliccabile. Il pulsante dice "Quote scommesse Casa – Ospite" al posto di "Vedi le quote" (resta "Leggi il pronostico" quando c'e' il pronostico).

## 0.9.159

- Controllo bet builder per gli amministratori (`/wp-json/betnero/v1/quote/prova-sgp`, con `?evento=` facoltativo): quali bookmaker odds-api.io copre per le quote combinate della stessa partita e quali esiti dei nostri bookmaker si possono combinare. Nessun cambiamento visibile agli utenti.

## 0.9.158

- Nuovo blocco **Single CTA** (Betnero): un solo operatore con la grafica della classifica (logo, bonus, badge, voto, Vai al sito, Leggi la recensione, 18+ T&C), senza posizione e senza parere dell'esperto. Nelle impostazioni si sceglie Casino o Scommesse e poi l'operatore.

## 0.9.157
- Schedina: per ogni quota il logo del bookmaker che la offre e il pulsante "Gioca" con il suo link (stessa scheda o nuova scheda come impostato nell'operatore).
- Schedina ridisegnata: testata blu, una scheda per partita, quota totale, puntata e vincita potenziale fisse in fondo.
- Schedina sotto la barra di amministrazione di WordPress, non piu' coperta.

## 0.9.156
- Prossime partite (pagina partita): al massimo 6 partite; se ce ne sono di piu', in fondo il link "Vedi tutte le partite di <campionato>" verso la pagina del campionato.

## 0.9.155
- Tabelle dei mercati da telefono (anche Altri mercati): scorrendo fino in fondo, lo sfondo grigio della riga dei loghi e le linee arrivano fino all'ultimo bookmaker, che non resta piu' tagliato a meta'.

## 0.9.154
- Partite in evidenza: stemma e nome di ogni squadra restano insieme. Con nomi lunghi va a capo la squadra intera, non il solo logo.

## 0.9.153
- Tutti i bonus a confronto: le schede dei bookmaker non finiscono piu' contro il bordo del box, partono allineate al titolo.

## 0.9.152
- Loghi con le iniziali (squadre senza stemma, es. KuPS): cerchio allineato al nome della squadra e sigla centrata nel cerchio.

## 0.9.151
- Tabelle quote: squadre a 13px normali (non piu' 15px in grassetto, 14px da telefono), data e ora a 12px leggere (non piu' 13px in grassetto).

## 0.9.150
- Pagina partita: la scheda Indisponibili si nasconde quando API-Football non da' nessun dato (Coppa Italia, Conference League, Serie B), invece di scrivere "Nessun indisponibile segnalato" per tutte e due le squadre.

## 0.9.149
- Classifica dopo le partite: si rilegge ogni 15 minuti da 1h50 dopo il calcio d'inizio finche' non cambia davvero (sempre almeno fino a 2h30), al massimo per 6 ore. Prima ci si fermava a 2h30 anche se API-Football non l'aveva ancora aggiornata (Atalanta-Genoa).

## 0.9.148
- Tabelle per sport intero (pagina Calcio): le partite in corso ricompaiono con LIVE, minuto e risultato. Quando il fornitore delle quote segnava la partita come iniziata, la riga veniva esclusa.

## 0.9.147
- Pagina partita: il riquadro delle altre partite si chiama sempre "Prossime partite di <campionato>" (tolto il confronto dei turni della 0.9.146).

## 0.9.146
- Pagina partita, riquadro "Altre partite della giornata": il titolo resta cosi' solo se tutte le partite mostrate sono dello stesso turno della partita della pagina; altrimenti diventa "Prossime partite di <campionato>" (Andrea). Turno dal calendario della Serie A, per gli altri campionati da API-Football.

## 0.9.145
- Pronostici scritti a mano ("Quote e Bonus Scommesse – Pronostico Casa-Ospite | Torneo"): aggiornati una volta sola al titolo nuovo "Quote e Bonus Scommesse Casa-Ospite: Pronostico e Analisi" (Andrea). L'indirizzo non cambia.

## 0.9.144
- Pronostici: nuovo titolo (H1) "Quote e Bonus Scommesse Casa-Ospite: Pronostico e Analisi" (Francesco). I pronostici gia' creati col titolo "Pronostico Casa-Ospite: quote e analisi" vengono aggiornati una volta sola; l'indirizzo delle pagine non cambia, nemmeno risalvando.

## 0.9.143
- Barra laterale degli articoli: lo stile del blocco Gutenkit Blog Posts si carica solo se l'articolo usa quel blocco nel testo. Prima, negli articoli con altri blocchi Gutenkit, l'elenco della barra finiva su 3 colonne strette (segnalazione di Francesco).

## 0.9.142
- Pagina partita, riquadri delle quote migliori in alto (1 X 2): logo del bookmaker al posto del nome, come nelle tabelle.

## 0.9.141
- Controllo per amministratori /betnero/v1/calcio/prova-indisponibili?lega=136: copertura di API-Football e indisponibili del campionato (2 richieste a chiamata).

## 0.9.140
- Pagine campionato, scheda Risultati: solo la giornata dell'ultimo risultato, non piu' gli ultimi 7 giorni (campionati con dati API-Football; per gli altri resta come prima).
- Il calendario API-Football salva anche la giornata; dopo l'aggiornamento viene riletto una volta subito.

## 0.9.139
- Tabelle quote per sport (Calcio, Scommesse): l'intestazione di ogni torneo (es. Italia / Serie A) e' un link alla pagina del campionato, con freccia.

## 0.9.138

- Classifica e widget partita: le ultime 5 erano al contrario (API-Football mette per prima la piu' recente). Ora vanno dalla piu' vecchia alla piu' recente, a destra, come Google.
- Domanda frequente della pagina campionato: la classifica si aggiorna dopo ogni partita.

## 0.9.137

- Tabelle per sport intero (pagina Calcio): con il limite di partite si scelgono prima i campionati principali (Serie A, Serie B, coppe, Premier, Liga, Bundesliga, Ligue 1), poi gli altri.
- Nelle tabelle delle prossime partite compaiono anche le partite in corso, solo quelle con il risultato live.

## 0.9.136

- Classifica dopo ogni partita piu' rapida: si rilegge a 1h50, 2h10 e 2h30 dal calcio d'inizio (prima solo a 2h30). La cache delle pagine si svuota solo se la classifica e' davvero cambiata.

## 0.9.135

- Tabelle quote da telefono: con nomi lunghi (oltre 16 lettere in tutto) le squadre vanno una per riga invece di tagliarsi; colonna dell'orario piu' larga per l'etichetta LIVE; scritta Intervallo piu' piccola.

## 0.9.134

- Tabelle quote da telefono: il risultato su una riga ("1 - 1") invece che in colonna.

## 0.9.133

- Risultato live: etichetta rossa LIVE con pallino pulsante sopra il minuto nelle tabelle quote e nel blocco quote della partita (sparisce a partita finita).

## 0.9.132

- Risultato live: nelle tabelle quote e nel blocco quote della partita, durante la gara compaiono risultato e minuto (o Intervallo, Finale) letti da API-Football al massimo ogni 2 minuti, solo mentre ci sono partite in corso. Nel browser il blocco si ricarica ogni minuto finche' la partita e' in corso.

## 0.9.131

- Data automatica: il filtro di [mese] e [anno] parte per ultimo, cosi' anche le pagine salvate nella cache di Velox hanno il mese e l'anno al posto dei segnaposto.

## 0.9.130

- Classifica operatori: il titolo h2 non e' mai vuoto (titoli predefiniti se il blocco non li ha).
- Classifica operatori: schema ItemList in JSON-LD con posizione, nome e link alla recensione, senza voti.

## 0.9.129

- Classifiche aggiornate dopo ogni partita: ogni 10 minuti, se in un campionato c'e' una partita iniziata da oltre 2 ore e mezza, si rilegge solo quella classifica (una richiesta) e si svuota la cache delle pagine.

## 0.9.128

- Classifica Serie A: la 6a e' segnata come Europa e Conference League. Le zone fisse (Serie A 6a, Serie B) valgono solo dove API-Football non indica una zona.

## 0.9.127

Classifica campionato:
- Serie B con le sue zone: promozione (1a e 2a), playoff (3a-8a), playout (16a e 17a), retrocessione (18a-20a). API-Football non le descrive, sono regole fisse.
- Legenda con le sole zone presenti (in Serie B niente Champions ed Europa).
- Sotto la tabella la penalizzazione, quando i punti non tornano con vittorie e pareggi (es. Juve Stabia 4 punti).

## 0.9.126

- Partite in evidenza: sotto ogni quota il logo del bookmaker (come nelle tabelle quote).
- Da telefono "Migliori bonus" (colonna laterale) e "Partite in evidenza" diventano slider orizzontali.
- Barre laterali per categoria (richiesta di Francesco): si creano come Pattern sincronizzati e si scelgono in Articoli > Categorie, campo "Barra laterale". Valgono per gli articoli della categoria (prima la categoria principale di Yoast) e per la pagina della categoria. Senza scelta resta la toplist automatica.

## 0.9.125

Radar, passo 4: schedina.
- Pulsante "+" sulle quote 1X2 del Radar, delle tabelle quote e della pagina partita (la quota resta il link al bookmaker). Un esito per partita: un altro esito della stessa partita sostituisce il precedente.
- Pulsante flottante "Schedina" con numero di eventi e quota totale, sopra la barra del menu da telefono e sopra la barra dell'offerta.
- Cassetto: eventi con quota migliore e bookmaker, quota totale, puntata e vincita potenziale, togli o svuota. Da computer di lato, da telefono dal basso.
- Salvata nel browser (nessun dato sul sito), uguale su tutte le pagine; le partite iniziate da piu' di 3 ore escono da sole.

## 0.9.124

- Radar quote: quota in calo su fondo rosso (come prima della 0.9.123), quota in salita su fondo verde.

## 0.9.123

- Radar quote: la quota in calo ha lo sfondo verde (era rosso); la quota in salita ha il testo rosso (era verde).

## 0.9.122

Radar quote, ritocchi:
- "Confronta i bookmaker": righe sottili, senza i bordi spessi delle tabelle del tema.
- Partite in ordine di data.
- Da telefono i filtri stanno su una riga.

## 0.9.121

Radar, passo 3: blocco "Radar quote" (betnero/radar).
- Una card per partita con 1, X e 2: media attuale, apertura e calo %, quota reale senza margine; etichette "Valore" e "bookmaker fermo".
- Filtri Tutti, In calo, Valore, Crolli forti con il numero di partite.
- "Confronta i bookmaker": tutte le quote 1X2 della partita con la migliore in verde e il pulsante del bookmaker.
- Testo introduttivo che cambia con i dati (calo piu' forte, quota con piu' valore), stampato nella pagina e visibile a Google.
- Si aggiorna da solo anche sulle pagine in cache.

## 0.9.120

Radar, passo 2: calcoli.
- Per ogni partita in arrivo dei campionati del Radar e per ogni esito 1X2: media attuale, quota massima, apertura media dallo storico, calo %, quota reale senza margine, valore % e bookmaker in ritardo.
- Segnali: calo (5%), crollo forte (10%), valore (2%).
- Cache per campionato, rigenerata a ogni aggiornamento delle quote. Controllo per gli amministratori su /wp-json/betnero/v1/radar/dati.

## 0.9.119

Radar, passo 1: storico quote.
- Nuova tabella con le quote 1X2 dei campionati del Radar (i campionati di calcio spuntati in Operatori > Quote). Si salva dentro l'aggiornamento ogni 10 minuti, nessuna richiesta in piu' a odds-api.io.
- Una riga solo quando la quota di un bookmaker cambia; la prima e' la quota di apertura.
- 3 giorni dopo l'inizio della partita le righe si cancellano e resta una sintesi (apertura e chiusura media, calo %, variazioni).

## 0.9.118

Riunione del 10/12 sui widget delle quote:
- Loghi dei bookmaker sotto le quote con lo stesso peso visivo: l'altezza dipende dalla forma del logo.
- Caselle delle quote azzurre invece che grigio chiaro (tabelle e Partite in evidenza).
- Da telefono le squadre stanno su una riga ("Udinese – Frosinone"); da desktop restano una sopra l'altra.
- Quote maggiorate e più alte: da telefono "Vai al sito" occupa tutta la larghezza della card.
- Partite in evidenza: stemmi delle squadre.

## 0.9.117

- Calcio: tra i paesi mostrati (menu, tabelle, quote) si aggiungono Germania e Portogallo.

## 0.9.116

- Recensioni senza immagine in evidenza: card di blog e ricerca e anteprima social usano il logo dell'operatore collegato, intero su fondo bianco. Se l'immagine in evidenza c'e', vince quella.

## 0.9.115

- Ricerca del sito: cercando il mese o l'anno correnti (es. "dicembre 2026") si trovano anche gli articoli scritti con [mese] e [anno].

## 0.9.114

- Data automatica: [mese] e [anno] nel titolo, nel testo, nei blocchi e nei campi di Yoast diventano mese e anno correnti (es. "Dicembre 2026"). Sostituzione sull'HTML finale, l'URL non cambia. Al cambio di mese si svuota la cache delle pagine.

## 0.9.113
- Blocco "Podio operatori": nuova impostazione "Colore di titolo e note": Bianchi (hero con sfondo blu, come prima) o Scuri (dentro il testo). Richiesta di Francesco.

## 0.9.112
- Blocco "Scheda operatore": il titolo (es. "Recensione Giocodigitale Casino") non e' piu' un H1 ma un semplice testo (span), con lo stesso aspetto. Richiesta di Francesco.

## 0.9.111
- Serie A, partite in programma senza quote (regole di Andrea dell'8/12): data senza orario ("orario da confermare"), title "Quote Casa - Ospite | Serie A (data)", nuova meta description e paragrafo d'attesa sotto l'avviso "Quote non ancora disponibili".
- "Il prossimo turno delle due squadre": nascosto se la partita e' tra piu' di 14 giorni; la prossima partita si cerca dopo la data del match, non da oggi.
- Quando arrivano le quote di una partita del calendario si svuota la cache delle pagine.

## 0.9.110
- Serie A, "Il prossimo turno delle due squadre": escluse Primavera, Youth League, squadre femminili, Under e amichevoli (stesso nome della prima squadra).

## 0.9.109
- GDPR: Google Analytics parte solo dopo "Accetto" nel banner dei cookie (prima partiva subito, anche con "Rifiuto").

## 0.9.108
- Pagine partita di Serie A senza pronostico: paragrafo automatico con la giornata e i mercati; con le quote attive anche la favorita, la quota piu' alta, il bookmaker e la probabilita'.
- Pagine partita di Serie A senza quote attive: ultimi 5 precedenti tra le due squadre (API-Football, in cache 3 giorni) e la prossima partita di ciascuna squadra con il link alle quote; sotto, bonus e altre partite.
- Calendario Serie A: salvati gli id delle squadre e la giornata di ogni partita.

## 0.9.107
- Serie A: calendario completo della stagione da API-Football (una richiesta, con la classifica). Le partite senza quote hanno comunque la loro pagina ("Quote non ancora disponibili"); quando arrivano le quote la riga del calendario si toglie.
- eventi-sitemap.xml (regole di Andrea): pagine automatiche dei campionati principali, tutte le partite della Serie A della stagione, partite degli altri campionati principali in Allow nel robots.txt ancora online (dall'ultimo giorno in avanti). Fuori annullate, pronostici (gia' nella sitemap degli articoli) e indirizzi bloccati dal robots.txt.

## 0.9.106
- Scommesse sportive: al posto della classifica bookmaker lo slider dei bonus a scorrimento; nelle pagine sport (calcio, tennis, basket) lo slider su mobile, la classifica su desktop.
- Tennis e basket: se la pagina non ha una tabella quote, in cima le prossime partite in automatico.
- Pagine campionato: tolto lo slider "Confronta i bonus" in fondo; il box BONUS punta allo slider in alto (mobile).

## 0.9.105
- Classifica bookmaker/casino: si adatta alla larghezza della colonna (in colonne strette il bonus restava largo pochi pixel e il voto si sovrapponeva).
- Tabella di tutti gli sport (calendario): 10 partite per sport, le altre con il pulsante "Vedi piu' eventi".
- Menu: pallavolo con i paesi principali (Italia, Internazionali, Polonia, Turchia, Brasile, USA).

## 0.9.104
- Partite in evidenza: solo partite con quote; nella pagina partita prima lo stesso campionato e lo stesso sport, poi i pronostici, poi i campionati principali. In ogni scheda lo sport e il torneo.
- Altre partite della giornata: solo partite con quote; sotto il titolo lo sport e il torneo.
- Pagina partita: filtri dei mercati solo se i mercati sono almeno due.
- Titoli "Tutti i bonus a confronto", "Partite in evidenza", "Altre partite della giornata" come H2.
- Menu "Sport e campionati": un solo albero nell'HTML (su mobile si copia al primo "Cambia"); nelle pagine di campionato e partita gli altri sport sono solo il link alla loro pagina.

## 0.9.103
- Menu partite dei pronostici: i campionati principali ci sono sempre tutti (la Champions della prossima settimana restava fuori dal taglio delle partite piu' vicine).

## 0.9.102
- Pronostici e riquadro Quote: nel menu delle partite solo i campionati visibili sul sito, principali in cima (la Serie A non spariva piu' oltre le prime 500 partite); filtro per sport; ricerca che funziona anche su Safari.
- Stemmi: con due candidati vince chi comincia con la stessa parola ("Sampdoria Genoa" -> Sampdoria, "Espanyol Barcelona" -> Espanyol).

## 0.9.101
- Stemmi: confronto dei nomi piu' tollerante tra quote e API-Football ("Deportivo Alaves" / "Alaves", "Sheffield United" / "Sheffield Utd", "Bayern Munich" / "Bayern München").

## 0.9.100
- Tabella di tutti gli sport: titolo e calendario sulla stessa riga.

## 0.9.99
- Calendario: frecce di nuovo a destra, disegnate al centro del cerchio.

## 0.9.98
- Tabella di tutti gli sport: nomi delle squadre a 12px, frecce del calendario centrate.

## 0.9.97
- Tabelle per sport: ordine dei tornei corretto (Serie A di nuovo per prima).

## 0.9.96 (solo staging)
- Toplist e box: le righe piccole del Bonus (sopra e sotto il titolo) tornano visibili anche quando l'editor le ha salvate senza paragrafi.

## 0.9.95 (solo staging)
- Tabella di tutti gli sport: calendario a giorni (oggi, domani, ... fino a 6 giorni) con frecce, tutte le partite del giorno (fino a 300 per sport).
- Tabelle per sport intero: partite raggruppate per torneo con intestazione "Paese / Torneo", logo del campionato o bandiera; principali prima.

## 0.9.94 (in produzione)
- Tabelle "Le prossime partite" per sport intero (tutti, calcio, tennis, basket, pallavolo): solo partite in programma, niente partite gia' iniziate.
- Tabella di tutti gli sport: una fascia per sport (Calcio, Tennis, Basket, Pallavolo), come Oddspedia; il numero massimo di partite vale per ogni sport.
- Tabella quote con "Numero massimo di partite" a 0: tutte le partite del periodo (fino a 300), non piu' 60.
- robots.txt: commento degli eventi senza il riferimento al documento.

## 0.9.93 (in produzione)
- Redirect 301 da /scommesse-sportive/coppa-italia.html e /calcio/coppa-italia.html alla pagina automatica /scommesse-sportive/calcio/coppa-italia.html (prima andavano al pronostico 2019).

## 0.9.92 (solo staging)
- Menu: all'apertura solo lo sport della pagina (calcio dove non c'e' uno sport) e solo il paese del campionato della pagina; gli altri chiusi.
- Menu: icona dello sport (pallone, palla da basket, pallina) accanto ai campionati senza logo.

## 0.9.91 (solo staging)
- Stemmi: la ricerca usa anche il nome pulito della squadra ("Bologna FC 1909" -> "Bologna"); iniziali dal nome pulito.
- Testata delle pagine campionato: logo della competizione al posto delle iniziali (campionati principali di calcio).

## 0.9.90 (solo staging)
- Stemmi delle squadre nelle tabelle delle partite e in "Altre partite" (calcio, dai dati di API-Football); senza stemma, un cerchietto con le iniziali. Niente nel tennis.
- Menu "Sport e campionati": logo della competizione accanto ai campionati principali di calcio.
- Pagine campionato automatiche: niente paese ripetuto ("Coppa Italia", non "Coppa Italia Italia"); quelle dei campionati principali sono indicizzate.

## 0.9.89
- Pagine Scommesse: tolto lo spazio vuoto sopra il primo blocco della colonna centrale.

## 0.9.88
- Scommesse sportive: la fascia del titolo si riconosce anche con le classi in ordine diverso (in produzione era rimasta dentro la colonna centrale).

## 0.9.87
- Il fornitore usa lo stesso slug per campionati di sport diversi (italy-serie-a per la Serie A di calcio e di basket): nella copia locale gli sport diversi dal calcio hanno lo sport davanti (basketball-italy-serie-a). Le partite gia' salvate si aggiornano da sole una volta. Gli indirizzi non cambiano. Corregge le partite di basket nella pagina Serie A di calcio.

## 0.9.86 (solo staging)
- Barra in basso su telefono: il testo dei bonus casino e sport va a capo invece di essere troncato.

## 0.9.85 (solo staging)
- Pagine Scommesse: fascia del titolo sopra le colonne anche in Scommesse sportive; classifica dei bookmaker compatta nella colonna centrale.

## 0.9.84 (solo staging)
- Pagine Scommesse: la fascia blu del titolo resta sopra, a tutta larghezza; le tre colonne sotto, nella larghezza del sito.

## 0.9.83 (solo staging)
- Pagine Scommesse (scommesse-sportive e le pagine sport sotto, senza blocco campionato o partita): menu "Sport e campionati" a sinistra e colonna laterale a destra.
- Menu aperto per intero: tutti gli sport e i paesi (i gruppi con piu' di 15 tornei restano chiusi).

## 0.9.82
- Pagine campionato automatiche: titolo in H1; paese in italiano nella riga sotto il titolo.

## 0.9.81 (solo staging)
- Sport seguiti per intero: solo i paesi principali (calcio: Italia, Inghilterra, Spagna, Francia, Brasile; basket: USA, Italia, Spagna, Francia, Germania, internazionali). Gli altri campionati non prendono quote e non compaiono in menu e tabelle.
- Menu laterale: non resta piu' fermo in alto, scorre con la pagina. Pallavolo fuori dal menu.
- Memoria del menu azzerata a ogni nuova versione.

## 0.9.80 (solo staging)
- Pagine automatiche dei campionati senza pagina (es. /scommesse-sportive/calcio/brazil-serie-a.html), con noindex, follow: il menu porta li' invece che alla pagina Calcio.
- Menu: nomi dei paesi in italiano con bandierina.

## 0.9.79 (solo staging)
- Operatori > Quote: "Sport da seguire per intero" (una richiesta per sport porta tutti i campionati del fornitore). La lista dei tornei diventa "Campionati principali": si aggiornano per primi e sono gli unici indicizzati (le altre partite hanno noindex, follow).
- Indirizzi dei campionati minori con il paese nel nome, senza /paese/ (es. /calcio/brazil-serie-a/).
- Menu "Sport e campionati": Principali, Per paese e ricerca. Tabelle per sport intero e menu mostrano solo partite con quote.

## 0.9.78
- Menu "Sport e campionati" nelle pagine campionato e nelle pagine partita: colonna a sinistra da 1100 px in su, riga "Cambia" sopra le quote sotto i 1100 px. Solo gli sport con tornei seguiti, con il numero di partite in programma.
- Classifica a schede su mobile: bonus e badge centrati.

## 0.9.77 (solo staging)
- Basket e pallavolo: "Under/Over punti" e filtro "Punti"; tennis: "Under/Over game" e "Game".
- Altre partite della giornata: niente colonna X per tennis, basket e pallavolo.
- Tennis: i nomi "Cognome, Nome" diventano "Nome Cognome".
- Operatori > Quote: i tornei con parentesi nel nome si salvano correttamente.

## 0.9.76
- Pronostici salvati da Operatori > Pronostici: solo la categoria "Pronostici", senza la predefinita "Blog" (i widget mostravano "Blog").
- Pagine campionato: spazio tra la fascia blu e i blocchi delle quote.

## 0.9.75 (solo staging)
- Anche la pallavolo: tornei in Operatori > Quote ("Pallavolo · ..."), indirizzi /scommesse-sportive/volley/..., "Tutta la pallavolo" nella Tabella partite.

## 0.9.74 (solo staging)
- Quote: oltre al calcio si leggono anche tennis e basket. In Operatori > Quote i loro tornei compaiono con lo sport davanti ("Tennis · ...", "Basket · ...").
- Pagina partita senza pareggio: testata con 1 e 2, barra delle probabilità a due parti, mercato "Vincente 1-2".
- Tabella partite: "Tutto il tennis" e "Tutto il basket".

## 0.9.73
- La pagina contenitore "Quote partita" aperta da sola porta con un 301 alle scommesse sportive ed è fuori dalla sitemap.
- Trasferimento: anche i campionati di API-Football (bnc_fd_leagues) si impostano via REST.

## 0.9.72
- Trasferimento: anche lo sfondo delle immagini dei pronostici (bnc_pr_sfondo) si può impostare via REST, per il go-live.

## 0.9.71 (solo staging)
- Tabella partite: oltre a un campionato, "Tutto il calcio", "Tutti gli sport" o più campionati separati da virgola, con un numero massimo di partite. Con più tornei ogni riga mostra il suo campionato. Per scommesse-sportive.html e scommesse-sportive/calcio.html (richiesta di Andrea).

## 0.9.70 (solo staging)
- Quote più alte e quote maggiorate su mobile: logo e quota in alto, sotto partita e mercato, poi il pulsante a tutta larghezza (il logo si sovrapponeva al testo).

## 0.9.69 (solo staging)
- A partita finita la nota sotto le quote dice "La partita è finita" invece di "La partita è iniziata".

## 0.9.68 (solo staging)
- Pagine partita in cache: dal calcio d'inizio il browser toglie i link ai bookmaker dalle quote della partita, e le partite già iniziate spariscono da "Altre partite della giornata" (controllo all'apertura e ogni minuto).

## 0.9.67 (solo staging)
- Pagina evento a partita iniziata o finita: la barra bonus non dice più "Scommetti su Casa-Ospite" ma "Scommetti sulla [campionato] con i bonus di benvenuto" (richiesta di Andrea).

## 0.9.66 (solo staging)
- Mobile: nella tabella delle partite e in Altre partite della giornata il pulsante "Quote" / "Quote e pronostico" torna visibile, a tutta larghezza sotto le quote.

## 0.9.65 (solo staging)
- Pagina campionato: "Quote Serie A" di nuovo bianco, spazi della testata e sopra le quote ridotti.

## 0.9.64 (solo staging)
- Quote campionato: il titolo del blocco è un H2 (l'H1 è quello della pagina), e autore e data della pagina tornano visibili.
- Quote campionato: il testo della pagina si mette dentro il blocco e sul sito finisce nella colonna principale, accanto alla barra laterale, prima delle FAQ.

## 0.9.63 (solo staging)
- Riquadri delle quote nei pronostici: dopo un aggiornamento della Core il browser non riusa più per 2 minuti la versione vecchia (che faceva sparire le novità appena comparse).

## 0.9.62 (solo staging)
- Altre partite della giornata: sotto ogni quota il logo del bookmaker che la offre.

## 0.9.61 (solo staging)
- Altre partite della giornata: ogni quota 1X2 porta al bookmaker che la offre (nofollow sponsored) e il nome della partita alla sua pagina.

## 0.9.60 (solo staging)
- Pronostici: in fondo, dopo gli altri mercati, il riquadro "Altre partite della giornata" dello stesso campionato, come nelle pagine automatiche.

## 0.9.59 (solo staging)
- Pagina automatica di una partita: nella barra in alto "Modifica pagina" (che apriva la pagina contenitore "Quote partita") diventa "Scrivi il pronostico", con la partita già scelta.

## 0.9.58 (solo staging)
- Pronostici nati da Operatori > Pronostici: "Modifica articolo" (barra in alto, elenco Articoli, editor classico) apre sempre Operatori > Pronostici. Per un intervento tecnico nell'editor classico: aggiungere &bnc_classico=1 all'indirizzo.

## 0.9.57 (solo staging)
- Pagina evento: nella barra delle probabilità solo le percentuali, i nomi in una legenda sotto (su mobile si sovrapponevano).

## 0.9.56 (solo staging)
- Sitemap eventi-sitemap.xml nell'indice di Yoast: tutte le partite di Serie A senza pronostico (quelle con pronostico sono già nella sitemap degli articoli). Si aggiorna da sola.

## 0.9.55 (solo staging)
- robots.txt: Disallow su tutti gli eventi e Allow per le competizioni principali (documento di Andrea del 29/11).
- Sport negli indirizzi in italiano: basket, volley, ciclismo, football-americano, hockey-su-ghiaccio, rugby.

## 0.9.54 (solo staging)
- Pagine evento indicizzabili: tolto il noindex (documento di Andrea del 29/11). Le partite cancellate restano 410 con noindex.

## 0.9.53 (solo staging)
- Indirizzi delle partite senza il torneo ripetuto: /scommesse-sportive/calcio/serie-a/napoli-lecce.html.
- Solo i pronostici salvati da Operatori > Pronostici prendono l'indirizzo della partita; quelli di prima tengono il loro indirizzo, senza 301.
- Regola unica per title, description e frase chiave delle partite, senza la parola "pronostico" ("Quote e Bonus Scommesse Casa-Ospite | Torneo"): vale per le pagine evento e come testo di partenza dei pronostici.

## 0.9.52 (solo staging)
- Serie A esclusa dalla pulizia dei 4 giorni: le sue partite restano sempre online.
- Pagina evento a partita finita: riquadro "Match concluso" con il pulsante verso la pagina del torneo (es. Quote Serie A).
- Indirizzi a tre livelli sotto /scommesse-sportive/ che non sono nostri tornei (pagine, vecchi indirizzi) tornano a WordPress invece di rispondere 410.

## 0.9.51 (solo staging)
- Partite senza pronostico cancellate 4 giorni dopo l'inizio invece di 30, per tutti i tornei: da quel momento la pagina evento risponde 410.

## 0.9.50 (solo staging)
- Operatori > Pronostici: due campi, Introduzione (sopra le quote) e Analisi (dopo i quattro mercati principali, prima delle statistiche).
- Partita da giocare: le statistiche della partita vanno dopo il testo del pronostico, non più prima.
- Pronostici con partita collegata: niente toplist automatica nel testo (resta quella in alto e in sidebar).

## 0.9.49 (solo staging)
- Immagine automatica: "Togli" e salva la rifà (per esempio dopo aver cambiato lo sfondo), e la vecchia esce dalla libreria.

## 0.9.48 (solo staging)
- Immagine automatica dei pronostici: grande "VS" bianco con ombra al centro, tra i due stemmi (font in assets/fonts).

## 0.9.47 (solo staging)
- Operatori > Pronostici: il pulsante "Scegli immagine" dello sfondo apre la libreria media.

## 0.9.46 (solo staging)
- Pronostici di tutti gli sport: nuova `bnc_sport_label()` in `inc/odds.php` con i nomi in italiano degli sport (football diventa Calcio, ice-hockey Hockey su ghiaccio, e cosi' via; fallback `ucfirst`), usata dalla variabile Yoast `%%bn_sport%%`. Nomi italiani dei tornei non calcistici nel filtro `bnc_odds_league_label` (Davis Cup diventa Coppa Davis, Euroleague Eurolega; mappa corta in `bnc_odds_league_labels_it()`).
- Testi automatici per ogni sport in `bnc_pronostici_seo_defaults( $vals, $sport )`: title, meta description e frase chiave uguali nello schema, ma per gli sport individuali (tennis, MMA, pugilato, freccette, snooker) si parla di "match" e non di squadre o partita. La stessa funzione dà i segnaposto grigi dei campi SEO nel modulo. Il titolo dell'articolo resta "Pronostico Casa-Ospite: quote e analisi".
- Menu a tendina delle partite in Operatori > Pronostici: mostra lo sport accanto a ogni partita (`sport` letto in `bnc_odds_event_rows()`). Nessun filtro per sport: il menu non escludeva gli altri sport.
- Nuovo `inc/pronostici-immagine.php`: immagine in evidenza automatica per il calcio. Con lo sfondo scelto e gli stemmi delle due squadre (`bnc_fd_crest()`) crea un JPEG 1200x675 (sfondo ritagliato a riempire, stemmi al 45% dell'altezza, trasparenza mantenuta), lo registra nella libreria media con titolo e testo alternativo "Pronostico Casa-Ospite" e lo mette in evidenza. Nel post `_bn_thumb_auto` con l'ID dell'allegato e l'ID della partita. Senza GD esce senza errori.
- Operatori > Pronostici: riquadro "Sfondo immagine partite" sopra la lista, con la libreria media di WordPress (opzione `bnc_pr_sfondo`, solo `manage_options`, nonce e permessi controllati) e pulsanti Scegli immagine, Rimuovi, Salva sfondo.
- Salvataggio del pronostico: l'immagine scelta a mano vince sempre; se la partita cambia si rigenera l'automatica e si cancella la vecchia dalla libreria; se l'articolo non ha immagine si genera; se la partita è la stessa e l'automatica c'è già non si rigenera. Se manca lo sfondo o uno stemma compare un avviso giallo, senza bloccare il salvataggio.

## 0.9.45 (solo staging)
- Operatori > Pronostici: Title SEO, Meta description e Frase chiave di Yoast visibili e modificabili nel modulo. Si compilano da soli con la partita; un valore scritto a mano resta anche cambiando partita; un campo svuotato torna automatico.

## 0.9.44 (solo staging)
- Riquadri delle quote negli articoli: l'aggiornamento via REST porta la versione dell'articolo (data-v), cosi' dopo aver cambiato partita il browser non mostra per 2 minuti il riquadro della partita vecchia dalla sua cache.

## 0.9.43 (solo staging)
- Pronostici: al salvataggio da Operatori > Pronostici si svuota subito la cache delle pagine, cosi' cambiando partita non resta per qualche minuto il riquadro della partita vecchia.

## 0.9.42 (solo staging)
- Pronostici: titolo e campi Yoast con i nomi delle squadre e del torneo (la 0.9.41 leggeva chiavi sbagliate e lasciava i nomi vuoti).
- Chi non ha il permesso di pubblicare, premendo "Pubblica", manda il pronostico in revisione.

## 0.9.41 (solo staging)
- Operatori > Pronostici (nuovo `inc/pronostici-admin.php`): pubblicare un pronostico in una schermata sola. Elenco dei pronostici (articoli con `_bn_quote_evento`) con partita, torneo, data e ora, stato, autore, "Vedi" e "Modifica"; schermata Nuovo/Modifica con partita (menu a tendina con ricerca, lo stesso del riquadro Quote), pronostico, testo (editor), immagine in evidenza, "Salva bozza" e "Pubblica"/"Aggiorna". Permesso `edit_posts`.
- Al salvataggio, se il testo c'e', la Core crea o aggiorna l'articolo (post normale: resta nel blog, in "Ultimi pronostici" e nei feed) con titolo "Pronostico <Casa>-<Ospite>: quote e analisi", slug dal titolo, categoria "pronostici", autore = utente corrente alla creazione, estratto = primo paragrafo (max 300 caratteri), `_bn_quote_evento`, `_bn_quote_scelta` e immagine in evidenza. Un solo pronostico per partita: se c'e' gia', si aggiorna quello.
- Testo vuoto: nessun articolo nuovo; se l'articolo c'era, va in bozza e la partita torna alla pagina automatica.
- Campi di Yoast scritti sull'articolo al salvataggio (`_yoast_wpseo_title`, `_yoast_wpseo_metadesc`, `_yoast_wpseo_focuskw`), completi anche senza modelli. Se sono stati modificati a mano in Yoast non si sovrascrivono: in `_bn_seo_auto` resta traccia di cosa ha scritto la Core. Canonical e sitemap non cambiati.
- `inc/odds.php`: menu a tendina delle partite e script di ricerca estratti in `bnc_odds_event_rows()`, `bnc_odds_event_select()` e `bnc_odds_event_select_script()`, condivisi da riquadro Quote e Operatori > Pronostici. `inc/yoast-vars.php`: `bnc_yoast_event_values( $ev, $sel )`, i valori delle variabili da una partita, usato da `bnc_yoast_values()` e dalla nuova schermata. Articoli vecchi e articoli scritti dall'editor normale funzionano come prima.

## 0.9.40 (solo staging)
- Partite in evidenza: se i pronostici con partita in programma sono meno del limite, il box si completa con le prossime partite (pulsante "Vedi le quote"), cosi' non resta mai vuoto.

## 0.9.39 (solo staging)
- Il vecchio indirizzo di un articolo collegato a una partita (/blog/...html) rimanda con un 301 all'indirizzo della partita.

## 0.9.38 (solo staging)
- Indirizzi delle partite /scommesse-sportive/<sport>/<torneo>/<casa>-<ospite>-<torneo>.html (es. /scommesse-sportive/calcio/serie-a/juventus-udinese-serie-a.html).
- Con un articolo pubblicato collegato alla partita, l'indirizzo mostra l'articolo e il permalink dell'articolo diventa quello della partita: nel blog resta in elenco, il link porta qui. Senza articolo: pagina automatica.
- I vecchi indirizzi /quote-partita/<id>-.../ rimandano al nuovo (301). Slug dei tornei in italiano, tabella in inc/event-urls.php.

## 0.9.37
- Variabili per Yoast negli articoli pronostico collegati a una partita: %%bn_casa%%, %%bn_ospite%%, %%bn_partita%%, %%bn_torneo%%, %%bn_sport%%, %%bn_data%%, %%bn_ora%%, %%bn_pronostico%%. Elenco ed esempio in Operatori > Quote. Nessuna impostazione di Yoast cambiata.

## 0.9.36
- Dalla 0.8.7 (produzione): il link "Tutti i migliori pronostici sulla serie A" scritto negli articoli (/blog/pronostici.html) porta a /blog/pronostici, senza barra finale.

## 0.9.35
- Pagine partita, FAQ: la risposta "Ogni quanto si aggiornano le quote?" non dice piu' "restano le ultime quote pre-partita", ma "Dopo l'inizio restano visibili le quote fino al calcio d'inizio, segnate come non piu' attive e non piu' giocabili". Aggiornato anche il commento di `bnc_odds_sync()` in `inc/odds.php`.
- Partite annullate o rinviate: la richiesta `/events` di `bnc_odds_sync()` chiede anche lo stato `cancelled` (prima restava `pending` per sempre). Con status `cancelled` le quote restano visibili ma non sono piu' giocabili e non si aggiornano, e al posto della nota normale compare "Partita annullata o rinviata: le quote non sono piu' valide." su pagina partita (`inc/odds-page.php`) e riquadro pronostico degli articoli (`inc/odds.php`), senza "Pronostico vincente / non vincente" ne' pulsanti. Nelle tabelle del campionato al posto dell'orario o del risultato c'e' "Annullata" (`inc/odds-table.php`, scheda Partite e Risultati di `inc/odds-league.php`). Le partite rinviate con `replacedBy` restano gestite come prima.
- Blocco Marcatori (`inc/odds-scorer.php`): la nota sotto non dice piu' "Quota migliore per giocatore", ma "Quota \"segna in qualsiasi momento\" di <bookmaker> per le prossime partite del campionato, aggiornata ogni 10 minuti."

## 0.9.34
- Pagine partita: a partita finita la pagina non va piu' in 410 dopo 26 ore. Resta online (200, noindex, follow, canonical della partita) con le quote registrate fino al calcio d'inizio, segnate come non piu' attive. Il 410 in `inc/odds-page.php` resta solo per la partita che non c'e' nella tabella (id cancellato o sbagliato).
- Tolta `bnc_match_expired()`: il pulsante "Quote" torna su tutte le righe della tabella partite e di "Altre partite della giornata", senza piu' la condizione su inizio piu' 24 ore, e il canonical della partita si stampa sempre quando la partita esiste (`inc/seo-crawl.php`).
- Testi delle quote non piu' giocabili, uguali su pagina partita, articoli pronostico e blocchi quote: etichetta "Quote non piu' attive" al posto di "Quote pre-partita" e "Quota migliore pre-partita"; nota "La partita e' iniziata: queste sono le quote fino al calcio d'inizio, non piu' giocabili."; a partita finita restano il badge "Finale X - Y" e "Pronostico vincente / non vincente". Pulsanti "Vai al sito" e "Gioca" ancora nascosti su quelle quote.

## 0.9.33
- Mercato marcatori: la quota arriva nel campo `over` (stringa, per esempio "16.00"), non in `odds`, `price` o `odd`, quindi `bnc_odds_labelled()` in `inc/odds.php` scartava tutte le righe e i blocchi restavano vuoti. Ora `over` e' il primo campo letto.
- Mercato marcatori: le righe con `hdp` si tengono solo quando vale 0.5 (segna almeno un gol), come per l'"Anytime Goalscorer" di odds-api.io.

## 0.9.32
- Pagine partita: canonical stampato dalla regola 0.8.2 di `inc/seo-crawl.php`, che ora vale anche qui. L'indirizzo è quello della partita, `bnc_match_url( bnc_match_current() )`, non quello ricavato da REQUEST_URI. Con il noindex Yoast non stampa più il suo canonical, quindi in pagina c'è un solo `<link rel="canonical">`. Sulle pagine partita in 410 (inesistente o finita da più di 24 ore) il canonical non viene stampato.
- Pagine partita: `og:url` con il filtro `wpseo_opengraph_url` punta all'indirizzo della partita invece che alla pagina contenitore `/quote-partita.html`.

## 0.9.31
- Pagine partita (`/quote-partita/<id>-<squadre>/`): meta robots `noindex, follow` su tutte, con il filtro `wpseo_robots` di Yoast e la riserva `wp_robots` di WordPress. Il canonical resta quello della pagina partita. Restano fuori dalle sitemap come prima, perché non sono articoli né tipi di contenuto.
- Pagina partita inesistente o cancellata: risponde 410 (Gone) invece di 404, con `nocache_headers()`, costante `DONOTCACHEPAGE` e header `X-Robots-Tag: noindex`, come i pronostici vecchi di `inc/seo-crawl.php`.
- Pagina partita di un evento già giocato: 410 quando sono passate più di 24 ore dalla fine, calcolata come inizio più 2 ore (quindi quando l'inizio è più vecchio di 26 ore), indipendentemente dallo stato. Prima di quel momento la pagina resta visibile con il noindex e mostra la partita conclusa come oggi.
- Nuova `bnc_match_expired()` in `inc/odds-page.php`, usata sia dal `template_redirect` sia dai blocchi: la tabella partite e "Altre partite della giornata" non stampano più il pulsante "Quote" verso una pagina che risponderebbe 410.
- Link alle pagine partita: restano normali `<a href>`, nessun `onclick`. robots.txt invariato (il Disallow si decide nella call) e pulizia dei 30 giorni invariata.

## 0.9.30
- Pagina quote campionato, loghi nelle celle 1 X 2: da 15 a 20px di altezza, con `max-height: 20px`, larghezza automatica fino a tutta la cella e `object-fit: contain`. Marathonbet ed Eurobet, loghi lunghi e bassi, diventano leggibili. Le tre celle restano `minmax(0,1fr)`, il logo non le allarga.
- Mercato marcatori: `Anytime Goalscorer` aggiunto a `BNC_ODDS_MARKETS` (15 mercati sui 20 per richiesta) e nuovo lettore `bnc_odds_labelled()` in `inc/odds.php` per i mercati con una riga per giocatore (etichetta e quota). `bnc_odds_price()` resta com'è.
- Nuovo blocco "Marcatori" (`inc/odds-scorer.php`): prossime partite del campionato, per un solo bookmaker scelto nelle impostazioni (di serie Eurobet), giocatori con la quota "segna in qualsiasi momento" ordinati dalla quota più bassa, limite in tutto configurabile (di serie 5). Ogni riga: giocatore con la partita sotto in piccolo, quota, pulsante Gioca. Testata blu #036AA9 "Marcatori" più il bookmaker. Senza il mercato o senza dati non stampa niente sul sito, nell'editor un avviso. Nessun dato di esempio.
- Nuovo blocco "Quote maggiorate e più alte" (`inc/odds-verdi.php`): un box solo con testata verde #13834A che richiama `bnc_boost_render()` e `bnc_top_render()` senza riscriverne la logica. Se entrambi sono vuoti non stampa niente.
- Pagina campionato completa (`bnc_league_page`): marcatori dopo la tabella delle partite e prima del box verde; le due chiamate separate a quote maggiorate e quote più alte diventano una sola al nuovo box.
- Editor dei blocchi (`assets/js/blocks-editor.js`): impostazioni dei due blocchi nuovi, con i bookmaker delle quote presi da `/betnero/v1/quote/bookmakers`.
- Indice dei titoli H2: non fatto, si decide nella call con Francesco (la pagina non ha ancora il testo redazionale).

## 0.9.29
- Pagina quote campionato: sotto le quote 1 X 2, al posto del nome del bookmaker in testo piccolo, il logo dell'operatore collegato (alto 15px, come nella pagina partita). Chi non ha logo continua a mostrare il nome. Le tre celle restano larghe uguale anche da mobile, il logo non esce dalla cella.
- Widget partita nella pagina partita (`bnc_match_render`, senza pronostico): non più subito sotto la testata ma dopo i mercati completi, prima di "Altri mercati" (se non ci sono altri mercati, subito dopo l'ultimo mercato). In alto restano le quote. Anche senza quote il widget resta visibile.
- Widget partita negli articoli pronostico, partita in programma o in diretta: dopo i quattro mercati in cima (dopo Goal/No Goal) e prima del testo dal primo H2.
- Widget partita negli articoli pronostico, partita già finita (risultato finale presente, stesso criterio di "Finale X - Y"): in alto, subito dopo l'intro e prima del riquadro del pronostico e delle quote.
- Gli articoli con i blocchi quote inseriti a mano restano come prima (widget prima del primo H2, o in fondo).

## 0.9.28
- Operatori, nuova sezione "Bonus multipla" per i bookmaker (stessi campi e stesso salvataggio di `inc/fields.php`): eventi minimi, quota minima, bonus iniziale, bonus massimo, valido anche live con nota, caratteristica chiave.
- Nuovo blocco "Tabella bonus multiple" (`inc/bonus-multipla.php`): tabella comparativa separata e integrativa a quella dei bookmaker, mostra solo chi ha il bonus massimo compilato, nell'ordine di Posizione. Colonne: bookmaker con logo, eventi minimi, quota minima, bonus iniziale, bonus massimo, live, caratteristica, "Vai al sito". Riga 18+ sotto, come nelle altre tabelle.
- Stile in `tables.css`: testata blu #036AA9, righe come le altre tabelle. Sotto 900px ogni bookmaker diventa una scheda con le voci una sotto l'altra, senza scorrimento orizzontale.
- Senza bookmaker compilati il blocco non stampa niente sul sito; nell'editor mostra l'avviso "Compila la sezione Bonus multipla in Operatori". Nessun dato di esempio nel codice.

## 0.9.27
- Articoli, quattro mercati in cima: escono sempre aperti e senza lo stile di "Altri mercati" (`is-other`), anche quando non li offrono tutti i bookmaker (capitava a "Doppia chance"). Restano le colonne dei soli bookmaker che offrono il mercato e la riga che dice quali sono. La pagina partita non cambia.
- Articoli, seconda parte: se dopo i quattro mercati non resta niente, `bnc_odds_article_parts()` restituisce stringa vuota e non si stampa più un riquadro vuoto. Il segnaposto `rest` continua a essere sostituito sempre.

## 0.9.26
- `assets/js/partita.js`: un solo listener sul `document` che risale al blocco con `closest()`, invece di un listener per ogni `[data-bnm]`. Negli articoli `quote.js` ricrea i blocchi via REST appena la pagina si apre e i pulsanti delle linee (Under/Over, Handicap) restavano senza ascoltatore. Stessa delega per le schede del blocco campionato e per quelle del widget partita, che hanno lo stesso problema.
- Negli articoli lo script dei mercati viene caricato anche senza il widget partita: senza `betnero-partita` le schede dei mercati non si aprivano e le linee non rispondevano.

## 0.9.25
- Articoli pronostico divisi in due parti, come chiesto da Francesco il 25/11: in alto l'intro, poi il riquadro "Il nostro pronostico" con i quattro mercati principali (Esito finale 1X2, Doppia chance, Under/Over gol, Goal/No Goal), poi la toplist, poi il resto dell'articolo dal primo H2, poi il widget partita e infine gli altri mercati con "Altri mercati".
- `bnc_match_render()` accetta un secondo parametro: con `true` salta testata, riquadro del pronostico e coda (bonus, altre partite, FAQ) e mette il segno `<!--bn-split-->` dopo il quarto mercato. La pagina partita chiama la funzione come prima e il suo HTML non cambia.
- Due segnaposto nel testo al posto di uno: la seconda parte viene sempre sostituita, anche con stringa vuota, cosi' il testo dell'articolo non sparisce quando le quote sono ferme o la partita non esiste piu'.
- Il widget partita negli articoli passa dopo il testo e prima degli altri mercati.
- Aggiornamento via REST dei due pezzi con i tipi `entrambi-top` e `entrambi-rest`, senza toccare il JavaScript.
- Gli articoli con i blocchi quote inseriti a mano restano come sono.

## 0.9.24
- Widget partita (pre-partita, in diretta e dopo): dal blu notte al blu degli altri box della pagina, fondo #036AA9 e schede interne #02507F. Testi, bordi, barre delle statistiche e schede delle ultime 5 partite adeguati al fondo chiaro. E' la richiesta della mail di Francesco del 26/11 sui box neri della pagina del pronostico.
- Testi del widget partita portati a #EAF2F9 (prima grigi e azzurrini, #8E98A8, #C9D1DD e #7FC4F0): si leggono sul fondo blu. La scheda del filtro scelta resta distinta, bianca con testo blu.
- Etichetta "Finale" (.bnq-res) dal nero #0A1222 al blu #036AA9.
- Filtro dei mercati: da mobile il pulsante selezionato appariva quasi nero. Aggiunta una regola piu' specifica che lo tiene #036AA9 anche con hover, focus e tocco, per vincere il CSS vecchio del tema vecchio caricato a runtime.

## 0.9.23
- JavaScript caricati in versione minimizzata (FAQ, filtri delle tabelle, gallerie): da 8.951 a 5.159 byte, il 42 per cento in meno. I sorgenti restano nel repository accanto ai .min.js.
- Riordino degli operatori: serve il permesso edit_others_posts (prima bastava edit_posts).
- tools/__pycache__ tolto dal repository; __pycache__/ e *.pyc aggiunti a .gitignore.

## 0.9.22
- Widget partita: se API-Football non risponde, si riprova dopo 2 minuti (prima il dato vuoto restava fino a 6 ore).
- Schede bonus: senza recensione, "Vai al sito" a tutta larghezza.

## 0.9.21
- Mail di Francesco del 26/11: i box neri diventano blu (box bonus, Migliori Bonus in colonna, Altre partite, mercati espandibili, piede della testata).
- Colonna laterale: schede bonus come quelle dello slider (logo, bonus, stelle, Vai al sito e Recensione), in verticale.
- Mobile: niente box "Confronta i bonus"; toplist in alto piu' piccola.

## 0.9.20
- Menu del header modificabile da Aspetto > Menu: posizione "Menu principale (header)"; senza menu assegnato usa "Main menu", senza menu restano le voci del tema. Dopo il salvataggio del menu si svuota la cache delle pagine.

## 0.9.19
- Quote di partite iniziate o finite: titolo "Quote pre-partita", etichetta "Finale 1-5" (o "Partita iniziata"), esito uscito segnato con il segno di spunta e bordo verde, niente "Vai al sito"; nota "queste erano le quote prima del calcio d'inizio".
- Quota del pronostico a partita finita: "Pronostico vincente" o "Pronostico non vincente", e "Quota migliore pre-partita".

## 0.9.18
- Slider dei bonus nella pagina partita e nei pronostici: titolo "Tutti i bonus a confronto".

## 0.9.17
- Articoli dei pronostici (partita collegata o categoria "pronostici"): colonna laterale del design al posto di quella del tema (Migliori bonus solo su desktop, Partite in evidenza, Ultimi pronostici).
- In fondo ai pronostici con partita collegata: "Dove scommettere: i bonus a confronto" a scorrimento.

## 0.9.16
- Riquadro "Quote del pronostico": si possono collegare anche le partite finite negli ultimi 7 giorni, segnate "(finita X-Y)".

## 0.9.15
- Widget partita (API-Football) anche negli articoli dei pronostici con la partita collegata: subito dopo le quote, prima del primo titolo H2; in diretta come nella pagina partita.

## 0.9.14
- Calendario di API-Football da 7 giorni indietro.
- Operatori > Dati calcio: "Prova del widget" con le partite finite, per vedere eventi, statistiche, formazioni e voti veri.
- REST /calcio/widget anche con ?partita= (id di API-Football), solo per le partite del calendario salvato.

## 0.9.13
- Widget partita in diretta: il browser lo ricarica via REST all'apertura (le pagine in cache di Velox restano ferme) e ogni minuto se la partita e' in corso o inizia entro 20 minuti; si ferma a fine partita. La scheda scelta resta aperta.

## 0.9.12
- Widget partita con i dati di API-Football nella pagina partita, sotto la testata: prima della partita Precedenti, Forma, Formazioni e Indisponibili; durante e dopo Eventi, Statistiche, Formazioni (campo con i numeri) e Giocatori (voti).
- Calendario dei campionati letto con la classifica, per collegare le partite delle quote a quelle di API-Football.
- Dati letti dal server e salvati in cache: ogni 6 ore prima della partita, ogni 10 minuti nell'ultima ora, ogni 2 minuti durante, una volta a partita finita. La chiave non va mai nella pagina.

## 0.9.11
- Pagina Quote campionato completa come nel design, senza comporla nell'editor: box BONUS, schede Partite/Risultati/Classifica, Quote maggiorate, Quote più alte del campionato, bonus a confronto a scorrimento, FAQ dai dati; colonna laterale (Migliori bonus, Partite in evidenza, Ultimi pronostici); su mobile toplist in alto e Partite in evidenza prima dei bonus. Interruttore "Pagina completa" nel blocco per avere solo la testata.

## 0.9.10
- Comprende la 0.9.9 (pagina partita completa).
- Nuovo blocco "Quote campionato": testata della pagina Quote Serie A con titolo H1, stagione e bookmaker, schede Partite, Risultati e Classifica.
- Stemmi delle squadre salvati sul sito (wp-content/uploads/betnero-stemmi) e mostrati anche nella testata della pagina partita.
- Classifica con i nomi delle squadre uguali a quelli delle quote (Roma, Milan).
- Dati calcio: piano e limite giornaliero veri nella pagina di stato.

## 0.9.9
- Pagina partita completa come nel design, senza comporla nell'editor: colonna laterale (Migliori bonus, Partite in evidenza, Ultimi pronostici), su mobile toplist a scorrimento in alto e Partite in evidenza dopo le quote.
- Box BONUS sotto la testata con ancora verso "Dove scommettere: i bonus a confronto" (schede a scorrimento).
- "Altre partite della giornata" con "Quote" e "Quote e pronostico".
- Domande frequenti con le risposte prese dai dati della pagina.
- Comprende la 0.9.8 (niente riga autore e data del tema nella testata).

## 0.9.8
- Pagina partita: tolta la riga "Di ... · Aggiornato il" che il tema inserisce dopo il primo H1 (finiva dentro la testata).

## 0.9.7
- Pagina partita: tolti autore e data della pagina, briciole di pane con il nome della partita, sigle delle squadre leggibili.

## 0.9.6
- Pagina partita: l'indirizzo /quote-partita/<id>-<squadre>/ trova la pagina "quote-partita" anche con permalink come /blog/quote-partita.html, senza redirect verso la pagina vuota.

## 0.9.5
- Pagina partita (design Quote v3): /quote-partita/<id>-<squadre>/ mostra la pagina con slug "quote-partita" e il blocco "Pagina partita": testata con quote migliori 1X2 e probabilita', filtri per gruppo, un blocco per mercato con i bookmaker in colonna, "Altri mercati" per quelli offerti solo da alcuni bookmaker.
- Lettura quote: aggiunti i mercati Rimborso, Risultato esatto, Primo tempo, Parziale/finale, Handicap, Corner e Cartellini.
- Tabella partite: pulsante "Quote e pronostico" (se c'e' l'articolo) o "Quote" (pagina partita), solo desktop.
- Nuovi blocchi: Migliori bonus (colonna laterale), Partite in evidenza, Ultimi pronostici.

## 0.9.4
- Comprende la 0.8.4 (gallerie delle recensioni con pulsanti) sopra la 0.9.3.
- Nuovo: Operatori > Dati calcio, con la chiave di API-Football e i campionati da seguire; classifiche lette due volte al giorno e salvate.
- Nuovo blocco "Classifica campionato": stemmi, forma delle ultime 5 e zone (Champions, Europa e Conference, retrocessione).

## 0.9.3
- Comprende la 0.8.3 (Disallow: /visita/ nel robots.txt) sopra la 0.9.2.

## 0.9.2
- Comprende la 0.8.2 sopra la 0.9.1.

## 0.9.1
- Comprende la 0.8.1 (crawl budget) sopra la 0.9.0.

## 0.9.0
- Pulsanti "Vai al sito" e "Gioca" dei blocchi delle quote tutti uguali a quelli della toplist (130px) e centrati nella loro colonna; su mobile a tutta larghezza, come nella toplist.
- Blocco "Quote più alte": tra le partite in programma trova da solo gli esiti in cui uno dei nostri bookmaker paga molto più della media degli altri (soglia di serie 5%, almeno 3 bookmaker con quota). Dichiara che sono quote normali, non maggiorate. Nessuna richiesta in più a odds-api.io.

## 0.8.3
- robots.txt: Disallow: /visita/ (link di affiliazione in uscita), come chiesto da Andrea il 23/11.

## 0.8.2
- Pagine noindex, follow: canonical sulla pagina stessa (Yoast non lo stampa sulle pagine noindex).
- /autore/redazione esce dalla sitemap degli autori, ora che e' noindex.

## 0.8.1
- Crawl budget (email di Andrea e Francesco del 22/11): articoli di Pronostici pubblicati prima del 17/07/2026 in 410 e tolti da archivi, ricerca, feed, articolo precedente/successivo e sitemap di Yoast; vecchie paginazioni di Pronostici (fino alla 105) in 410. Gli articoli restano nel database.
- noindex, follow con canonical invariato dalla pagina 2 di /blog, delle categorie pronostici, slot-machine, guida-al-casino, altri-giochi, guida-scommesse, roulette, blackjack e di tutte le pagine autore; /autore/redazione anche alla pagina 1.
- robots.txt nuovo (versione di Andrea), scritto nel file vero con POST /betnero/v1/seo/robots (copia del vecchio); GET /betnero/v1/seo/stato per controllare.

## 0.8.0
- Quote maggiorate: si inseriscono a mano in Operatori > Quote maggiorate (bookmaker, descrizione, quota normale e maggiorata, scadenza, partita facoltativa, condizioni) e spariscono da sole alla scadenza. Blocco "Quote maggiorate" (tutte le valide, oppure solo quelle della partita del pronostico). Nel riquadro automatico delle quote compaiono le offerte della stessa partita.

## 0.7.2
- Quote automatiche: comparivano di nuovo anche negli articoli che contengono una Tabella partite (la tabella veniva scambiata per i blocchi del pronostico e il riquadro automatico non si aggiungeva).

## 0.7.1
- Tabella partite: colonne delle quote di larghezza fissa e allineate anche per le partite finite, quote in blu cliccabili, nome breve del bookmaker ("Marathonbet" invece di "Marathonbet Scommesse").
- Nomi in italiano in tutti i riquadri delle quote: campionato senza il paese ("Serie A", "UEFA Champions League") e squadre con il nome usato in Italia ("Juventus", "Napoli", "Inter", "Milan"). Correzioni possibili con i filtri bnc_odds_team e bnc_odds_league_label.

## 0.7.0
- Blocco "Tabella partite": piu' partite con le quote 1X2 migliori tra i bookmaker (ogni quota porta al sito di chi la offre). Scelta automatica (campionato e prossimi giorni) o a mano (partite spuntate nel blocco, con ricerca). Raggruppata per giorno; partite finite con il risultato, quelle in corso segnate "In corso". Legge solo la copia locale e si rinfresca via REST.

## 0.6.8
- Operatori > Quote: con la ricerca attiva i campionati restano uno sotto l'altro (prima finivano tutti sulla stessa riga).

## 0.6.7
- Velox: lo script che rinfresca le quote non aspetta la prima interazione del lettore.

## 0.6.6
- Tolta la correzione del pannello "Meta Box" (0.6.3 e 0.6.4): il pannello lo apre apposta lo snippet "Apri Meta Box", che serve per lo Schema Markup. L'altezza si regola nello snippet.

## 0.6.5
- Quote automatiche: negli articoli con partita collegata, pronostico e confronto compaiono da soli prima del primo H2 (prima della toplist), se non ci sono gia' i blocchi. Si spegne in Operatori > Quote.
- Riquadro "Quote del pronostico": ricerca della partita per squadra o campionato, e anteprima delle quote (bookmaker con quote, ora dell'aggiornamento, quota migliore per il pronostico).
- Quote vecchie: se una partita non iniziata non viene aggiornata da piu' di 3 ore, i blocchi lo dicono; dopo 24 ore non si mostrano.

## 0.6.4
- Editor: il pannello "Meta Box" parte chiuso correggendo la preferenza dell'utente quando WordPress la legge (la 0.6.3 lo faceva dal browser, troppo tardi).

## 0.6.3
- Editor a blocchi: il pannello "Meta Box" in basso (Schema Markup, Yoast) parte chiuso all'apertura, invece di coprire i blocchi. Si apre con un clic sulla barra.

## 0.6.2
- Confronto quote: la colonna del pronostico ora si evidenzia davvero (con "1", "2" e "12" il confronto falliva perche' PHP trasforma quelle chiavi in numeri). Per lo stesso motivo la colonna "12" della Doppia chance restava vuota.

## 0.6.1
- Quote: il campo della chiave non viene piu' riempito dal browser con una password salvata.
- L'aggiornamento automatico si programma subito dopo il salvataggio di chiave e campionati.
- Confronto quote: se nell'articolo c'e' anche "Quota del pronostico", non ripete campionato, data e squadre.
- Confronto quote: la colonna del pronostico ha l'intestazione blu con la stella e le quote con il bordo blu.

## 0.6.0
- Quote da odds-api.io. Operatori > Quote: chiave (mai mostrata), bookmaker scelti nel pannello di odds-api.io collegati agli operatori Betnero, campionati da seguire, stato e "Aggiorna adesso".
- Lettura ogni 10 minuti con copia locale (tabella bnc_quote): le pagine leggono la copia, le richieste non dipendono dal traffico e se l'API non risponde restano le ultime quote.
- Articoli: riquadro "Quote del pronostico" (partita e pronostico: 1X2, Doppia chance, Under/Over 2,5, Goal/No Goal) e blocchi "Quota del pronostico" e "Confronto quote". Dopo il caricamento i blocchi si aggiornano via REST, anche sulle pagine in cache.

## 0.4.4
- Aggiornamento da GitHub senza tag e senza zip: POST /wp-json/betnero/v1/aggiorna con {"cosa":"tema"|"core","ref":"main"} (solo amministratori, solo i repository di Betnero).

## 0.4.3
- Colori uniformi per tipo di bonus, nella scheda e nella barra: casino blu, sport arancione (anche le etichette "Bonus Sport" e "Sport:").

## 0.4.2
- Barra in basso: tolta la X per chiuderla, resta sempre visibile.
- Il pulsante "torna su" si alza sopra la barra solo nelle pagine che ce l'hanno (altezza misurata, desktop e mobile).

## 0.4.1
- Recensioni di operatori con bonus casino e bonus sport (campo "collegato"): nella scheda in alto si vedono entrambi i bonus, con un pulsante ciascuno; nella barra in basso due righe, una per bonus. Come in produzione, per essere compliant.

## 0.4.0
- Velox: lo script di Cookie Notice non viene piu' ritardato fino alla prima interazione, cosi' il banner dei cookie compare subito.

## 0.3.9
- Pagine fatte con Elementor: ripristinati gli stili dei riquadri JetEngine (pulsanti "Recensione" arancione e "Vai al sito" blu, foto piccola e rotonda nel "Parere dell'esperto"), che stavano nel tema child di Hello. Tolto il caricamento del CSS delle tabelle introdotto nella 0.3.8, che non serviva.

## 0.3.8
- Pagine fatte con Elementor: caricati gli stili delle tabelle di Betnero Core, che servono ai riquadri "Parere dell'esperto" (foto rotonda piccola accanto al testo).

## 0.3.7
- Misura del tempo di generazione: con ?bnc_timing=1 la pagina scrive in fondo un commento con tempo PHP, numero di query, plugin attivi e memoria.

## 0.3.6
- Pagine a blocchi piu' leggere: non vengono caricati CSS e JS di Elementor, Pro Elements, Happy Addons, Crocoblock, MetForm, WP Social, Contact Form 7, WP Ultimate Review, GutenKit, Sticky Header (ne' jQuery, se nessuno lo usa); niente popup di Elementor. Le pagine fatte con Elementor restano come sono. Si controlla con ?bnc_assets=debug.

## 0.3.5
- Scheda recensione: il titolo ("Recensione Snai Casino") e' l'H1 della pagina, se il testo non ne ha gia' uno.

## 0.3.4
- Apertura e chiusura animate per tutti i blocchi Dettagli (non solo le FAQ) e per l'indice dell'Academy.
- Sezione "Guida Betnero" della home: aprendo una voce si chiudono le altre.
- Un clic su un link nel titolo di una voce segue il link senza aprirla.

## 0.2.9
- Sidebar degli articoli uguale al sito originale: per le scommesse "I migliori bookmaker" (tutti i bookmaker in tabella, logo e "Vai al sito"); per i casino "Ultimi Casinò aggiunti" (l'ultimo casino aggiunto) e il banner LeoVegas (filtro bnc_sidebar_banner per cambiarlo).

## 0.2.8
- Classifica a schede: su mobile i filtri stanno su una sola riga che scorre in orizzontale (su desktop restano come prima).
- La pillola del selettore Casinò/Scommesse si ricalcola quando i pulsanti cambiano larghezza.

## 0.2.7
- Dati strutturati FAQPage: solo le voci che sono vere domande (finiscono con "?"); le fisarmoniche di contenuto delle pagine convertite da Elementor (es. sezioni per provider) non entrano più nello schema.

## 0.2.6
- FAQ: anche il cassetto "Le domande più frequenti" (Dettagli con classe bn-faqbox) si apre e si chiude animato; le FAQ al suo interno sono esclusive (aprendone una si chiudono le altre).

## 0.2.5
- Classifica a schede: opzione "Cosa mostrare" (casino e scommesse con selettore, solo casino, solo scommesse).
- API REST per convertire le pagine Elementor: /converti (HTML -> blocchi), /pagine/<id>/blocchi (salva i blocchi e spegne Elementor per la pagina, con copia di sicurezza), /pagine/<id>/elementor (torna alla versione Elementor).

## 0.2.4
- Operatori: nuove opzioni reali per "Tipologia bonus" (bonus sul deposito, free spin, cashback, fun bonus, Crazy Time / Aviator) e "Pagamenti" (PayPal, Visa / Mastercard, PostePay, Skrill, Neteller, Paysafecard, Apple Pay, Google Pay, bonifico / Trustly, contanti in punto vendita) al posto dei valori segnaposto di JetEngine.
- Classifica a schede: filtri "Tipologia bonus" e "Pagamenti" come menu a tendina (solo le opzioni che almeno un casino ha) e pulsante "Rimuovi filtri".
- API REST: POST /betnero/v1/operatori/<id>/campi per scrivere i campi di un operatore (permesso di modifica dell'operatore).

## 0.2.3
- FAQ (stile "FAQ Betnero"): apertura e chiusura animate in tutto il sito; nella hero della home aprendo una domanda si chiudono le altre (contenitore .bn-hh-faq o attributo data-bn-exclusive).
- Classifica a schede: la pillola del selettore scivola sull'opzione scelta, la lista cambia con una dissolvenza e le schede entrano una dopo l'altra; i filtri fanno sparire e ricomparire le schede con una dissolvenza; leggero sollevamento della scheda al passaggio del mouse.
- Con "riduci movimento" attivo nel sistema operativo tutto cambia senza animazioni.
- Lo script delle FAQ è escluso dal ritardo di Velox Optimizer, come quello della classifica.

## 0.2.2
- Classifica a schede: lo script del selettore Casinò/Scommesse e dei filtri è escluso dal ritardo degli script di Velox Optimizer, così funziona già al primo clic.

## 0.2.1
- Classifica a schede: selettore e filtri non prendono più i bordi rosa del reset del vecchio tema; avatar del parere non più schiacciato su mobile.
- Numeri del sito: etichette su due righe senza sovrapporsi.

## 0.2.0
- Nuovo blocco "Classifica a schede" (betnero/classifica): casino e bookmaker in schede con voto, badge (senza deposito, SPID, bonus multipla), parere dell'esperto, selettore Casinò/Scommesse e filtri rapidi.
- Nuovo blocco "Podio operatori" (betnero/podio): i primi 3 in schede compatte, pensato per la hero blu della home.
- Nuovo blocco "Numeri del sito" (betnero/numeri): operatori, recensioni, pronostici e guide dell'Academy contati in automatico (aggiornati al massimo ogni ora).

## 0.1.9
- Recensioni, accessibilità: le immagini delle gallerie "Il sito web" e "App" hanno un testo alternativo (se manca nella libreria media) e i link un'etichetta ("Apri Leovegas, il sito web, immagine 1 in una nuova scheda"). Corregge il controllo "albero di accessibilità" di Lighthouse (Agentic browsing).

## 0.1.8
- Recensioni, velocità su mobile: il logo della testata e la prima immagine della galleria "Il sito web" si caricano subito con priorità alta invece che in differita (erano l'elemento principale della pagina, LCP, a 4,5 secondi su mobile).

## 0.1.7
- Cache delle pagine: dopo una modifica agli operatori (salvataggio, ordine, cestino) o alle Impostazioni Betnero si svuota anche la cache di Velox Optimizer (oltre a WP Rocket e LiteSpeed Cache, se attivi).
- Lo svuotamento parte un minuto dopo l'ultima modifica: più salvataggi o trascinamenti di fila ne fanno partire uno solo.

## 0.1.6
- Recensioni a blocchi: le tabelle nei testi (livelli VIP, metodi di pagamento, strumenti di gioco responsabile) diventano blocchi Tabella invece di blocchi HTML.
- Tolti gli shortcode [su_accordion] rimasti spaiati nel testo (Gioco Digitale, Sisal).

## 0.1.5
- Recensioni a blocchi: i testi diventano blocchi veri (paragrafi, titoli, elenchi) invece di un blocco "Classico".
- Gli accordion di Shortcodes Ultimate ([su_accordion], [su_spoiler]) diventano blocchi FAQ Betnero (con i dati strutturati FAQPage) o elenchi se non hanno testo.
- Punti di forza e Difetti in due colonne affiancate, con spunta verde e croce rossa; ignorato il "Testo finto" rimasto negli spoiler.
- Recensioni: pulsante "Rifai" per rigenerare il contenuto della pagina a blocchi (titolo, indirizzo e stato restano).
- API REST betnero/v1 (operatori, campi di un operatore, crea o rifai la pagina a blocchi) per chi ha i permessi di Editor.

## 0.1.4
- Toplist: ogni categoria vale prima della sua categoria madre (Pronostici resta scommesse anche con Blog impostato su Nessuna).
- Sidebar: come lo snippet 8, mostra sempre una toplist (casino se l'articolo non ne ha una nel testo).

## 0.1.3
- Barre in basso: "Sportitaliabet Casino" non viene più scambiato per scommesse; tra operatori dello stesso marchio vince quello pubblicato (Eplay24 Scommesse invece di "Test - Eplay").
- Le barre messe dall'importazione si ricalcolano a ogni importazione; quelle scelte a mano nella pagina non vengono toccate.
- Resoconto: avviso se la barra punta a un operatore in bozza.

## 0.1.2
- Importazione: legge le condizioni di visualizzazione di JetPopup ("mostra sulla pagina X"), che è il modo in cui sono agganciate le barre "Bottom Bar".

## 0.1.1
- Importazione: trova i popup "Bottom Bar" agganciati agli elementi delle pagine Elementor (non solo alle impostazioni pagina).
- Operatori collegati: preferisce quelli pubblicati e corregge i collegamenti a operatori in bozza (es. Eplay Casino era collegato a "Test - Eplay").
- Pagina recensione trovata anche se è stata spostata sotto un'altra pagina (es. DomusBet).

## 0.1.0
- Prima versione: Operatori, migrazione da JetEngine, blocchi tabella, toplist e scheda operatore, toplist automatica negli articoli, barra in basso, stile FAQ, inventario Crocoblock.
