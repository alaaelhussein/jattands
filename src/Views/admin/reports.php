<?php
/**
 * @var array  $items
 * @var string $status
 */
use App\Core\View;
use App\Models\Report;
?>
<div class="container page">
    <h1 class="page-title">Signalements</h1>
    <?= View::partial('admin/_nav', ['section' => 'reports']) ?>
    <nav class="jt-row filter-links" aria-label="Filtrer par statut">
        <a class="jt-btn jt-btn--ghost jt-btn--sm" href="/admin/reports"<?= $status === '' ? ' aria-current="page"' : '' ?>>Tous</a>
        <?php foreach (Report::STATUSES as $k => $l): ?>
            <a class="jt-btn jt-btn--ghost jt-btn--sm" href="/admin/reports?status=<?= $k ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($items === []): ?><p class="empty">Aucun signalement.</p><?php endif; ?>

    <div class="jt-stack">
        <?php foreach ($items as $r): $id = (int) $r['id']; ?>
            <article class="block report report--<?= e($r['status']) ?>">
                <div class="block__head">
                    <div>
                        <h2 class="block__title"><?= e(Report::REASONS[$r['reason']] ?? $r['reason']) ?></h2>
                        <p class="muted">
                            #<?= $id ?> · <?= e(format_time($r['created_at'])) ?> ·
                            par <?= $r['reporter_id'] ? e($r['reporter_name'] ?? 'compte supprimé') : 'le système (fiabilité)' ?>
                            <?php if ($r['reported_user_id']): ?> · concerne <a href="/admin/users/<?= (int) $r['reported_user_id'] ?>"><?= e($r['reported_name'] ?? 'membre') ?></a><?php endif; ?>
                            <?php if ($r['table_id']): ?> · <a href="/tables/<?= (int) $r['table_id'] ?>">table #<?= (int) $r['table_id'] ?></a><?php endif; ?>
                        </p>
                    </div>
                    <span class="jt-badge <?= in_array($r['status'], ['open', 'reviewing'], true) ? 'jt-badge--pending' : 'jt-badge--full' ?>"><?= e(Report::STATUSES[$r['status']]) ?></span>
                </div>
                <?php if ($r['details']): ?><p><?= nl2br(e($r['details'])) ?></p><?php endif; ?>
                <?php if ($r['message_content'] !== null): ?><blockquote class="jt-app__msg">Message signalé : <?= e($r['message_content']) ?></blockquote><?php endif; ?>
                <?php if ($r['resolution_note']): ?><p class="muted">Note (<?= e($r['admin_name'] ?? 'admin') ?>) : <?= e($r['resolution_note']) ?></p><?php endif; ?>

                <form class="jt-stack" data-api="/api/admin/reports/<?= $id ?>" data-method="POST">
                    <div class="form-grid">
                        <div class="jt-field">
                            <label class="jt-field__label" for="st-<?= $id ?>">Statut</label>
                            <select class="jt-input" id="st-<?= $id ?>" name="status">
                                <?php foreach (Report::STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= selected($r['status'] === $k) ?>><?= $l ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="jt-field">
                            <label class="jt-field__label" for="note-<?= $id ?>">Note de résolution</label>
                            <input class="jt-input" id="note-<?= $id ?>" name="resolution_note" maxlength="1000" placeholder="Action prise, contexte…">
                        </div>
                    </div>
                    <p class="form-error" role="alert" hidden></p>
                    <div class="jt-row">
                        <button class="jt-btn jt-btn--secondary jt-btn--sm" type="submit">Enregistrer</button>
                        <?php if ($r['reported_user_id']): ?><a class="jt-btn jt-btn--ghost jt-btn--sm" href="/admin/users/<?= (int) $r['reported_user_id'] ?>">Agir sur le compte</a><?php endif; ?>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</div>
