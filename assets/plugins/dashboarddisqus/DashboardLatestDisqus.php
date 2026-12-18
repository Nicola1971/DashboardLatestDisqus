<?php
/**
 * DashboardLatestDisqus
 * Widget dashboard: ultimi commenti Disqus del forum configurato.
 * Compatibile PHP 8.x, Evolution CMS 1.4.x e 3.x.
 * credits: https://github.com/bachors/jQuery-disqus-widget
 */
global $_lang;
if (!isset($modx) || !is_object($modx)) {
    return;
}
$e = &$modx->event;
if (!in_array($e->name, array('OnManagerWelcomePrerender', 'OnManagerWelcomeHome'), true)) {
    return;
}

/* ---------- proprietà con default (config salvate con versioni vecchie) ---------- */
$wdgVisibility = isset($wdgVisibility) ? trim((string)$wdgVisibility) : 'All';
$ThisRole      = isset($ThisRole) ? trim((string)$ThisRole) : '';
$ThisUser      = isset($ThisUser) ? trim((string)$ThisUser) : '';
$wdgTitle      = isset($wdgTitle) ? (string)$wdgTitle : 'Disqus';
$wdgicon       = isset($wdgicon) ? (string)$wdgicon : 'fa-comments';
$wdgposition   = isset($wdgposition) ? (int)$wdgposition : 1;
$wdgsizex      = isset($wdgsizex) ? (int)$wdgsizex : 6;
$wdgsizex      = ($wdgsizex >= 1 && $wdgsizex <= 12) ? $wdgsizex : 6;
$DisqusDomain  = isset($DisqusDomain) ? trim((string)$DisqusDomain) : '';
$DisqusApiKey  = isset($DisqusApiKey) ? trim((string)$DisqusApiKey) : '';
$num_items     = isset($num_items) ? (int)$num_items : 5;
$num_items     = max(1, min(100, $num_items)); // limite API Disqus: 100
$HeadBG        = isset($HeadBG) ? trim((string)$HeadBG) : '';
$HeadColor     = isset($HeadColor) ? trim((string)$HeadColor) : '';
$BodyBG        = isset($BodyBG) ? trim((string)$BodyBG) : '';
$BodyColor     = isset($BodyColor) ? trim((string)$BodyColor) : '';
$BodyHeight    = isset($BodyHeight) ? (int)$BodyHeight : 200;
$BodyHeight    = ($BodyHeight > 0) ? $BodyHeight : 200;

/* ---------- visibilità ---------- */
$role = (string)($_SESSION['mgrRole'] ?? '');
$user = (string)($_SESSION['mgrShortname'] ?? '');
$show = true;
switch ($wdgVisibility) {
    case 'AdminOnly':     $show = ((int)$role === 1); break;
    case 'AdminExcluded': $show = ((int)$role !== 1); break;
    case 'ThisRoleOnly':  $show = ($role === $ThisRole); break;
    case 'ThisUserOnly':  $show = ($user === $ThisUser); break;
}
if (!$show) {
    return;
}

$charset = $modx->config['modx_charset'] ?? 'UTF-8';
$h = function ($s) use ($charset) {
    return htmlspecialchars((string)$s, ENT_QUOTES, $charset);
};
$configured = ($DisqusDomain !== '' && $DisqusApiKey !== '');

