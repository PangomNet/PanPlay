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
    'lng_title' => 'Español (MX)',
    'extension_title' => 'Extensión Laut.fm para PanPlay',
    'extension_credits' => 'Extensión Laut.fm para PanPlay',
    'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

    //Topnavbar Linktitel
    'trackhistory_navbar_title' => 'Historial de pistas',
    'stationinfo_navbar_title' => ' Información sobre ',
    'sendeplan_navbar_title' => 'Programación',
    'playwith_navbar_title' => 'Cambiar reproductor',

    //trackhistory modal
    'trackhistory_modal_title' => 'Historial de pistas',
    'current_song' => 'Canción actualmente en reproducción:',
    'last_songs' => 'Canciones previamente reproducidas:',
    'current_song_modallink' => 'Reproduciendo ahora',

    //sendeplan modal
    'sendeplan_modal_title' => 'Programación',
    'today' => 'Hoy',
    'mo' => 'Lunes',
    'di' => 'Martes',
    'mi' => 'Miércoles',
    'do' => 'Jueves',
    'fr' => 'Viernes',
    'sa' => 'Sábado',
    'so' => 'Domingo',
    'mo_s' => 'LUN',
    'di_s' => 'MAR',
    'mi_s' => 'MIÉ',
    'do_s' => 'JUE',
    'fr_s' => 'VIE',
    'sa_s' => 'SÁB',
    'so_s' => 'DOM',
    'nospecialshow' => 'No hay programas especiales',
    'sendeplan_laut' => 'Programación completa en laut.fm',

    //Stationinfo modal
    'stationinfo_modal_title' => 'Información sobre ',

    //playwith modal
    'playwith_modal_title' => 'Cambiar Reproductor',
    'playwith_modal_topdesc' => 'Puedes abrir esta transmisión en otras aplicaciones o dispositivos de reproducción externos. Para hacerlo, selecciona la opción de reproducción apropiada.',
    'playwith_modal_gcast_topdesc1' => 'Transmitir "',
    'playwith_modal_gcast_topdesc2' => '" a un dispositivo compatible con Chromecast o Google Cast. Para hacerlo, haz clic en el icono de Google Cast en la parte inferior derecha de la pantalla principal (<i class="fab fa-chromecast"></i>)**',
    'directstreamtobrowserdropdown' => 'Abrir URL de transmisión',
    'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-Stream',
    'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-Stream',
    'playwith_modal_bottomnote' => '* Si estás utilizando una aplicación del servicio seleccionado en tu teléfono (por ejemplo, la aplicación de laut.fm en Android), esta aplicación puede interceptar la navegación hacia este Servicio. La transmisión se abrirá directamente en la aplicación correspondiente.',
    'playwith_modal_cast_bottomnote1' => '** Google Cast no está disponible en todos los dispositivos o software. Los usuarios de Linux, Mac y Windows necesitan un navegador basado en Chrome como Google Chrome, Microsoft Edge, Opera, Brave o Vivaldi. En MacOS, es posible que también se necesite la aplicación oficial de Chromecast. Los usuarios de Android e iOS pueden necesitar la aplicación Google Home. Los requisitos del sistema completos para Google Cast se pueden encontrar ',
    'playwith_modal_cast_bottomnote_linktitle' => 'aquí',

    //net error modal
    'neterr_modal_title' => 'Error de Reproducción',
    'neterr_desc_net_thinking' => 'Algo no va bien. Analizando los datos!',
    'neterr_desc_net_okay1' => '<b>✔ Conexión estable</b><hr> Todos los servidores necesarios para la reproducción están accesibles. <hr><i>Esto podría significar que tu conexión se interrumpió temporalmente, por lo que ves esta ventana. ¿La reproducción está funcionando de nuevo? Para asegurarte de que ',
    'neterr_desc_net_okay2' => ' está transmitiendo, también puedes verificar su presencia en Laut.fm',
    'neterr_desc_net_okay3' => 'Comprobar',
    'neterr_console_net_okay' => '✔ Conexión estable.',
    'neterr_desc_net_laut_not_okay1' => '<b>Problema parcial de conexión a Internet</b><hr> No podemos alcanzar el servidor laut.fm para tu estación. Es posible que pocos o ningún contenido de laut.fm pueda ser cargado.',
    'neterr_desc_net_laut_not_okay2' => '',
    'neterr_console_net_laut_not_okay' => '⚠ Error de conexión al recuperar la transmisión de Laut.fm',
    'neterr_desc_net_not_okay1' => '<b>Sin conexión a Internet</b><hr> Todas las conexiones a Internet se han interrumpido. Esto ha causado que la reproducción se detenga. Es poco probable, pero posible, que la reproducción pueda reanudarse sin recargar el reproductor. <br><br> En dispositivos móviles, este error puede ocurrir debido a un cambio de red (por ejemplo, de Wi-Fi a datos móviles). En este caso, generalmente es suficiente recargar la página.',
    'neterr_desc_net_not_okay2' => '',
    'neterr_console_net_not_okay' => 'Error al recuperar el estado del servidor: ',  

    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'Info de la emisora',
    'stationinfo_heading' => 'Informacion de la emisora',
    'station_summary_heading' => 'Sobre la emisora',
    'station_rich_content_heading' => 'De la emisora',
    'empty_state_title' => 'Todavia no hay datos',
    'history_loading_desc' => 'Cargando el historial de titulos.',
    'schedule_loading_desc' => 'Cargando la programacion semanal.',
    'station_djs_heading' => 'DJs',
    'station_location_heading' => 'Ubicacion',
    'station_genres_heading' => 'Generos',
    'station_top_artists_heading' => 'Artistas mas reproducidos',
    'current_song_lastfm_link' => 'Buscar en Last.fm',
    'disable_station_accent_label' => 'Desactivar el color de acento automatico del logo de la emisora',
    'stream_via_bot_label' => 'Cargar la transmisión en directo mediante el bot de TrustCenter (firmada, pero tarda más en iniciar)',
    'song_detail_heading' => 'Detalles del tema',
    'song_detail_back' => 'Volver al historial',
    'song_detail_lastfm_track' => 'Buscar el tema en Last.fm',
    'song_detail_lastfm_artist' => 'Artista en Last.fm',
    'song_detail_added' => 'Añadido a laut.fm',
    'live_by_name_checkbox_label' => 'Deducir tambien el estado en directo a partir del nombre del programa',
    'station_source_suffix' => 'en laut.fm',
    'station_description_fallback' => 'No hay ninguna descripcion disponible para esta emisora.',
    'station_data_unavailable_status' => 'Datos de la emisora no disponibles en este momento',
    'station_format_prefix' => 'Formato',
    'station_listeners_suffix' => 'oyentes',
    'station_rank_prefix' => 'Posicion',
);
?>
