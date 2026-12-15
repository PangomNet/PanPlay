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
    'lng_title' => 'Deutsch',
    'extension_title' => 'Laut.fm-Erweiterung für PanPlay',
    'extension_credits' => 'Laut.fm-Erweiterung für PanPlay',
    'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

    //Topnavbar Linktitel
    'trackhistory_navbar_title' => 'Titelhistorie',
    'stationinfo_navbar_title' => ' Über ',
    'sendeplan_navbar_title' => 'Sendeplan ',
    'playwith_navbar_title' => 'Player wechseln',

    //trackhistory modal
    'trackhistory_modal_title' => 'Titelhistorie',
    'current_song' => 'Aktuell läuft:',
    'last_songs' => 'Davor lief:',
    'current_song_modallink' => 'Aktuelle Wiedergabe',

    //sendeplan modal
    'sendeplan_modal_title' => 'Sendeplan',
    'today' => 'Heute',
    'mo' => 'Montag',
    'di' => 'Dienstag',
    'mi' => 'Mittwoch',
    'do' => 'Donnerstag',
    'fr' => 'Freitag',
    'sa' => 'Samstag',
    'so' => 'Sonntag',
    'mo_s' => 'MO',
    'di_s' => 'DI',
    'mi_s' => 'MI',
    'do_s' => 'DO',
    'fr_s' => 'FR',
    'sa_s' => 'SA',
    'so_s' => 'SO',
    'nospecialshow' => 'Kein spezielles Programm.',
    'sendeplan_laut' => 'Vollständiger Sendeplan auf laut.fm',

    //Stationinfo modal
    'stationinfo_modal_title' => 'Sendeplan',

    //playwith modal
    'playwith_modal_title' => 'Player wechseln',
    'playwith_modal_topdesc' => 'Du kannst diesen Stream in anderen Diensten oder externen Abspielgeräten öffnen. Wähle dafür die entsprechende Abspieloption.',
    'playwith_modal_gcast_topdesc1' => 'Übertrage "',
    'playwith_modal_gcast_topdesc2' => '" auf ein Gerät, das Chromecast oder Casting von Google unterstützt. Klicke dafür im Hauptbildschirm unten rechts auf das Google-Cast Symbol (<i class="fab fa-chromecast"></i>)**',
    'directstreamtobrowserdropdown' => 'Stream-URL',
    'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-Stream',
    'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-Stream',
    'playwith_modal_bottomnote' => '* Wenn Sie auf Ihrem Gerät eine Endanwendung des ausgewählte Dienstes verwenden (zum Beispiel laut.fm-App auf Android), könnte diese App die Navigation zu diesem Dienst abfangen. Dann wird der Stream direkt in der jeweiligen App geöffnet.',
    'playwith_modal_cast_bottomnote1' => '** Google Cast ist nicht auf jedem Gerät oder auf jeder Software verfügbar. Linux-, Mac und Windows-Nutzer benötigen einen Chrome- oder einen auf Chrome-basierenden Browser wie Microsoft Edge, Opera, Brave oder Vivaldi. Unter MacOS wird zusätzlich dazu unter Umständen auch die offizielle Chromecast-Anwendung verwendet. Android- und iOS-.Nutzer benötigen eventuell die Google-Home-App. Die vollständigen Systemanforderungen für GoogleCast finden Sie ',
    'playwith_modal_cast_bottomnote_linktitle' => 'hier',

    //net error modal
    'neterr_modal_title' => 'Wiedergabefehler',
    'neterr_desc_net_thinking' => 'Irgendwas stimmt nicht. Analyse Data!',
    'neterr_desc_net_okay1' => '<b>✔ Verbindung fehlerfrei</b><hr> Alle benötigten Server für die Wiedergabe sind erreichbar. <hr><i>Das kann bedeuten, dass deine Verbindung zwischenzeitlich unterbrochen wurde, und du deswegen dieses Fenster siehst. Läuft die Wiedergabe wieder? Um sicher zu gehen, dass ',
    'neterr_desc_net_okay2' => ' sendet, kannst du auch deren Laut.fm-Aufrtitt',
    'neterr_desc_net_okay3' => 'Überprüfen',
    'neterr_console_net_okay' => '✔ Verbindung fehlerfrei.',
    'neterr_desc_net_laut_not_okay1' => '<b>Verbindung zum Internet zum Teil fehlerhaft</b><hr> Wir können den laut.fm-Server deines Senders nicht erreichen. Es kann sein, dass wenige bis gar keine Inhalte von laut.fm geladen werden können.',
    'neterr_desc_net_laut_not_okay2' => '',
    'neterr_console_net_laut_not_okay' => '⚠ Verbindungsfehler bnei Abruf von Stream über Laut.fm',
    'neterr_desc_net_not_okay1' => '<b>Keine Internetverbindung</b><hr>Alle Verbindungen ins Internet wurden. Hierdurch wurde die Wiedergabe abgebrochen. Es ist unwahrscheinlioch aber möglich, dass die Wiedergabe ohne eine Neuladen des Players wierder aufgenommen werden kann. <br><br> Auf Mobilgeräten kann dieser Fehler durch einen Netzwerkwechsel (zum Beispiel von WLAN auf Mobile-Daten) auftreten. Auch in diesem Fall hilft es jedoch bestimmt, die Seite einfach neu zu laden.',
    'neterr_desc_net_not_okay2' => '',
    'neterr_console_net_not_okay' => 'Fehler beim Abrufen des Serverstatus: ',
    

    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'Senderinfo',
    'stationinfo_heading' => 'Senderinformation',
    'station_summary_heading' => 'Über den Sender',
    'station_rich_content_heading' => 'Vom Sender',
    'empty_state_title' => 'Noch keine Daten',
    'history_loading_desc' => 'Die Titelhistorie wird geladen.',
    'schedule_loading_desc' => 'Der Wochenplan wird geladen.',
    'station_djs_heading' => 'DJs',
    'station_location_heading' => 'Standort',
    'station_genres_heading' => 'Genres',
    'station_top_artists_heading' => 'Häufig gespielte Artists',
    'current_song_lastfm_link' => 'Auf Last.fm suchen',
    'disable_station_accent_label' => 'Automatische Akzentfarbe aus dem Senderlogo ausschalten',
    'stream_via_bot_label' => 'Livestream über den TrustCenter-Bot laden (signiert, startet aber langsamer)',
    'song_detail_heading' => 'Titeldetails',
    'song_detail_back' => 'Zurück zur Titelhistorie',
    'song_detail_lastfm_track' => 'Titel auf Last.fm ansehen',
    'song_detail_lastfm_artist' => 'Interpret auf Last.fm',
    'song_detail_added' => 'Zu laut.fm hinzugefügt',
    'live_by_name_checkbox_label' => 'Live-Status zusätzlich aus dem Sendungsnamen ableiten',
    'station_source_suffix' => 'auf laut.fm',
    'station_description_fallback' => 'Für diesen Sender ist keine Beschreibung hinterlegt.',
    'station_data_unavailable_status' => 'Senderdaten derzeit nicht erreichbar',
    'station_format_prefix' => 'Format',
    'station_listeners_suffix' => 'Hörer',
    'station_rank_prefix' => 'Rang',
);

?>