switch ($e->name) {

    /* ---------- JS + CSS ---------- */
    case 'OnManagerWelcomePrerender':
        if (!$configured) {
            break;
        }
        $jsCfg = json_encode(array(
            'forum'  => $DisqusDomain,
            'key'    => $DisqusApiKey,
            'limit'  => $num_items,
            'posted' => 'posted on',
            'empty'  => 'No comments.',
            'error'  => 'Disqus: unable to load comments.',
        ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);

        /* ATTENZIONE: su Evo 3 questo output viene inserito nella dashboard PRIMA del parsing dei tag.
           Nello script e nel CSS non devono comparire aperture di tag Evo: "[" seguita da + & * ( ! [ % ~
           oppure "{{". Un solo "[+" non chiuso blocca la sostituzione di tutti i segnaposto della dashboard. */
        $jsinclude = <<<JS
<script>
(function () {
    var cfg = {$jsCfg};
    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
    function safeUrl(u) {
        u = String(u || '');
        return /^https?:\/\//i.test(u) ? esc(u) : '';
    }
    function fmtDate(s) {
        s = String(s || '');
        var hasTz = /Z$/.test(s) || /\d\d:?\d\d$/.test(s.slice(19)); // fuso dopo i secondi
        var d = new Date(hasTz ? s : s + 'Z'); // Disqus: UTC senza fuso
        return isNaN(d.getTime()) ? s : d.toLocaleString();
    }
    function load() {
        var box = document.getElementById('mydisqus');
        if (!box) { return; }
        var url = 'https://disqus.com/api/3.0/forums/listPosts.json?forum=' + encodeURIComponent(cfg.forum) +
            '&limit=' + cfg.limit + '&related=thread&api_key=' + encodeURIComponent(cfg.key);
        fetch(url, {credentials: 'omit'}).then(function (r) {
            return r.json();
        }).then(function (data) {
            if (!data || data.code !== 0 || !Array.isArray(data.response)) {
                throw new Error(data && typeof data.response === 'string' ? data.response : '');
            }
            if (!data.response.length) {
                box.innerHTML = '<p class="disqus-msg">' + esc(cfg.empty) + '</p>';
                return;
            }
            var html = '<ul class="komentar">';
            data.response.forEach(function (item) {
                var a = item.author || {};
                var t = (item.thread && typeof item.thread === 'object') ? item.thread : {};
                var profile = safeUrl(a.profileUrl);
                var avatar = safeUrl(a.avatar && a.avatar.small && a.avatar.small.permalink);
                var link = safeUrl(t.link);
                var name = esc(a.name || a.username || '');
                html += '<li><div class="avatar-container">';
                if (avatar) {
                    var img = '<img src="' + avatar + '" class="avatar" alt="" loading="lazy">';
                    html += profile ? '<a href="' + profile + '" target="_blank" rel="noopener noreferrer">' + img + '</a>' : img;
                }
                html += '</div><div class="post-container">';
                html += profile
                    ? '<a href="' + profile + '" class="profile" target="_blank" rel="noopener noreferrer">' + name + '</a>'
                    : '<span class="profile">' + name + '</span>';
                html += '<span class="buled" aria-hidden="true">&bull;</span>';
                html += '<span class="date">' + esc(fmtDate(item.createdAt)) + '</span>';
                html += '<p>' + esc(item.raw_message) + '</p>';
                if (link) {
                    html += '<span class="posted">' + esc(cfg.posted) + ' <a href="' + link + '" target="_blank" rel="noopener noreferrer">' + esc(t.title || link) + '</a></span>';
                }
                html += '</div></li>';
            });
            box.innerHTML = html + '</ul>';
        }).catch(function (err) {
            box.innerHTML = '<p class="disqus-msg text-danger">' + esc(cfg.error + (err && err.message ? ' (' + err.message + ')' : '')) + '</p>';
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})();
</script>
JS;

        $cssOutput = '
<style>
#mydisqus ul.komentar { list-style-type: none; color: #3f4549; padding: 0 10px; margin: 0; }
#mydisqus ul.komentar li { margin: 10px 0; padding-bottom: 10px; position: relative; border-bottom: 1px solid #eee; overflow: hidden; }
#mydisqus ul.komentar li a { text-decoration: none; color: #4183C4; }
#mydisqus .avatar-container { width: 64px; float: left; box-sizing: border-box; }
#mydisqus .avatar { width: 60px; height: 60px; border-radius: 5px; margin: 2px; }
#mydisqus .post-container { padding-top: 3px; margin-left: 70px; box-sizing: border-box; }
#mydisqus .post-container p { white-space: pre-line; margin: 4px 0; }
#mydisqus .profile { font-weight: bold; }
#mydisqus .date, #mydisqus .posted, #mydisqus .buled { color: #a5b2b9; }
#mydisqus .buled { padding: 0 2px; }
#mydisqus .disqus-msg { padding: 10px; margin: 0; }
</style>';
        $e->output($jsinclude . $cssOutput);
        break;

    /* ---------- widget ---------- */
    case 'OnManagerWelcomeHome':
        $pluginName = $modx->db->escape((string)$e->activePlugin);
        $pluginid = (int)$modx->db->getValue($modx->db->select(
            'id', $modx->getFullTableName('site_plugins'), "name='{$pluginName}' AND disabled=0"
        ));

        $button_pl_config = '';
        if ($modx->hasPermission('edit_plugin')) {
            $cfgLabel = (string)($_lang['settings_config'] ?? 'Configuration');
            $jsLabel  = $h(addslashes($cfgLabel));
            $button_pl_config = '<a data-toggle="tooltip" href="javascript:;" title="' . $h($cfgLabel) . '" class="text-muted pull-right float-right" onclick="parent.modx.popup({url:\'' . MODX_MANAGER_URL . '?a=102&id=' . $pluginid . '&tab=1\',title1:\'' . $jsLabel . '\',icon:\'fa-cog\',iframe:\'iframe\',selector2:\'#tabConfig\',position:\'center center\',width:\'80%\',height:\'80%\',hide:0,hover:0,overlay:1,overlayclose:1})"><i class="fa fa-cog fa-spin-hover" style="color:' . $h($HeadColor) . ';"></i></a>';
        }

        $body = $configured
            ? ''
            : '<p class="disqus-msg">Disqus: set DisqusDomain and DisqusApiKey in the plugin configuration.</p>';

        $widgets = (isset($widgets) && is_array($widgets)) ? $widgets : array();
        $widgets['DashboardLatestDisqus'] = array(
            'menuindex' => (string)$wdgposition,
            'id'        => 'DashboardLatestDisqus' . $pluginid,
            'cols'      => 'col-md-' . $wdgsizex,
            'headAttr'  => 'style="background-color:' . $h($HeadBG) . '; color:' . $h($HeadColor) . ';"',
            'bodyAttr'  => 'style="background-color:' . $h($BodyBG) . '; color:' . $h($BodyColor) . '; max-height:' . $BodyHeight . 'px; overflow-y:auto; padding:0;"',
            'icon'      => $h($wdgicon),
            'title'     => $h($wdgTitle) . ' ' . $button_pl_config,
            'body'      => '<div class="widget-stage"><div id="mydisqus">' . $body . '</div></div>',
        );
        $e->output(serialize($widgets));
        break;
}
return;
