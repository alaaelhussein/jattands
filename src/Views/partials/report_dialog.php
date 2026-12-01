<?php
/**
 * Fenêtre de signalement, ouverte par un bouton [data-report-type][data-report-id].
 * @var array $reasons
 */
?>
<dialog class="dialog" id="report-dialog" aria-labelledby="report-title">
    <form class="jt-stack" data-api="/api/reports" data-method="POST" data-close-dialog>
        <h2 class="dialog__title" id="report-title">Signaler</h2>
        <p class="muted">Ton signalement reste confidentiel. L'équipe de modération le traite rapidement.</p>
        <input type="hidden" name="" value="" data-report-target>
        <div class="jt-field">
            <label class="jt-field__label" for="report-reason">Motif</label>
            <select class="jt-input" id="report-reason" name="reason" required>
                <option value="">Choisis un motif</option>
                <?php foreach ($reasons as $value => $label): ?>
                    <option value="<?= e($value) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="jt-field__error" role="alert"></span>
        </div>
        <div class="jt-field">
            <label class="jt-field__label" for="report-details">Détails <span class="jt-field__opt">(facultatif)</span></label>
            <textarea class="jt-input jt-textarea" id="report-details" name="details" maxlength="1000" rows="4"></textarea>
            <span class="jt-field__error" role="alert"></span>
        </div>
        <p class="form-error" role="alert" hidden></p>
        <div class="jt-row">
            <button class="jt-btn" type="submit">Envoyer le signalement</button>
            <button class="jt-btn jt-btn--ghost" type="button" data-dialog-close>Annuler</button>
        </div>
    </form>
</dialog>
