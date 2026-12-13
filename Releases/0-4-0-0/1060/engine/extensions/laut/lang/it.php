<?php
/*
 * PanPlay language file
 *
 * ENCODING: UTF-8 only.
 * Read and save this file as UTF-8. Keep Unicode characters literal.
 * Do not replace them with escaped code points, HTML entities, or Latin-1.
 * After every edit, verify that the integrity line below is still readable.
 *
 * INTEGRITY CHECK: æøå | ñáéíóú | 你好世界 | नमस्ते | مرحبا | äöüß
 */
$ext_lang = array(
//basic
    'lng_title' => 'Italiano',
    'extension_title' => 'Estensione Laut.fm per PanPlay',
    'extension_credits' => 'Estensione Laut.fm per PanPlay',
    'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

    //Topnavbar Linktitel
    'trackhistory_navbar_title' => 'Cronologia brani',
    'stationinfo_navbar_title' => ' Informazioni su ',
    'sendeplan_navbar_title' => 'Programma delle trasmissioni',
    'playwith_navbar_title' => 'Cambia lettore',

    //trackhistory modal
    'trackhistory_modal_title' => 'Cronologia brani',
    'current_song' => 'Brano attualmente in riproduzione:',
    'last_songs' => 'Brani precedentemente riprodotti:',
    'current_song_modallink' => 'In riproduzione',

    //sendeplan modal
    'sendeplan_modal_title' => 'Programma delle trasmissioni',
    'today' => 'Oggi',
    'mo' => 'Lunedì',
    'di' => 'Martedì',
    'mi' => 'Mercoledì',
    'do' => 'Giovedì',
    'fr' => 'Venerdì',
    'sa' => 'Sabato',
    'so' => 'Domenica',
    'mo_s' => 'LUN',
    'di_s' => 'MAR',
    'mi_s' => 'MER',
    'do_s' => 'GIO',
    'fr_s' => 'VEN',
    'sa_s' => 'SAB',
    'so_s' => 'DOM',
    'nospecialshow' => 'Nessun programma speciale',
    'sendeplan_laut' => 'Programma completo delle trasmissioni su laut.fm',

    //Stationinfo modal
    'stationinfo_modal_title' => 'Informazioni su ',

    //playwith modal
    'playwith_modal_title' => 'Cambia Lettore',
    'playwith_modal_topdesc' => 'Puoi aprire questo stream in altre applicazioni o dispositivi di riproduzione esterni. Per fare ciò, seleziona l\'opzione di riproduzione appropriata.',
    'playwith_modal_gcast_topdesc1' => 'Trasmetti  "',
    'playwith_modal_gcast_topdesc2' => '" a un dispositivo che supporta Chromecast o la trasmissione da Google. Per fare ciò, fai clic sull\'icona Google Cast in basso a destra nella schermata principale (<i class="fab fa-chromecast"></i>)**',
    'directstreamtobrowserdropdown' => 'Apri URL stream',
    'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-Stream',
    'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-Stream',
    'playwith_modal_bottomnote' => '* Se stai usando un\'applicazione del servizio selezionato sul tuo telefono (ad esempio l\'app laut.fm su Android), questa app potrebbe intercettare la navigazione verso questo Servizio. Lo stream verrà quindi aperto direttamente nell\'app corrispondente.',
    'playwith_modal_cast_bottomnote1' => '** Google Cast non è disponibile su tutti i dispositivi o software. Gli utenti Linux, Mac e Windows necessitano di un browser Chrome o basato su Chrome come Microsoft Edge, Opera, Brave o Vivaldi. Su MacOS, potrebbe essere necessario anche l\'applicazione ufficiale Chromecast. Gli utenti Android e iOS potrebbero aver bisogno dell\'app Google Home. I requisiti di sistema completi per GoogleCast possono essere trovati ',
    'playwith_modal_cast_bottomnote_linktitle' => 'qui',

    //net error modal
    'neterr_modal_title' => 'Errore di Riproduzione',
    'neterr_desc_net_thinking' => 'Qualcosa non va. Analizzando i Data!',
    'neterr_desc_net_okay1' => '<b>✔ Connessione stabile</b><hr> Tutti i server necessari per la riproduzione sono raggiungibili. <hr><i>Ciò potrebbe significare che la tua connessione è stata temporaneamente interrotta, ed è per questo che vedi questa finestra. La riproduzione sta funzionando di nuovo? Per assicurarsi che ',
    'neterr_desc_net_okay2' => ' stia trasmettendo, puoi anche controllare la loro presenza su Laut.fm',
    'neterr_desc_net_okay3' => 'Controlla',
    'neterr_console_net_okay' => '✔ Connessione stabile.',
    'neterr_desc_net_laut_not_okay1' => '<b>Problema parziale di connessione a internet</b><hr> Non possiamo raggiungere il server laut.fm per la tua stazione. Potrebbe essere che pochi o nessun contenuto da laut.fm possa essere caricato.',
    'neterr_desc_net_laut_not_okay2' => '',
    'neterr_console_net_laut_not_okay' => '⚠ Errore di connessione durante il recupero dello stream da Laut.fm',
    'neterr_desc_net_not_okay1' => '<b>Nessuna connessione a internet</b><hr>Tutte le connessioni a internet sono state interrotte. Ciò ha causato l\'interruzione della riproduzione. È improbabile ma possibile che la riproduzione possa riprendere senza ricaricare il lettore. <br><br> Su dispositivi mobili, questo errore può verificarsi a causa di un cambio di rete (ad esempio, da Wi-Fi a dati mobili). In questo caso, solitamente è sufficiente ricaricare la pagina.',
    'neterr_desc_net_not_okay2' => '',
    'neterr_console_net_not_okay' => 'Errore durante il recupero dello stato del server: ',  

    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'Info stazione',
    'stationinfo_heading' => 'Informazioni sulla stazione',
    'station_summary_heading' => 'Informazioni sulla stazione',
    'station_rich_content_heading' => 'Dalla stazione',
    'empty_state_title' => 'Ancora nessun dato',
    'history_loading_desc' => 'Caricamento della cronologia dei brani.',
    'schedule_loading_desc' => 'Caricamento del palinsesto settimanale.',
    'station_djs_heading' => 'DJ',
    'station_location_heading' => 'Posizione',
    'station_genres_heading' => 'Generi',
    'station_top_artists_heading' => 'Artisti trasmessi di frequente',
    'current_song_lastfm_link' => 'Cerca su Last.fm',
    'disable_station_accent_label' => 'Disattiva il colore d\'accento automatico dal logo della stazione',
    'stream_via_bot_label' => 'Carica la diretta tramite il bot TrustCenter (firmata, ma con avvio più lento)',
    'song_detail_heading' => 'Dettagli del brano',
    'song_detail_back' => 'Torna alla cronologia',
    'song_detail_lastfm_track' => 'Cerca il brano su Last.fm',
    'song_detail_lastfm_artist' => 'Artista su Last.fm',
    'song_detail_added' => 'Aggiunto a laut.fm',
    'live_by_name_checkbox_label' => 'Deduci lo stato live anche dal nome del programma',
    'station_source_suffix' => 'su laut.fm',
    'station_description_fallback' => 'Nessuna descrizione disponibile per questa stazione.',
    'station_data_unavailable_status' => 'Dati della stazione al momento non disponibili',
    'station_format_prefix' => 'Formato',
    'station_listeners_suffix' => 'ascoltatori',
    'station_rank_prefix' => 'Posizione',
);
?>
