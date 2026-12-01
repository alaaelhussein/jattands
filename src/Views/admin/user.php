<?php
/**
 * @var array  $member
 * @var string $languages
 * @var array  $hosted
 * @var array  $applications
 * @var array  $reports
 * @var bool   $isSelf
 */
use App\Core\View;
use App\Models\Report;

$id = (int) $member['id'];
?>
<div class="container page">
    <a class="back-link" href="/admin/users">← Utilisateurs</a>
    <?= View::partial('admin/_nav', ['section' => 'users']) ?>

    <section class="block">
        <div class="jt-host">
            <?= avatar($member, 'lg') ?>
            <div>
                <h1 class="page-title detail__title"><?= e($member['first_name']) ?>, <?= age_from($member['birth_date']) ?> ans</h1>
                <p class="muted"><?= e($member['email']) ?> · <?= e($member['city']) ?> · inscrit le <?= e(format_day($member['created_at'])) ?></p>
                <div class="jt-row">
                    <span class="jt-badge <?= $member['status'] === 'active' ? 'jt-badge--open' : 'jt-badge--error' ?>"><?= e($member['status']) ?></span>
                    <span class="jt-badge"><?= e('Identité : ' . $member['identity_status']) ?></span>
                    <?php if ($member['role'] === 'admin'): ?><span class="jt-badge jt-badge--host">admin</span><?php endif; ?>
                    <span class="jt-badge"><?= $member['email_verified_at'] ? 'E-mail confirmé' : 'E-mail non confirmé' ?></span>
                </div>
            </div>
        </div>
        <?php if ($member['bio']): ?><p class="jt-quote">« <?= e($member['bio']) ?> »</p><?php endif; ?>
        <p class="muted"><?= e($languages) ?></p>
        <dl class="stats-row">
            <div><dt>Points</dt><dd><?= (int) $member['host_points'] ?></dd></div>
            <div><dt>Tables tenues</dt><dd><?= (int) $member['hosted_count'] ?></dd></div>
            <div><dt>Présences</dt><dd><?= (int) $member['attended_count'] ?></dd></div>
            <div><dt>Annulations tardives</dt><dd><?= (int) $member['late_cancel_count'] ?></dd></div>
            <div><dt>Absences</dt><dd><?= (int) $member['no_show_count'] ?></dd></div>
        </dl>
    </section>

    <?php if (!$isSelf): ?>
        <section class="block">
            <h2 class="block__title">Actions</h2>
            <form class="jt-stack" data-api="/api/admin/users/<?= $id ?>/suspend" data-method="POST">
                <input type="hidden" name="action" value="warn">
                <div class="jt-field">
                    <label class="jt-field__label" for="warn-msg">Avertir (message envoyé au membre)</label>
                    <textarea class="jt-input jt-textarea" id="warn-msg" name="message" rows="2" maxlength="500"></textarea>
                </div>
                <div><button class="jt-btn jt-btn--secondary jt-btn--sm" type="submit">Envoyer l'avertissement</button></div>
            </form>
            <div class="jt-row admin-actions">
                <?php if ($member['status'] === 'active'): ?>
                    <button class="jt-btn jt-btn--secondary" type="button" data-api-action="/api/admin/users/<?= $id ?>/suspend" data-body='{"action":"suspend"}'
                            data-confirm="Suspendre ce compte ? Ses sessions sont coupées et ses tables ouvertes annulées.">Suspendre</button>
                    <button class="jt-btn jt-btn--danger" type="button" data-api-action="/api/admin/users/<?= $id ?>/suspend" data-body='{"action":"ban"}'
                            data-confirm="Bannir définitivement ce compte ?">Bannir</button>
                <?php else: ?>
                    <button class="jt-btn" type="button" data-api-action="/api/admin/users/<?= $id ?>/suspend" data-body='{"action":"reactivate"}'
                            data-confirm="Réactiver ce compte ?">Réactiver</button>
                <?php endif; ?>
                <button class="jt-btn jt-btn--danger" type="button" data-open-dialog="delete-user-dialog">Supprimer le compte</button>
            </div>
        </section>
    <?php else: ?>
        <p class="notice">C'est ton compte : tu ne peux pas te suspendre, te rétrograder ni te supprimer d'ici.</p>
    <?php endif; ?>

    <div class="split">
        <section class="block">
            <h2 class="block__title">Tables hébergées</h2>
            <ul class="plain-list">
                <?php foreach ($hosted as $t): ?>
                    <li><a href="/tables/<?= (int) $t['id'] ?>"><?= e($t['restaurant_name']) ?></a> · <?= e(format_table_date($t['starts_at'])) ?> · <?= e($t['status']) ?></li>
                <?php endforeach; ?>
                <?php if ($hosted === []): ?><li class="muted">Aucune.</li><?php endif; ?>
            </ul>
        </section>
        <section class="block">
            <h2 class="block__title">Candidatures</h2>
            <ul class="plain-list">
                <?php foreach ($applications as $a): ?>
                    <li><a href="/tables/<?= (int) $a['table_id'] ?>"><?= e($a['restaurant_name']) ?></a> · <?= e(application_status_label($a['status'])) ?></li>
                <?php endforeach; ?>
                <?php if ($applications === []): ?><li class="muted">Aucune.</li><?php endif; ?>
            </ul>
        </section>
    </div>

    <section class="block">
        <h2 class="block__title">Signalements reçus</h2>
        <ul class="plain-list">
            <?php foreach ($reports as $r): ?>
                <li><?= e(Report::REASONS[$r['reason']] ?? $r['reason']) ?> · <?= e(Report::STATUSES[$r['status']] ?? $r['status']) ?> · <?= e(format_day($r['created_at'])) ?><?= $r['details'] ? ' — ' . e(excerpt($r['details'], 120)) : '' ?></li>
            <?php endforeach; ?>
            <?php if ($reports === []): ?><li class="muted">Aucun.</li><?php endif; ?>
        </ul>
    </section>
</div>

<?php if (!$isSelf): ?>
<dialog class="dialog" id="delete-user-dialog" aria-labelledby="del-title">
    <form class="jt-stack" data-api="/api/admin/users/<?= $id ?>" data-method="DELETE">
        <h2 class="dialog__title" id="del-title">Supprimer le compte de <?= e($member['first_name']) ?></h2>
        <p>Profil, photo, messages et candidatures seront effacés ; les tables à venir annulées. Action définitive.</p>
        <div class="jt-field">
            <label class="jt-field__label" for="confirm">Recopie le prénom « <?= e($member['first_name']) ?> » pour confirmer</label>
            <input class="jt-input" id="confirm" name="confirm" required autocomplete="off">
            <span class="jt-field__error" role="alert"></span>
        </div>
        <p class="form-error" role="alert" hidden></p>
        <div class="jt-row">
            <button class="jt-btn jt-btn--danger" type="submit">Supprimer définitivement</button>
            <button class="jt-btn jt-btn--ghost" type="button" data-dialog-close>Annuler</button>
        </div>
    </form>
</dialog>
<?php endif; ?>
