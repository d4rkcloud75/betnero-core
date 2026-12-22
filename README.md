# Betnero Core

Plugin di Betnero.it che sostituisce i plugin Crocoblock (JetEngine, JetSmartFilters, JetPopup, JetTabs, JetSearch e gli altri Jet*) e lo snippet 8 della toplist.

## Cosa fa

| Prima (Crocoblock) | Ora (Betnero Core) |
|---|---|
| JetEngine CCT "Casino" e "Scommesse" | Menu **Operatori** (Casino e Bookmaker), campi nativi WordPress |
| Ordine con la data di creazione (cct_created) | Colonna **Posizione**: si trascinano le righe |
| Query Builder 2 e 12, listing 163 e 41739 | Blocchi **Tabella casino** e **Tabella scommesse** |
| JetSmartFilters | Filtri dentro il blocco Tabella casino, senza ricaricare la pagina |
| Listing 971 e 53286, snippet 8 | **Toplist** automatica negli articoli e `[bn_toplist_sidebar]`, tipo per categoria in Operatori > Impostazioni |
| Listing 44362 "Singolo operatore Casino" | Blocco **Scheda operatore** (testata e testi della recensione) |
| 16 popup "Bottom Bar" di JetPopup | **Barra in basso** scelta nel riquadro "Betnero" di pagine e articoli |
| JetTabs accordion | Blocco Dettagli con stile **FAQ Betnero** (con dati FAQ per Google) |
| JetSearch | Ricerca di WordPress (già nel tema) |

## Recensioni a blocchi

Operatori > **Recensioni a blocchi**: crea una bozza a blocchi di ogni recensione (la pagina originale non viene toccata).

## Aggiornamenti

Dal ramo `pulsanti`, con `POST /wp-json/betnero/v1/aggiorna` e `{"cosa":"core","ref":"pulsanti"}` (`ref` obbligatorio, solo amministratori). Il ramo `main` e' fermo alla 0.8.5.

## Prove

`php tools/test-core.php` e `node tools/test-schedina.js`.
