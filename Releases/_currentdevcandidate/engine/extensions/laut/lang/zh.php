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
'lng_title' => '中文',
'extension_title' => 'Laut.fm 扩展程序 for PanPlay',
'extension_credits' => 'Laut.fm 扩展程序 for PanPlay',
'extension_credits_link' => 'https://laut.fm/?from=PanPlay-Extension',

//Topnavbar Linktitel
'trackhistory_navbar_title' => '歌曲历史',
'stationinfo_navbar_title' => ' 关于 ',
'sendeplan_navbar_title' => '节目表',
'playwith_navbar_title' => '更换播放器',

//trackhistory modal
'trackhistory_modal_title' => '歌曲历史',
'current_song' => '当前播放：',
'last_songs' => '之前播放过：',
'current_song_modallink' => '当前播放',

//sendeplan modal
'sendeplan_modal_title' => '节目表',
'today' => '今天',
'mo' => '星期一',
'di' => '星期二',
'mi' => '星期三',
'do' => '星期四',
'fr' => '星期五',
'sa' => '星期六',
'so' => '星期天',
'mo_s' => '周一',
'di_s' => '周二',
'mi_s' => '周三',
'do_s' => '周四',
'fr_s' => '周五',
'sa_s' => '周六',
'so_s' => '周日',
'nospecialshow' => '没有特别节目。',
'sendeplan_laut' => '完整节目表在 laut.fm 上',

//Stationinfo modal
'stationinfo_modal_title' => '关于',

//playwith modal
'playwith_modal_title' => '更换播放器',
'playwith_modal_topdesc' => '您可以在其他服务或外部播放器中打开此流。请选择相应的播放选项。',
'playwith_modal_gcast_topdesc1' => '将“',
'playwith_modal_gcast_topdesc2' => '”传输到支持 Chromecast 或 Google Casting 的设备。请在主屏幕右下角点击 Google Cast 图标 (<i class="fab fa-chromecast"></i>)**',
'directstreamtobrowserdropdown' => '流 URL / 下载流',
'directstreamtobrowserdropdown_option1' => '<span class="badge bg-dark">m3u</span>-流打开 / 下载',
'directstreamtobrowserdropdown_option2' => '<span class="badge bg-dark">pls</span>-流打开 / 下载',
'playwith_modal_bottomnote' => '* 如果您在设备上使用所选服务的终端应用程序（例如 Android 上的 laut.fm 应用），此应用程序可能会拦截对该服务的导航。在这种情况下，流将直接在相关应用程序中打开。',
'playwith_modal_cast_bottomnote1' => '** Google Cast 并非在所有设备或软件上均可用。Linux、Mac 和 Windows 用户需要使用 Chrome 浏览器或基于 Chrome 的浏览器，如 Microsoft Edge、Opera、Brave 或 Vivaldi。在 MacOS 上，可能还会使用官方的 Chromecast 应用。Android 和 iOS 用户可能需要 Google Home 应用。Google Cast 的完整系统要求请查看 ',
'playwith_modal_cast_bottomnote_linktitle' => '这里',

//net error modal
'neterr_modal_title' => '播放错误',
'neterr_desc_net_thinking' => '出了一些问题。分析数据！',
'neterr_desc_net_okay1' => '<b>✔ 连接正常</b><hr> 所有需要的服务器都可以访问。 <hr><i>这可能意味着您的连接暂时中断，因此您看到了此窗口。播放恢复了吗？为了确保 ',
'neterr_desc_net_okay2' => ' 正在发送，您还可以检查他们的 Laut.fm 页面',
'neterr_desc_net_okay3' => '检查',
'neterr_console_net_okay' => '✔ 连接正常。',
'neterr_desc_net_laut_not_okay1' => '<b>互联网连接部分故障</b><hr> 我们无法连接到您电台的 laut.fm 服务器。可能无法加载 laut.fm 的部分或所有内容。',
'neterr_desc_net_laut_not_okay2' => '',
'neterr_console_net_laut_not_okay' => '⚠ 从 Laut.fm 获取流时出现连接错误',
'neterr_desc_net_not_okay1' => '<b>没有互联网连接</b><hr>所有互联网连接均已中断。这导致播放中断。虽然不太可能，但可以在不重新加载播放器的情况下恢复播放。 <br><br> 在移动设备上，这种错误可能会由于网络切换（例如从 Wi-Fi 切换到移动数据）而发生。在这种情况下，重新加载页面通常也会有所帮助。',
'neterr_desc_net_not_okay2' => '',
'neterr_console_net_not_okay' => '获取服务器状态时出错：',


    //PWF app shell (0.3.0.0 Fieldrush) -- added by Claude Code, see AI-HANDOFF.md
    'stationinfo_tab_title' => '电台信息',
    'stationinfo_heading' => '电台信息',
    'station_summary_heading' => '关于该电台',
    'station_rich_content_heading' => '来自电台',
    'empty_state_title' => '暂无数据',
    'history_loading_desc' => '正在加载播放历史。',
    'schedule_loading_desc' => '正在加载每周节目表。',
    'station_djs_heading' => 'DJ',
    'station_location_heading' => '位置',
    'station_genres_heading' => '风格',
    'station_top_artists_heading' => '常播艺人',
    'current_song_lastfm_link' => '在 Last.fm 上搜索',
    'disable_station_accent_label' => '禁用由电台标志自动提取的强调色',
    'stream_via_bot_label' => '通过 TrustCenter 机器人加载直播流（已签名，但启动较慢）',
    'song_detail_heading' => '曲目详情',
    'song_detail_back' => '返回曲目历史',
    'song_detail_lastfm_track' => '在 Last.fm 上查找曲目',
    'song_detail_lastfm_artist' => 'Last.fm 上的艺术家',
    'song_detail_added' => '已添加到 laut.fm',
    'live_by_name_checkbox_label' => '也根据节目名称推断直播状态',
    'station_source_suffix' => '（laut.fm）',
    'station_description_fallback' => '该电台暂无介绍。',
    'station_data_unavailable_status' => '电台数据暂不可用',
    'station_format_prefix' => '类型',
    'station_listeners_suffix' => '位听众',
    'station_rank_prefix' => '排名',
);
?>
