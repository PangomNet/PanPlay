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
            'lng_title' => 'Français',
            'extension_title' => 'Extension Laut.fm pour PanPlay',
            'extension_credits' => 'Extension Laut.fm pour PanPlay',
            'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',
        
            //Topnavbar Linktitel
            'trackhistory_navbar_title' => 'Historique des titres',
            'stationinfo_navbar_title' => ' Informations sur le fichier',
            'sendeplan_navbar_title' => 'Programme',
            'playwith_navbar_title' => 'Changer de lecteur',
        
            //trackhistory modal
            'trackhistory_modal_title' => 'Historique des titres',
            'current_song' => 'Titre en cours :',
            'last_songs' => 'Titres précédents :',
            'current_song_modallink' => 'Lecture actuelle',
        
            //sendeplan modal
            'sendeplan_modal_title' => 'Programme',
            'today' => 'Aujourd’hui',
            'mo' => 'Lundi',
            'di' => 'Mardi',
            'mi' => 'Mercredi',
            'do' => 'Jeudi',
            'fr' => 'Vendredi',
            'sa' => 'Samedi',
            'so' => 'Dimanche',
            'mo_s' => 'LU',
            'di_s' => 'MA',
            'mi_s' => 'ME',
            'do_s' => 'JE',
            'fr_s' => 'VE',
            'sa_s' => 'SA',
            'so_s' => 'DI',
            'nospecialshow' => 'Pas de programme spécial.',
            'sendeplan_laut' => 'Programme complet sur laut.fm',
        
            //Stationinfo modal
            'stationinfo_modal_title' => 'Informations sur le fichier',
        
            //playwith modal
            'playwith_modal_title' => 'Changer de lecteur',
            'playwith_modal_topdesc' => 'Vous pouvez ouvrir ce flux dans d’autres services ou appareils de lecture externes. Choisissez l’option de lecture appropriée.',
            'playwith_modal_gcast_topdesc1' => 'Diffuser "',
            'playwith_modal_gcast_topdesc2' => '" sur un appareil compatible avec Chromecast ou le casting de Google. Cliquez sur l’icône Google Cast (<i class="fab fa-chromecast"></i>) en bas à droite de l’écran principal**',
            'directstreamtobrowserdropdown' => 'URL du flux / Télécharger le flux',
            'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-Ouvrir / Télécharger le flux',
            'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-Ouvrir le flux / Télécharger le flux',
            'playwith_modal_bottomnote' => '* Si vous utilisez une application finale du service sélectionné sur votre appareil (par exemple, l’application laut.fm sur Android), cette application pourrait gérer la navigation vers ce service. Dans ce cas, le flux sera ouvert directement dans l’application concernée.',
            'playwith_modal_cast_bottomnote1' => '** Google Cast n’est pas disponible sur tous les appareils ou tous les logiciels. Les utilisateurs de Linux, Mac et Windows ont besoin d’un navigateur Chrome ou basé sur Chrome comme Microsoft Edge, Opera, Brave ou Vivaldi. Sur MacOS, l’application officielle Chromecast peut également être utilisée. Les utilisateurs d’Android et d’iOS peuvent nécessiter l’application Google Home. Vous pouvez trouver les exigences système complètes pour Google Cast ',
            'playwith_modal_cast_bottomnote_linktitle' => 'ici',
        
            //net error modal
            'neterr_modal_title' => 'Erreur de lecture',
            'neterr_desc_net_thinking' => 'Quelque chose ne va pas. Analyser les données !',
            'neterr_desc_net_okay1' => '<b>✔ Connexion sans problème</b><hr> Tous les serveurs nécessaires à la lecture sont accessibles. <hr><i>Cela peut signifier que votre connexion a été interrompue temporairement et que vous voyez donc cette fenêtre. La lecture est-elle repartie ? Pour vérifier que ',
            'neterr_desc_net_okay2' => ' envoie, vous pouvez également vérifier leur page Laut.fm',
            'neterr_desc_net_okay3' => 'Vérifier',
            'neterr_console_net_okay' => '✔ Connexion sans problème.',
            'neterr_desc_net_laut_not_okay1' => '<b>Connexion Internet partiellement défaillante</b><hr> Nous ne pouvons pas atteindre le serveur laut.fm de votre émetteur. Il se peut que peu ou pas de contenu de laut.fm puisse être chargé.',
            'neterr_desc_net_laut_not_okay2' => '',
            'neterr_console_net_laut_not_okay' => '⚠ Erreur de connexion lors de l’appel du flux via Laut.fm',
            'neterr_desc_net_not_okay1' => '<b>Pas de connexion Internet</b><hr>Toutes les connexions à Internet ont été interrompues. Cela a entraîné l’interruption de la lecture. Il est peu probable mais possible que la lecture puisse être reprise sans recharger le lecteur. <br><br> Sur les appareils mobiles, cette erreur peut survenir en raison d’un changement de réseau (par exemple, de Wi-Fi à données mobiles). Dans ce cas également, il est généralement utile de recharger simplement la page.',
            'neterr_desc_net_not_okay2' => '',
            'neterr_console_net_not_okay' => 'Erreur lors de l’appel du statut du serveur : ',
            

    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'Infos station',
    'stationinfo_heading' => 'Informations sur la station',
    'station_summary_heading' => 'A propos de la station',
    'station_rich_content_heading' => 'De la part de la station',
    'empty_state_title' => 'Pas encore de donnees',
    'history_loading_desc' => 'Chargement de l\'historique des titres.',
    'schedule_loading_desc' => 'Chargement du programme hebdomadaire.',
    'station_djs_heading' => 'DJs',
    'station_location_heading' => 'Lieu',
    'station_genres_heading' => 'Genres',
    'station_top_artists_heading' => 'Artistes frequemment diffuses',
    'current_song_lastfm_link' => 'Rechercher sur Last.fm',
    'disable_station_accent_label' => 'Desactiver la couleur d\'accent automatique du logo de la station',
    'stream_via_bot_label' => 'Charger le flux en direct via le bot TrustCenter (signe, mais demarrage plus lent)',
    'song_detail_heading' => 'Détails du titre',
    'song_detail_back' => 'Retour à l\'historique',
    'song_detail_lastfm_track' => 'Chercher le titre sur Last.fm',
    'song_detail_lastfm_artist' => 'Artiste sur Last.fm',
    'song_detail_added' => 'Ajouté à laut.fm',
    'live_by_name_checkbox_label' => 'Deduire aussi le statut en direct a partir du nom de l\'emission',
    'station_source_suffix' => 'sur laut.fm',
    'station_description_fallback' => 'Aucune description n\'est disponible pour cette station.',
    'station_data_unavailable_status' => 'Donnees de la station actuellement indisponibles',
    'station_format_prefix' => 'Format',
    'station_listeners_suffix' => 'auditeurs',
    'station_rank_prefix' => 'Rang',
);
?>
