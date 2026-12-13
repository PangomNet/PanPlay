<?php
declare(strict_types=1);

if (!isset($primaryViews['history'])) {
    return;
}
?>
<section class="panplay-view pwf-content-section" data-panplay-view-panel="history"<?= hiddenView('history', $view) ?>>
    <div class="pwf-section-heading"><h1><?= h($allViewLabels['history']) ?></h1></div>
    <div class="panplay-data-list" data-panplay-history>
        <div class="pwf-empty-state">
            <h2><?= h($et('empty_state_title', 'Noch keine Daten')) ?></h2>
            <p><?= h($et('history_loading_desc', 'Die Titelhistorie wird geladen.')) ?></p>
        </div>
    </div>
</section>
<section class="panplay-view pwf-content-section panplay-song-detail" data-panplay-view-panel="song" hidden>
    <p><button class="pwf-button pwf-button--quiet" type="button" data-panplay-song-back>← <?= h($et('song_detail_back', 'Zurück zur Titelhistorie')) ?></button></p>
    <div class="pwf-section-heading"><h1><?= h($allViewLabels['song'] ?? 'Titeldetails') ?></h1></div>
    <div class="panplay-current-detail">
        <div class="panplay-file-art"><img data-panplay-song-art alt="" hidden><span data-panplay-song-art-fallback aria-hidden="true">♪</span></div>
        <div>
            <h2 data-panplay-song-title></h2>
            <p class="panplay-current-artist" data-panplay-song-artist></p>
            <dl class="panplay-facts" data-panplay-song-facts></dl>
            <div class="panplay-link-row" data-panplay-song-links></div>
        </div>
    </div>
</section>
