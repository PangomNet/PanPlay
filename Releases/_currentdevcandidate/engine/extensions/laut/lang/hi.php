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
    'lng_title' => 'हिन्दी',
    'extension_title' => 'पैनप्ले के लिए Laut.fm एक्सटेंशन',
    'extension_credits' => 'पैनप्ले के लिए Laut.fm एक्सटेंशन',
    'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

    //Topnavbar Linktitel
    'trackhistory_navbar_title' => 'ट्रैक इतिहास',
    'stationinfo_navbar_title' => ' के बारे में ',
    'sendeplan_navbar_title' => 'प्रसारण कार्यक्रम',
    'playwith_navbar_title' => 'प्लेयर बदलें',

    //trackhistory modal
    'trackhistory_modal_title' => 'ट्रैक इतिहास',
    'current_song' => 'वर्तमान में चल रहा है:',
    'last_songs' => 'पहले बजाए गए:',
    'current_song_modallink' => 'अभी चल रहा है',

    //sendeplan modal
    'sendeplan_modal_title' => 'प्रसारण कार्यक्रम',
    'today' => 'आज',
    'mo' => 'सोमवार',
    'di' => 'मंगलवार',
    'mi' => 'बुधवार',
    'do' => 'गुरुवार',
    'fr' => 'शुक्रवार',
    'sa' => 'शनिवार',
    'so' => 'रविवार',
    'mo_s' => 'सोम',
    'di_s' => 'मंगल',
    'mi_s' => 'बुध',
    'do_s' => 'गुरु',
    'fr_s' => 'शुक्र',
    'sa_s' => 'शनि',
    'so_s' => 'रवि',
    'nospecialshow' => 'कोई विशेष कार्यक्रम नहीं',
    'sendeplan_laut' => 'laut.fm पर पूरा प्रसारण कार्यक्रम',

    //Stationinfo modal
    'stationinfo_modal_title' => ' के बारे में ',

    //playwith modal
    'playwith_modal_title' => 'प्लेयर बदलें',
    'playwith_modal_topdesc' => 'आप इस स्ट्रीम को अन्य अनुप्रयोगों या बाहरी प्लेबैक उपकरणों में खोल सकते हैं। ऐसा करने के लिए, उपयुक्त प्लेबैक विकल्प का चयन करें।',
    'playwith_modal_gcast_topdesc1' => 'कास्ट  "',
    'playwith_modal_gcast_topdesc2' => '" एक ऐसे उपकरण पर जो क्रोमकास्ट या Google से कास्टिंग का समर्थन करता है। ऐसा करने के लिए, मुख्य स्क्रीन के निचले दाएं कोने पर Google कास्ट आइकन (<i class="fab fa-chromecast"></i>)** पर क्लिक करें',
    'directstreamtobrowserdropdown' => 'स्ट्रीम URL खोलें',
    'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-स्ट्रीम',
    'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-स्ट्रीम',
    'playwith_modal_bottomnote' => '* यदि आप अपने फोन पर चयनित सेवा का एक एप्लिकेशन उपयोग कर रहे हैं (उदाहरण के लिए Android पर laut.fm ऐप), तो यह ऐप इस सेवा के नेविगेशन को रोक सकता है। स्ट्रीम तब सीधे संबंधित ऐप में खुल जाएगी।',
    'playwith_modal_cast_bottomnote1' => '** Google कास्ट हर डिवाइस या सॉफ्टवेयर पर उपलब्ध नहीं है। Linux, Mac और Windows उपयोगकर्ताओं को Chrome या Chrome-आधारित ब्राउज़र जैसे Microsoft Edge, Opera, Brave या Vivaldi की आवश्यकता होती है। MacOS पर, आधिकारिक क्रोमकास्ट एप्लिकेशन भी एक आवश्यकता हो सकती है। Android और iOS उपयोगकर्ताओं को Google होम ऐप की आवश्यकता हो सकती है। GoogleCast के लिए पूरी सिस्टम आवश्यकताएं यहां पाई जा सकती हैं',
    'playwith_modal_cast_bottomnote_linktitle' => 'यहां',

    //net error modal
    'neterr_modal_title' => 'प्लेबैक त्रुटि',
    'neterr_desc_net_thinking' => 'कुछ गलत है। डेटा का विश्लेषण करें!',
    'neterr_desc_net_okay1' => '<b>✔ कनेक्शन ठीक है</b><hr> प्लेबैक के लिए सभी आवश्यक सर्वर पहुंच योग्य हैं। <hr><i>इसका मतलब यह हो सकता है कि आपका कनेक्शन अस्थायी रूप से बाधित हो गया था, और यही कारण है कि आप यह विंडो देख रहे हैं। क्या प्लेबैक फिर से चल रहा है? यह सुनिश्चित करने के लिए कि ',
    'neterr_desc_net_okay2' => ' प्रसारण कर रहा है, आप उनकी Laut.fm उपस्थिति भी देख सकते हैं',
    'neterr_desc_net_okay3' => 'जाँच करें',
    'neterr_console_net_okay' => '✔ कनेक्शन ठीक है।',
    'neterr_desc_net_laut_not_okay1' => '<b>आंशिक इंटरनेट कनेक्शन समस्या</b><hr> हम आपके स्टेशन के लिए laut.fm सर्वर तक नहीं पहुंच सकते हैं। ऐसा हो सकता है कि laut.fm से कुछ या कोई सामग्री लोड नहीं की जा सकती है।',
    'neterr_desc_net_laut_not_okay2' => '',
    'neterr_console_net_laut_not_okay' => '⚠ Laut.fm से स्ट्रीम प्राप्त करते समय कनेक्शन त्रुटि',
    'neterr_desc_net_not_okay1' => '<b>कोई इंटरनेट कनेक्शन नहीं</b><hr>इंटरनेट के सभी कनेक्शन बाधित हो गए थे। इससे प्लेबैक बंद हो गया। यह असंभव है लेकिन संभव है कि प्लेयर को फिर से लोड किए बिना प्लेबैक फिर से शुरू हो सकता है। <br><br> मोबाइल उपकरणों पर, यह त्रुटि नेटवर्क स्विच (उदाहरण के लिए, वाई-फाई से मोबाइल डेटा) के कारण हो सकती है। इस मामले में, आमतौर पर पृष्ठ को फिर से लोड करना मदद करता है।',
    'neterr_desc_net_not_okay2' => '',
    'neterr_console_net_not_okay' => 'सर्वर स्थिति प्राप्त करने में त्रुटि: ',

    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => 'स्टेशन जानकारी',
    'stationinfo_heading' => 'स्टेशन जानकारी',
    'station_summary_heading' => 'स्टेशन के बारे में',
    'station_rich_content_heading' => 'स्टेशन की ओर से',
    'empty_state_title' => 'अभी तक कोई डेटा नहीं',
    'history_loading_desc' => 'ट्रैक इतिहास लोड हो रहा है।',
    'schedule_loading_desc' => 'साप्ताहिक कार्यक्रम लोड हो रहा है।',
    'station_djs_heading' => 'DJ',
    'station_location_heading' => 'स्थान',
    'station_genres_heading' => 'शैलियां',
    'station_top_artists_heading' => 'बार-बार बजाए जाने वाले कलाकार',
    'current_song_lastfm_link' => 'Last.fm पर खोजें',
    'disable_station_accent_label' => 'स्टेशन लोगो से स्वतः एक्सेंट रंग निकालें',
    'stream_via_bot_label' => 'लाइव स्ट्रीम को TrustCenter बॉट के माध्यम से लोड करें (हस्ताक्षरित, लेकिन शुरू होने में धीमा)',
    'song_detail_heading' => 'ट्रैक विवरण',
    'song_detail_back' => 'ट्रैक इतिहास पर वापस',
    'song_detail_lastfm_track' => 'Last.fm पर ट्रैक खोजें',
    'song_detail_lastfm_artist' => 'Last.fm पर कलाकार',
    'song_detail_added' => 'laut.fm में जोड़ा गया',
    'live_by_name_checkbox_label' => 'शो के नाम से भी लाइव स्थिति निर्धारित करें',
    'station_source_suffix' => 'laut.fm पर',
    'station_description_fallback' => 'इस स्टेशन के लिए कोई विवरण उपलब्ध नहीं है।',
    'station_data_unavailable_status' => 'स्टेशन डेटा इस समय उपलब्ध नहीं',
    'station_format_prefix' => 'फॉर्मेट',
    'station_listeners_suffix' => 'श्रोता',
    'station_rank_prefix' => 'रैंक',
);
?>
