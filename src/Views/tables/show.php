<?php
/**
 * Fiche de table.
 * @var array      $table
 * @var array      $host
 * @var array      $tableLanguages
 * @var bool       $isHost
 * @var bool       $isParticipant
 * @var array|null $myApplication
 * @var string|null $eligibilityError
 * @var array      $applications
 * @var array      $participants
 * @var array|null $attendance
 * @var bool       $canEdit
 * @var bool       $canCancel
 * @var array      $reasons
 * @var array      $safety
 * @var string|null $requiredLanguageLabel
 */
use App\Core\Auth;
use App\Core\View;

$me = Auth::user();
$tableId = (int) $table['id'];
$accepted = (int) $table['accepted_count'];
$left = max(0, (int) $table['open_seats'] - $accepted);
$isPast = new DateTimeImmutable($table['starts_at']) <= now();
$myStatus = $myApplication['status'] ?? null;
$attendanceByUser = [];
foreach ($attendance ?? [] as $row) {
    $attendanceByUser[(int) $row['user_id']] = $row;
}
?>
<div class="container page page--narrow">
    <a class="back-link" href="/tables">← Toutes les tables</a>

    <article class="detail jt-reveal">
        <div class="jt-card__head">
            <div class="jt-row">
                <?= intention_badge($table['intention']) ?>
                <?= table_status_badge($table['status']) ?>
            </div>
            <?php if (!$isHost): ?>
                <button type="button" class="jt-btn jt-btn--ghost jt-btn--sm" data-report-type="table_id" data-report-id="<?= $tableId ?>"><?= icon('flag') ?> Signaler</button>
            <?php endif; ?>
        </div>

        <h1 class="page-title detail__title"><?= e($table['restaurant_name']) ?></h1>
        <div class="jt-meta">
            <span><?= icon('calendar') ?> <?= e(format_table_date($table['starts_at'])) ?></span>
            <span><?= icon('pin') ?> <?= e($table['restaurant_address'] . ', ' . $table['restaurant_postal_code'] . ' ' . $table['restaurant_city']) ?></span>
        </div>
        <?php if ($table['is_partner'] && $table['partner_offer']): ?>
            <p class="partner-offer"><span class="jt-badge jt-badge--host">Restaurant partenaire</span> <?= e($table['partner_offer']) ?></p>
        <?php endif; ?>

        <div class="jt-host detail__host">
            <?= avatar($host, 'lg') ?>
            <div>
                <div class="jt-host__name">
                    <span><a href="/membres/<?= (int) $host['id'] ?>"><?= e($host['first_name']) ?></a>, hôte</span>
                    <?php if ($host['identity_status'] === 'verified'): ?><?= verified_badge() ?><?php endif; ?>
                    <?= host_badge((int) $host['hosted_count']) ?>
                </div>
                <?php if ($host['bio']): ?><p class="muted"><?= e(excerpt($host['bio'], 160)) ?></p><?php endif; ?>
            </div>
        </div>

        <?php if ($table['description'] !== ''): ?>
            <p class="jt-quote">« <?= e($table['description']) ?> »</p>
        <?php endif; ?>

        <dl class="facts">
            <?php if ($tableLanguages): ?>
                <div><dt><?= icon('lang') ?> Langues à échanger</dt><dd><?= e(implode(', ', array_column($tableLanguages, 'label'))) ?></dd></div>
            <?php endif; ?>
            <?php if ($table['min_age'] !== null || $table['max_age'] !== null): ?>
                <div><dt>Tranche d'âge</dt><dd>
                    <?php if ($table['min_age'] !== null && $table['max_age'] !== null): ?>De <?= (int) $table['min_age'] ?> à <?= (int) $table['max_age'] ?> ans
                    <?php elseif ($table['min_age'] !== null): ?><?= (int) $table['min_age'] ?> ans et plus
                    <?php else: ?>Jusqu'à <?= (int) $table['max_age'] ?> ans<?php endif; ?>
                </dd></div>
            <?php endif; ?>
            <?php if ($requiredLanguageLabel): ?>
                <div><dt>Langue parlée à table</dt><dd><?= e($requiredLanguageLabel) ?></dd></div>
            <?php endif; ?>
            <div><dt>Addition</dt><dd>Chacun paie sa part et commande à la carte.</dd></div>
        </dl>

        <div class="detail__seats">
            <?= seat_meter((int) $table['total_seats'], (int) $table['open_seats'], $accepted, 'seats') ?>
        </div>

        <?php if ($isParticipant): ?>
            <section class="block" aria-labelledby="who-title">
                <h2 class="block__title" id="who-title">Qui vient dîner ?</h2>
                <ul class="people">
                    <?php foreach ($participants as $i => $p): ?>
                        <li class="person"><?= avatar($p, 'sm', '--i:' . $i) ?>
                            <a href="/membres/<?= (int) $p['id'] ?>"><?= e($p['first_name']) ?></a><?= $p['is_host'] ? ' · hôte' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($table['status'] !== 'cancelled'): ?>
                    <a class="jt-btn jt-btn--secondary" href="/tables/<?= $tableId ?>/chat"><?= icon('chat') ?> Ouvrir le chat de la table</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </article>

    <?php if ($isHost): ?>
        <section class="block" aria-labelledby="apps-title">
            <div class="block__head">
                <h2 class="block__title" id="apps-title">Candidatures</h2>
                <div class="jt-row">
                    <?php if ($canEdit): ?><a class="jt-btn jt-btn--secondary jt-btn--sm" href="/tables/<?= $tableId ?>/modifier">Modifier</a><?php endif; ?>
                    <?php if ($canCancel): ?>
                        <button type="button" class="jt-btn jt-btn--danger jt-btn--sm"
                                data-api-action="/api/tables/<?= $tableId ?>/cancel"
                                data-confirm="Annuler cette table ? Tous les convives seront prévenus.<?= new DateTimeImmutable($table['starts_at']) < now()->modify('+24 hours') && $accepted > 0 ? ' À moins de 24 h, l\'annulation compte comme tardive.' : '' ?>">Annuler la table</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!$canEdit && in_array($table['status'], ['open', 'full'], true) && !$isPast): ?>
                <p class="muted">Moins de 3 h avant la table : tu peux seulement l'annuler.</p>
            <?php endif; ?>

            <?php if ($applications === []): ?>
                <p class="muted">Aucune candidature pour l'instant. Tu recevras un e-mail à chaque nouvelle demande.</p>
            <?php else: ?>
                <div class="jt-stack">
                    <?php foreach ($applications as $app): ?>
                        <?php $state = $app['status'] === 'pending' ? '' : ($app['status'] === 'accepted' ? 'accepted' : 'refused'); ?>
                        <article class="jt-app" <?= $state ? 'data-state="' . $state . '"' : '' ?> data-app-id="<?= (int) $app['id'] ?>" data-seats="#seats">
                            <div class="jt-app__who">
                                <?= avatar(['id' => $app['applicant_id'], 'first_name' => $app['first_name'], 'photo_path' => $app['photo_path']]) ?>
                                <div>
                                    <div class="jt-app__name">
                                        <span><a href="/membres/<?= (int) $app['applicant_id'] ?>"><?= e($app['first_name']) ?></a>, <?= age_from($app['birth_date']) ?> ans</span>
                                        <?php if ($app['identity_status'] === 'verified'): ?><?= verified_badge() ?><?php endif; ?>
                                    </div>
                                    <?php if ($app['languages_summary'] !== ''): ?><p class="jt-app__langs"><?= e($app['languages_summary']) ?></p><?php endif; ?>
                                </div>
                            </div>
                            <p class="jt-app__msg"><?= e($app['message']) ?></p>
                            <div class="jt-app__actions">
                                <button class="jt-btn jt-btn--sm" type="button" data-app-action="accept">Accepter</button>
                                <button class="jt-btn jt-btn--sm jt-btn--secondary" type="button" data-app-action="refuse">Refuser</button>
                                <span class="jt-app__hint">C'est toi qui décides. Pas besoin de te justifier.</span>
                            </div>
                            <div class="jt-app__result jt-app__result--accepted"><?= check_icon() ?> <?= e($app['first_name']) ?> rejoint ta table. Le chat est ouvert.</div>
                            <div class="jt-app__result jt-app__result--refused">Candidature déclinée. <?= e($app['first_name']) ?> reçoit un message neutre.</div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif ($myStatus !== null): ?>
        <section class="block" aria-labelledby="mine-title">
            <h2 class="block__title" id="mine-title">Ma candidature</h2>
            <p>
                <span class="jt-badge <?= $myStatus === 'accepted' ? 'jt-badge--verified' : ($myStatus === 'pending' ? 'jt-badge--pending' : 'jt-badge--full') ?>"><?= e(application_status_label($myStatus)) ?></span>
            </p>
            <?php if ($myStatus === 'pending'): ?>
                <p class="muted">L'hôte te répondra par e-mail. Tu peux retirer ta candidature à tout moment.</p>
            <?php elseif ($myStatus === 'accepted' && !$isPast): ?>
                <p class="muted">
                    <?php if ((int) $myApplication['penalty_free']): ?>La table a été modifiée : tu peux te retirer sans pénalité.
                    <?php else: ?>Retrait gratuit jusqu'à 24 h avant la table. Après, il compte comme annulation tardive.<?php endif; ?>
                </p>
            <?php endif; ?>
            <?php if (in_array($myStatus, ['pending', 'accepted'], true) && !$isPast): ?>
                <button type="button" class="jt-btn jt-btn--secondary" data-api-action="/api/tables/<?= $tableId ?>/withdraw"
                        data-confirm="Retirer ta candidature ?">Retirer ma candidature</button>
            <?php endif; ?>
        </section>
    <?php elseif (!$isPast): ?>
        <section class="block" id="demander" aria-labelledby="apply-title">
            <h2 class="block__title" id="apply-title">Demander une place</h2>
            <?php if ($eligibilityError !== null): ?>
                <p class="notice"><?= e($eligibilityError) ?></p>
                <?php if ($me['identity_status'] !== 'verified'): ?><a class="jt-btn" href="/profil/verification">Vérifier mon identité</a><?php endif; ?>
            <?php else: ?>
                <?= View::partial('partials/safety_note', ['safety' => $safety]) ?>
                <form class="jt-stack apply-form" data-api="/api/tables/<?= $tableId ?>/apply" data-method="POST">
                    <div class="jt-field">
                        <label class="jt-field__label" for="apply-message">Ton petit mot pour <?= e($host['first_name']) ?></label>
                        <textarea class="jt-input jt-textarea" id="apply-message" name="message" rows="4" maxlength="500" required
                                  placeholder="Présente-toi en deux phrases : pourquoi cette table te tente ?"></textarea>
                        <span class="jt-field__help">500 caractères au plus. Ne partage pas ton adresse ni ton numéro.</span>
                        <span class="jt-field__error" role="alert"></span>
                    </div>
                    <p class="form-error" role="alert" hidden></p>
                    <div><button class="jt-btn" type="submit">Demander une place</button></div>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($attendance !== null && $table['status'] !== 'completed'): ?>
        <section class="block" aria-labelledby="att-title">
            <h2 class="block__title" id="att-title">Après le repas</h2>
            <?php if ($isHost): ?>
                <form class="jt-stack" data-api="/api/tables/<?= $tableId ?>/attendance" data-method="POST">
                    <p>Confirme que la table a bien eu lieu et indique qui était présent. Tes points d'hôte sont ajoutés dès qu'un convive confirme aussi.</p>
                    <?php foreach ($participants as $p): if ($p['is_host']) { continue; } ?>
                        <?php $current = $attendanceByUser[(int) $p['id']]['host_confirmed'] ?? 'unknown'; ?>
                        <fieldset class="att-row">
                            <legend><?= e($p['first_name']) ?></legend>
                            <label><input type="radio" name="guests[<?= (int) $p['id'] ?>]" value="present"<?= checked($current !== 'absent') ?>> Présent·e</label>
                            <label><input type="radio" name="guests[<?= (int) $p['id'] ?>]" value="absent"<?= checked($current === 'absent') ?>> Absent·e sans prévenir</label>
                        </fieldset>
                    <?php endforeach; ?>
                    <p class="form-error" role="alert" hidden></p>
                    <div><button class="jt-btn" type="submit">Confirmer la tenue de la table</button></div>
                </form>
            <?php else: ?>
                <?php $mine = $attendanceByUser[(int) $me['id']]['self_confirmed'] ?? 'unknown'; ?>
                <?php if ($mine !== 'unknown'): ?>
                    <p class="muted">Merci, ta réponse est enregistrée (<?= $mine === 'present' ? 'présent·e' : 'absent·e' ?>).</p>
                <?php endif; ?>
                <form class="jt-row" data-api="/api/tables/<?= $tableId ?>/attendance" data-method="POST">
                    <input type="hidden" name="present" value="present">
                    <button class="jt-btn" type="submit">J'étais présent·e</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<?= View::partial('partials/report_dialog', ['reasons' => $reasons]) ?>
