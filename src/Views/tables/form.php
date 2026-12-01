<?php
/**
 * Publier ou modifier une table.
 * @var array|null $table
 * @var array      $tableLanguages codes
 * @var array      $restaurants
 * @var array      $languages
 */
$editing = $table !== null;
$start = $editing ? new DateTimeImmutable($table['starts_at']) : null;
$minDate = now()->format('Y-m-d');
$maxDate = now()->modify('+60 days')->format('Y-m-d');
?>
<div class="container page page--narrow">
    <a class="back-link" href="<?= $editing ? '/tables/' . (int) $table['id'] : '/tables' ?>">← Retour</a>
    <h1 class="page-title"><?= $editing ? 'Modifier ma table' : 'Publier ma table' ?></h1>
    <p class="muted">
        <?= $editing
            ? 'Restaurant, date, heure et petit mot se modifient jusqu\'à 3 h avant. Les convives acceptés sont prévenus et peuvent se retirer sans pénalité.'
            : 'Réserve d\'abord ta table au restaurant, puis publie-la ici avec les places que tu veux ouvrir.' ?>
    </p>

    <form class="form-card jt-stack" id="table-form"
          data-api="<?= $editing ? '/api/tables/' . (int) $table['id'] : '/api/tables' ?>"
          data-method="<?= $editing ? 'PUT' : 'POST' ?>" novalidate>

        <div class="jt-field">
            <label class="jt-field__label" for="restaurant_id">Restaurant</label>
            <select class="jt-input" id="restaurant_id" name="restaurant_id" required>
                <option value="">Choisis le restaurant où tu as réservé</option>
                <?php foreach ($restaurants as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"<?= selected($editing && (int) $table['restaurant_id'] === (int) $r['id']) ?>>
                        <?= e($r['name'] . ' — ' . $r['address'] . ', ' . $r['city']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="jt-field__help">Toujours un restaurant, un lieu public. Il manque le tien ? <button type="button" class="link-button" data-open-dialog="restaurant-dialog">Propose-le</button>.</span>
            <span class="jt-field__error" role="alert"></span>
        </div>

        <div class="form-grid">
            <div class="jt-field">
                <label class="jt-field__label" for="date">Date</label>
                <input class="jt-input" type="date" id="date" name="date" required min="<?= $minDate ?>" max="<?= $maxDate ?>"
                       value="<?= $start ? $start->format('Y-m-d') : '' ?>">
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="time">Heure</label>
                <input class="jt-input" type="time" id="time" name="time" required step="300" value="<?= $start ? $start->format('H:i') : '19:30' ?>">
                <span class="jt-field__error" role="alert"></span>
            </div>
        </div>
        <p class="jt-field__help">Au moins 2 h après la publication, et au plus 60 jours à l'avance.</p>

        <?php if (!$editing): ?>
            <div class="form-grid">
                <div class="jt-field">
                    <label class="jt-field__label" for="total_seats">Taille de la table (toi compris)</label>
                    <select class="jt-input" id="total_seats" name="total_seats">
                        <?php for ($n = 2; $n <= 8; $n++): ?>
                            <option value="<?= $n ?>"<?= selected($n === 4) ?>><?= $n ?> personnes</option>
                        <?php endfor; ?>
                    </select>
                    <span class="jt-field__error" role="alert"></span>
                </div>
                <div class="jt-field">
                    <label class="jt-field__label" for="open_seats">Places ouvertes</label>
                    <select class="jt-input" id="open_seats" name="open_seats">
                        <?php for ($n = 1; $n <= 5; $n++): ?>
                            <option value="<?= $n ?>"<?= selected($n === 2) ?>><?= plural($n, 'place', 'places') ?></option>
                        <?php endfor; ?>
                    </select>
                    <span class="jt-field__help">Les autres places sont pour toi et tes proches.</span>
                    <span class="jt-field__error" role="alert"></span>
                </div>
            </div>

            <fieldset class="jt-field">
                <legend class="jt-field__label">Intention de la table</legend>
                <div class="choice-row">
                    <label class="choice"><input type="radio" name="intention" value="eat" checked> <span class="jt-badge jt-badge--eat">Juste manger</span></label>
                    <label class="choice"><input type="radio" name="intention" value="language_exchange"> <span class="jt-badge jt-badge--lang">Échange de langues</span></label>
                </div>
                <span class="jt-field__error" role="alert"></span>
            </fieldset>

            <fieldset class="jt-field" id="languages-field" hidden>
                <legend class="jt-field__label">Langues à échanger</legend>
                <div class="chip-list">
                    <?php foreach ($languages as $lang): ?>
                        <label class="chip"><input type="checkbox" name="languages[]" value="<?= e($lang['code']) ?>"<?= checked(in_array($lang['code'], $tableLanguages, true)) ?>> <?= e($lang['label']) ?></label>
                    <?php endforeach; ?>
                </div>
                <span class="jt-field__error" role="alert"></span>
            </fieldset>

            <fieldset class="jt-field">
                <legend class="jt-field__label">Filtres <span class="jt-field__opt">(facultatifs)</span></legend>
                <p class="jt-field__help">Seuls l'âge et la langue peuvent filtrer les candidats. Aucun autre critère n'est possible.</p>
                <div class="form-grid form-grid--3">
                    <div class="jt-field">
                        <label class="jt-field__label" for="min_age">Âge minimum</label>
                        <input class="jt-input" type="number" id="min_age" name="min_age" min="18" max="99" inputmode="numeric" placeholder="18">
                        <span class="jt-field__error" role="alert"></span>
                    </div>
                    <div class="jt-field">
                        <label class="jt-field__label" for="max_age">Âge maximum</label>
                        <input class="jt-input" type="number" id="max_age" name="max_age" min="18" max="99" inputmode="numeric" placeholder="99">
                        <span class="jt-field__error" role="alert"></span>
                    </div>
                    <div class="jt-field">
                        <label class="jt-field__label" for="required_language">Langue parlée exigée</label>
                        <select class="jt-input" id="required_language" name="required_language">
                            <option value="">Aucune</option>
                            <?php foreach ($languages as $lang): ?>
                                <option value="<?= e($lang['code']) ?>"><?= e($lang['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="jt-field__error" role="alert"></span>
                    </div>
                </div>
            </fieldset>
        <?php endif; ?>

        <div class="jt-field">
            <label class="jt-field__label" for="description">Ton petit mot <span class="jt-field__opt">(facultatif)</span></label>
            <textarea class="jt-input jt-textarea" id="description" name="description" rows="3" maxlength="500"
                      placeholder="« J'aimerais pratiquer mon allemand autour d'une tarte flambée. »"><?= $editing ? e($table['description']) : '' ?></textarea>
            <span class="jt-field__help">Parle à la première personne : c'est la voix de ta table.</span>
            <span class="jt-field__error" role="alert"></span>
        </div>

        <?php if (!$editing): ?>
            <div class="jt-field">
                <label class="check-line"><input type="checkbox" name="reservation_confirmed" value="1" required> J'ai réservé cette table au restaurant.</label>
                <span class="jt-field__error" role="alert"></span>
            </div>
        <?php endif; ?>

        <p class="form-error" role="alert" hidden></p>
        <div class="jt-row">
            <button class="jt-btn" type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Publier ma table' ?></button>
            <a class="jt-btn jt-btn--ghost" href="<?= $editing ? '/tables/' . (int) $table['id'] : '/tables' ?>">Annuler</a>
        </div>
    </form>
</div>

<dialog class="dialog" id="restaurant-dialog" aria-labelledby="restaurant-title">
    <form class="jt-stack" data-api="/api/restaurants" data-method="POST" data-close-dialog>
        <h2 class="dialog__title" id="restaurant-title">Proposer un restaurant</h2>
        <p class="muted">Il apparaîtra dans la liste après validation par l'équipe.</p>
        <div class="jt-field">
            <label class="jt-field__label" for="r-name">Nom</label>
            <input class="jt-input" id="r-name" name="name" maxlength="120" required>
            <span class="jt-field__error" role="alert"></span>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="r-address">Adresse</label>
            <input class="jt-input" id="r-address" name="address" maxlength="190" required>
            <span class="jt-field__error" role="alert"></span>
        </div>
        <div class="form-grid">
            <div class="jt-field">
                <label class="jt-field__label" for="r-postal">Code postal</label>
                <input class="jt-input" id="r-postal" name="postal_code" inputmode="numeric" maxlength="5" required>
                <span class="jt-field__error" role="alert"></span>
            </div>
            <div class="jt-field">
                <label class="jt-field__label" for="r-city">Ville</label>
                <input class="jt-input" id="r-city" name="city" value="Mulhouse" maxlength="80">
                <span class="jt-field__error" role="alert"></span>
            </div>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="r-website">Site web <span class="jt-field__opt">(facultatif)</span></label>
            <input class="jt-input" id="r-website" name="website" type="url" maxlength="190" placeholder="https://">
            <span class="jt-field__error" role="alert"></span>
        </div>
        <p class="form-error" role="alert" hidden></p>
        <div class="jt-row">
            <button class="jt-btn" type="submit">Proposer ce restaurant</button>
            <button class="jt-btn jt-btn--ghost" type="button" data-dialog-close>Fermer</button>
        </div>
    </form>
</dialog>
