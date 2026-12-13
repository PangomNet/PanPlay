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
'lng_title' => 'Nederlands  (België)',
'extension_title' => 'Laut.fm-uitbreiding voor PanPlay',
'extension_credits' => 'Laut.fm-uitbreiding voor PanPlay',
'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

//Topnavbar Linktitel
'trackhistory_navbar_title' => 'Trackgeschiedenis',
'stationinfo_navbar_title' => ' Over ',
'sendeplan_navbar_title' => 'Zenderschema',
'playwith_navbar_title' => 'Speler wisselen',

//trackhistory modal
'trackhistory_modal_title' => 'Trackgeschiedenis',
'current_song' => 'Huidig nummer:',
'last_songs' => 'Eerder gespeeld:',
'current_song_modallink' => 'Huidige weergave',

//sendeplan modal
'sendeplan_modal_title' => 'Zenderschema',
'today' => 'Vandaag',
'mo' => 'Maandag',
'di' => 'Dinsdag',
'mi' => 'Woensdag',
'do' => 'Donderdag',
'fr' => 'Vrijdag',
'sa' => 'Zaterdag',
'so' => 'Zondag',
'mo_s' => 'MA',
'di_s' => 'DI',
'mi_s' => 'WO',
'do_s' => 'DO',
'fr_s' => 'VR',
'sa_s' => 'ZA',
'so_s' => 'ZO',
'nospecialshow' => 'Geen speciaal programma.',
'sendeplan_laut' => 'Volledig zenderschema op laut.fm',

//Stationinfo modal
'stationinfo_modal_title' => 'Zenderschema',

//playwith modal
'playwith_modal_title' => 'Speler wisselen',
'playwith_modal_topdesc' => 'Je kunt deze stream openen in andere diensten of externe afspeelapparaten. Kies daarvoor de betreffende afspeeloptie.',
'playwith_modal_gcast_topdesc1' => 'Stuur "',
'playwith_modal_gcast_topdesc2' => '" naar een apparaat dat Chromecast of Google Casting ondersteunt. Klik hiervoor rechtsonder op het Google-Cast-pictogram (<i class="fab fa-chromecast"></i>)**',
'directstreamtobrowserdropdown' => 'Stream-URL',
'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-Stream',
'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-Stream',
'playwith_modal_bottomnote' => '* Als je een eindtoepassing van de geselecteerde dienst op je apparaat gebruikt (bijvoorbeeld de laut.fm-app op Android), kan deze app de navigatie naar deze dienst onderscheppen. De stream wordt dan rechtstreeks in de betreffende app geopend.',
'playwith_modal_cast_bottomnote1' => '** Google Cast is niet op elk apparaat of elke software beschikbaar. Linux-, Mac- en Windows-gebruikers hebben een Chrome- of Chrome-gebaseerde browser nodig, zoals Microsoft Edge, Opera, Brave of Vivaldi. Onder MacOS kan ook de officiële Chromecast-toepassing worden gebruikt. Android- en iOS-gebruikers hebben mogelijk de Google Home-app nodig. De volledige systeemvereisten voor Google Cast vind je ',
'playwith_modal_cast_bottomnote_linktitle' => 'hier',

//net error modal
'neterr_modal_title' => 'Afspelen fout',
'neterr_desc_net_thinking' => 'Er klopt iets niet. Analyseer gegevens!',
'neterr_desc_net_okay1' => '<b>✔ Verbinding probleemloos</b><hr> Alle benodigde servers voor het afspelen zijn bereikbaar. <hr><i>Dit kan betekenen dat je verbinding tijdelijk is onderbroken, en dat je daarom dit venster ziet. Speelt de stream weer af? Om zeker te zijn dat ',
'neterr_desc_net_okay2' => ' zendt, kun je ook hun laut.fm-pagina',
'neterr_desc_net_okay3' => 'Controleren',
'neterr_console_net_okay' => '✔ Verbinding probleemloos.',
'neterr_desc_net_laut_not_okay1' => '<b>Verbinden met internet gedeeltelijk defect</b><hr> We kunnen de laut.fm-server van jouw zender niet bereiken. Het kan zijn dat er weinig tot geen inhoud van laut.fm kan worden geladen.',
'neterr_desc_net_laut_not_okay2' => '',
'neterr_console_net_laut_not_okay' => '⚠ Verbindingsfout bij het ophalen van stream via Laut.fm',
'neterr_desc_net_not_okay1' => '<b>Geen internetverbinding</b><hr>Alle internetverbindingen zijn verbroken. Hierdoor is de afspeelfunctie gestopt. Het is onwaarschijnlijk maar mogelijk dat de afspeelfunctie zonder het opnieuw laden van de speler weer kan worden hervat. <br><br> Op mobiele apparaten kan deze fout optreden door een netwerkwijziging (bijvoorbeeld van Wi-Fi naar mobiele gegevens). Ook in dit geval helpt het waarschijnlijk om de pagina gewoon opnieuw te laden.',
'neterr_desc_net_not_okay2' => '',
'neterr_console_net_not_okay' => 'Fout bij het ophalen van serverstatus: ',


    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'Zenderinfo',
    'stationinfo_heading' => 'Zenderinformatie',
    'station_summary_heading' => 'Over de zender',
    'station_rich_content_heading' => 'Van de zender',
    'empty_state_title' => 'Nog geen gegevens',
    'history_loading_desc' => 'Titelgeschiedenis wordt geladen.',
    'schedule_loading_desc' => 'Weekschema wordt geladen.',
    'station_djs_heading' => 'DJ\'s',
    'station_location_heading' => 'Locatie',
    'station_genres_heading' => 'Genres',
    'station_top_artists_heading' => 'Veelgespeelde artiesten',
    'current_song_lastfm_link' => 'Zoeken op Last.fm',
    'disable_station_accent_label' => 'Automatische accentkleur van het zenderlogo uitschakelen',
    'stream_via_bot_label' => 'Livestream laden via de TrustCenter-bot (ondertekend, maar start langzamer)',
    'song_detail_heading' => 'Nummerdetails',
    'song_detail_back' => 'Terug naar de nummergeschiedenis',
    'song_detail_lastfm_track' => 'Nummer zoeken op Last.fm',
    'song_detail_lastfm_artist' => 'Artiest op Last.fm',
    'song_detail_added' => 'Toegevoegd aan laut.fm',
    'live_by_name_checkbox_label' => 'Live-status ook afleiden uit de programmanaam',
    'station_source_suffix' => 'op laut.fm',
    'station_description_fallback' => 'Er is geen beschrijving beschikbaar voor deze zender.',
    'station_data_unavailable_status' => 'Zendergegevens momenteel niet beschikbaar',
    'station_format_prefix' => 'Formaat',
    'station_listeners_suffix' => 'luisteraars',
    'station_rank_prefix' => 'Positie',
);

    

    


?>
