<?php
/* This file is part of Jeedom. */

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
    include_file('desktop', '404', 'php');
    die();
}
?>
<form class="form-horizontal">
    <fieldset>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Email compte Ecovacs}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Adresse email de votre compte Ecovacs}}"></i></sup>
            </label>
            <div class="col-md-4">
                <input type="text" class="configKey form-control" data-l1key="login" placeholder="votre@email.com">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Mot de passe Ecovacs}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Mot de passe de votre compte Ecovacs}}"></i></sup>
            </label>
            <div class="col-md-4">
                <input type="password" class="configKey form-control" data-l1key="password">
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Pays}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Pays associé à votre compte Ecovacs}}"></i></sup>
            </label>
            <div class="col-md-3">
                <select class="configKey form-control" data-l1key="country">
                    <option value="FR">France (FR)</option>
                    <option value="BE">Belgique (BE)</option>
                    <option value="CH">Suisse (CH)</option>
                    <option value="DE">Allemagne (DE)</option>
                    <option value="ES">Espagne (ES)</option>
                    <option value="IT">Italie (IT)</option>
                    <option value="NL">Pays-Bas (NL)</option>
                    <option value="GB">Royaume-Uni (GB)</option>
                    <option value="US">États-Unis (US)</option>
                    <option value="CA">Canada (CA)</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Continent (serveur MQTT)}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Continent du serveur MQTT Ecovacs : eu (Europe), na (Amérique du Nord), as (Asie)}}"></i></sup>
            </label>
            <div class="col-md-3">
                <select class="configKey form-control" data-l1key="continent">
                    <option value="eu">Europe (eu)</option>
                    <option value="na">Amérique du Nord (na)</option>
                    <option value="as">Asie (as)</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{Port socket démon}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Port TCP utilisé pour la communication entre Jeedom et le démon (défaut : 55009)}}"></i></sup>
            </label>
            <div class="col-md-2">
                <input type="number" class="configKey form-control" data-l1key="socketport" placeholder="55009">
            </div>
        </div>
    </fieldset>
    <fieldset>
        <legend><i class="fas fa-shield-alt"></i> {{Vérification de l'appareil Ecovacs}}</legend>
        <?php
        $acc = config::byKey('account_credentials', 'ecovacs', '');
        $verified = is_array($acc) && !empty($acc['access_token']) && isset($acc['login']) && $acc['login'] === config::byKey('login', 'ecovacs');
        ?>
        <div class="form-group">
            <label class="col-md-4 control-label">{{État}}</label>
            <div class="col-md-6" style="padding-top:7px;">
                <?php if ($verified) { ?>
                    <span class="label label-success">{{Jeton mémorisé}}<?php echo !empty($acc['date']) ? ' (' . $acc['date'] . ')' : ''; ?></span>
                <?php } else { ?>
                    <span class="label label-warning">{{Aucun jeton : à faire seulement si le démon affiche « Please update to the latest version » (code 1013)}}</span>
                <?php } ?>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{1. Recevoir un code par e-mail}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Sauvegardez d'abord l'email, le mot de passe et le pays}}"></i></sup>
            </label>
            <div class="col-md-4">
                <a class="btn btn-primary" id="bt_ecovacsSendCode"><i class="fas fa-envelope"></i> {{Envoyer le code}}</a>
            </div>
        </div>
        <div class="form-group">
            <label class="col-md-4 control-label">{{2. Code reçu par e-mail}}</label>
            <div class="col-md-2">
                <input type="text" class="form-control" id="in_ecovacsVerifyCode" autocomplete="one-time-code" placeholder="123456">
            </div>
            <div class="col-md-2">
                <a class="btn btn-success" id="bt_ecovacsVerify"><i class="fas fa-check"></i> {{Valider}}</a>
            </div>
        </div>
    </fieldset>
</form>

<script>
(function() {
    function ecovacsVerifyCall(data, btn, okMsg) {
        var label = btn.innerHTML;
        btn.classList.add('disabled');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        var done = function() { btn.classList.remove('disabled'); btn.innerHTML = label; };
        var alertMsg = function(msg, lvl) {
            if (typeof jeedomUtils !== 'undefined' && jeedomUtils.showAlert) jeedomUtils.showAlert({message: msg, level: lvl});
            else alert(msg);
        };
        var url = 'plugins/ecovacs/core/ajax/ecovacs.ajax.php';
        // domUtils.ajax (core Jeedom 4.4+) ajoute automatiquement le jeton de session Jeedom
        if (typeof domUtils !== 'undefined' && typeof domUtils.ajax === 'function') {
            domUtils.ajax({
                type: 'POST', url: url, data: data, dataType: 'json', global: false,
                error: function(request, status, error) { done(); alertMsg('Erreur : ' + (error || status), 'danger'); },
                success: function(r) {
                    done();
                    if (r.state !== 'ok') alertMsg(r.result, 'danger');
                    else alertMsg(typeof okMsg === 'function' ? okMsg(r.result) : okMsg, 'success');
                }
            });
            return;
        }
        fetch(url, {method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest'}})
        .then(function(resp) { return resp.text().then(function(t) { return {status: resp.status, text: t}; }); })
        .then(function(res) {
            var r = null;
            try { r = JSON.parse(res.text); } catch (e) {}
            if (r === null) {
                alertMsg('Réponse vide ou invalide (HTTP ' + res.status + ') : ' + (res.text.substring(0, 300) || 'vide, voir le log http.error'), 'danger');
            } else if (r.state !== 'ok') {
                alertMsg(r.result, 'danger');
            } else {
                alertMsg(typeof okMsg === 'function' ? okMsg(r.result) : okMsg, 'success');
            }
        })
        .catch(function(e) { alertMsg(String(e), 'danger'); })
        .finally(done);
    }
    document.getElementById('bt_ecovacsSendCode').addEventListener('click', function() {
        ecovacsVerifyCall({action: 'sendVerifyCode'}, this, function(res) {
            if (res === 'not_required') return '{{Ecovacs accepte la connexion : aucune vérification nécessaire (jeton mémorisé)}}';
            return '{{Code envoyé : regardez vos e-mails (et les spams)}}';
        });
    });
    document.getElementById('bt_ecovacsVerify').addEventListener('click', function() {
        var code = document.getElementById('in_ecovacsVerifyCode').value.trim();
        if (code === '') {
            jeedomUtils.showAlert({message: '{{Saisissez le code reçu par e-mail}}', level: 'warning'});
            return;
        }
        ecovacsVerifyCall({action: 'verifyDevice', code: code}, this, '{{Appareil vérifié, démon redémarré}}');
    });
})();
</script>