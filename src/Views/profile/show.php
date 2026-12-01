<?php
/**
 * Profil d'un membre vu par les autres. Jamais l'e-mail, la date de naissance ni les compteurs de fiabilité.
 * @var array       $member
 * @var array       $profile
 * @var bool        $isSelf
 * @var bool        $iBlocked
 * @var string|null $badge
 * @var array       $reasons
 */
use App\Core\View;
?>
<div class="container page page--narrow">
    <a class="back-link" href="/tables" data-back>← Retour</a>
    <article class="detail jt-reveal">
        <div class="jt-card__head">
            <div class="jt-host">
                <?= avatar($member, 'lg') ?>
                <div>
                    <h1 class="page-title detail__title"><?= e($profile['first_name']) ?>, <?= (int) $profile['age'] ?> ans</h1>
                    <div class="jt-row">
                        <?php if ($profile['verified']): ?><?= verified_badge() ?><?php endif; ?>
                        <?= host_badge($profile['hosted_count']) ?>
                        <?php if ($badge): ?><span class="jt-badge jt-badge--eat"><?= e($badge) ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="jt-meta">
            <span><?= icon('pin') ?> <?= e($profile['city']) ?></span>
            <?php if ($profile['origin_label']): ?><span>Origine : <?= e($profile['origin_label']) ?></span><?php endif; ?>
        </div>

        <?php if ($profile['bio']): ?><p class="jt-quote">« <?= e($profile['bio']) ?> »</p><?php endif; ?>

        <dl class="facts">
            <?php if ($profile['languages']['spoken']): ?>
                <div><dt><?= icon('lang') ?> Parle</dt><dd>
                    <?= e(implode(', ', array_map(static fn (array $l): string => $l['label'] . ' (' . level_label($l['level']) . ')', $profile['languages']['spoken']))) ?>
                </dd></div>
            <?php endif; ?>
            <?php if ($profile['languages']['learning']): ?>
                <div><dt>Veut pratiquer</dt><dd><?= e(implode(', ', array_column($profile['languages']['learning'], 'label'))) ?></dd></div>
            <?php endif; ?>
        </dl>

        <?php if ($isSelf): ?>
            <a class="jt-btn jt-btn--secondary" href="/profil">Modifier mon profil</a>
        <?php else: ?>
            <div class="jt-row">
                <button type="button" class="jt-btn jt-btn--ghost jt-btn--sm" data-report-type="reported_user_id" data-report-id="<?= (int) $member['id'] ?>"><?= icon('flag') ?> Signaler</button>
                <button type="button" class="jt-btn jt-btn--ghost jt-btn--sm" data-api-action="/api/blocks/<?= (int) $member['id'] ?>"
                        data-confirm="<?= $iBlocked ? 'Débloquer ce membre ?' : 'Bloquer ce membre ? Vous ne verrez plus vos profils ni vos tables.' ?>"><?= $iBlocked ? 'Débloquer' : 'Bloquer' ?></button>
            </div>
        <?php endif; ?>
    </article>
</div>
<?= View::partial('partials/report_dialog', ['reasons' => $reasons]) ?>
