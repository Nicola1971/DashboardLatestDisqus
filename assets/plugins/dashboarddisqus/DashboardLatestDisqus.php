<?php
/**
 * DashboardLatestDisqus
 * Widget dashboard: ultimi commenti Disqus del forum configurato.
 * Compatibile PHP 8.x, Evolution CMS 1.4.x e 3.x.
 *
 * I commenti vengono letti lato server (PHP) e messi in cache: nessuna chiamata
 * dal browser, quindi niente problemi di CORS, ad-blocker o CSP, e la chiave API
 * non compare nella pagina.
 *
 * credits: https://github.com/bachors/jQuery-disqus-widget
 */
global $_lang;
if (!isset($modx) || !is_object($modx)) {
    return;
}
$e = &$modx->event;
if ($e->name !== 'OnManagerWelcomeHome') {
    return; // OnManagerWelcomePrerender non serve più: tutto è nel widget
}

/* ---------- proprietà con default (config salvate con versioni vecchie) ---------- */
$wdgVisibility = isset($wdgVisibility) ? trim((string)$wdgVisibility) : 'All';
$ThisRole      = isset($ThisRole) ? trim((string)$ThisRole) : '';
$ThisUser      = isset($ThisUser) ? trim((string)$ThisUser) : '';
$wdgTitle      = isset($wdgTitle) ? (string)$wdgTitle : 'Latest Disqus Comments';
$wdgicon       = isset($wdgicon) ? (string)$wdgicon : 'fa-commenting-o';
$wdgposition   = isset($wdgposition) ? (int)$wdgposition : 1;
$wdgsizex      = isset($wdgsizex) ? (int)$wdgsizex : 6;
$wdgsizex      = ($wdgsizex >= 1 && $wdgsizex <= 12) ? $wdgsizex : 6;
$DisqusDomain  = isset($DisqusDomain) ? trim((string)$DisqusDomain) : '';
$DisqusApiKey  = isset($DisqusApiKey) ? trim((string)$DisqusApiKey) : '';
$num_items     = isset($num_items) ? (int)$num_items : 5;
$num_items     = max(1, min(100, $num_items)); // limite API Disqus: 100
$CacheTime     = isset($CacheTime) ? (int)$CacheTime : 600; // secondi, 0 = nessuna cache
$CacheTime     = max(0, $CacheTime);
$HeadBG        = isset($HeadBG) ? trim((string)$HeadBG) : '';
$HeadColor     = isset($HeadColor) ? trim((string)$HeadColor) : '';
$BodyBG        = isset($BodyBG) ? trim((string)$BodyBG) : '';
$BodyColor     = isset($BodyColor) ? trim((string)$BodyColor) : '';
$BodyHeight    = isset($BodyHeight) ? (int)$BodyHeight : 300;
$BodyHeight    = ($BodyHeight > 0) ? $BodyHeight : 300;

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
/* Escape HTML + neutralizza i tag Evo ([[ ]], [+ +], [* *], {{ }} ...):
   il corpo del widget passa dal parser della dashboard, quindi un commento
   con "[[Snippet]]" verrebbe eseguito. */
$h = function ($s) use ($charset) {
    return strtr(htmlspecialchars((string)$s, ENT_QUOTES, $charset), array(
        '[' => '&#91;', ']' => '&#93;', '{' => '&#123;', '}' => '&#125;', '`' => '&#96;',
    ));
};
$url = function ($u) use ($h) {
    $u = (string)$u;
    return preg_match('~^https?://~i', $u) ? $h($u) : '';
};

/* ---------- lettura da Disqus (lato server, con cache) ---------- */
$disqusFetch = function ($forum, $key, $limit, $cacheTime) use ($modx) {
    $cacheFile = '';
    $cacheDir = MODX_BASE_PATH . 'assets/cache/';
    if ($cacheTime > 0 && is_dir($cacheDir) && is_writable($cacheDir)) {
        $cacheFile = $cacheDir . 'dashboardlatestdisqus_' . md5($forum . '|' . $key . '|' . $limit) . '.json';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
            $cached = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return array($cached, '');
            }
        }
    }

    $apiUrl = 'https://disqus.com/api/3.0/forums/listPosts.json?' . http_build_query(array(
        'forum'   => $forum,
        'limit'   => $limit,
        'related' => 'thread',
        'api_key' => $key,
    ));
    // Disqus confronta il Referer con i "Domains" dell'applicazione API
    $referer = defined('MODX_SITE_URL') ? MODX_SITE_URL : '';
    $body = false;
    $error = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_REFERER        => $referer,
            CURLOPT_USERAGENT      => 'DashboardLatestDisqus (Evolution CMS)',
            CURLOPT_HTTPHEADER     => array('Accept: application/json'),
        ));
        $body = curl_exec($ch);
        if ($body === false) {
            $error = curl_error($ch);
        }
        unset($ch);
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create(array('http' => array(
            'method'        => 'GET',
            'timeout'       => 6,
            'ignore_errors' => true, // legge il JSON anche con 4xx
            'header'        => "Accept: application/json\r\nReferer: {$referer}\r\nUser-Agent: DashboardLatestDisqus (Evolution CMS)\r\n",
        )));
        $body = @file_get_contents($apiUrl, false, $ctx);
        if ($body === false) {
            $error = 'HTTP request failed';
        }
    } else {
        $error = 'cURL / allow_url_fopen not available';
    }

    $data = is_string($body) ? json_decode($body, true) : null;
    if (is_array($data) && isset($data['code']) && (int)$data['code'] === 0 && isset($data['response']) && is_array($data['response'])) {
        if ($cacheFile !== '') {
            @file_put_contents($cacheFile, json_encode($data['response']), LOCK_EX);
        }
        return array($data['response'], '');
    }
    if (is_array($data) && isset($data['response']) && is_string($data['response'])) {
        $error = $data['response']; // messaggio di errore Disqus (chiave, forum, dominio...)
    } elseif ($error === '') {
        $error = 'invalid response';
    }
    // in caso di errore usa la cache scaduta, se c'è
    if ($cacheFile !== '' && is_file($cacheFile)) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached)) {
            return array($cached, '');
        }
    }
    if (method_exists($modx, 'logEvent')) {
        $modx->logEvent(0, 2, 'Disqus API: ' . htmlspecialchars($error), 'DashboardLatestDisqus');
    }
    return array(null, $error);
};

/* ---------- corpo del widget ---------- */
if ($DisqusDomain === '' || $DisqusApiKey === '') {
    $body = '<p class="disqus-msg">Disqus: set DisqusDomain and DisqusApiKey in the plugin configuration.</p>';
} else {
    list($posts, $error) = $disqusFetch($DisqusDomain, $DisqusApiKey, $num_items, $CacheTime);
    if ($posts === null) {
        $body = '<p class="disqus-msg text-danger">Disqus: unable to load comments. (' . $h($error) . ')</p>';
    } elseif (count($posts) === 0) {
        $body = '<p class="disqus-msg">No comments.</p>';
    } else {
        $body = '<ul class="komentar">';
        foreach ($posts as $item) {
            if (!is_array($item)) {
                continue;
            }
            $a = (isset($item['author']) && is_array($item['author'])) ? $item['author'] : array();
            $t = (isset($item['thread']) && is_array($item['thread'])) ? $item['thread'] : array();
            $profile = $url($a['profileUrl'] ?? '');
            $avatar  = $url($a['avatar']['small']['permalink'] ?? '');
            $link    = $url($t['link'] ?? '');
            $name    = $h($a['name'] ?? ($a['username'] ?? ''));
            $created = (string)($item['createdAt'] ?? '');
            $ts      = $created !== '' ? strtotime(preg_match('~(Z|[+-]\d\d:?\d\d)$~', $created) ? $created : $created . 'Z') : false;
            $date    = $ts ? $modx->toDateFormat($ts) : $created;

            $body .= '<li><div class="avatar-container">';
            if ($avatar !== '') {
                $img = '<img src="' . $avatar . '" class="avatar" alt="" loading="lazy">';
                $body .= $profile !== '' ? '<a href="' . $profile . '" target="_blank" rel="noopener noreferrer">' . $img . '</a>' : $img;
            }
            $body .= '</div><div class="post-container">';
            $body .= $profile !== ''
                ? '<a href="' . $profile . '" class="profile" target="_blank" rel="noopener noreferrer">' . $name . '</a>'
                : '<span class="profile">' . $name . '</span>';
            $body .= '<span class="buled" aria-hidden="true">&bull;</span>';
            $body .= '<span class="date">' . $h($date) . '</span>';
            $body .= '<p>' . $h($item['raw_message'] ?? '') . '</p>';
            if ($link !== '') {
                $body .= '<span class="posted">posted on <a href="' . $link . '" target="_blank" rel="noopener noreferrer">' . $h($t['title'] ?? $link) . '</a></span>';
            }
            $body .= '</div></li>';
        }
        $body .= '</ul>';
    }
}

$css = '<style>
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

/* ---------- widget ---------- */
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

$widgets = (isset($widgets) && is_array($widgets)) ? $widgets : array();
$widgets['DashboardLatestDisqus'] = array(
    'menuindex' => (string)$wdgposition,
    'id'        => 'DashboardLatestDisqus' . $pluginid,
    'cols'      => 'col-md-' . $wdgsizex,
    'headAttr'  => 'style="background-color:' . $h($HeadBG) . '; color:' . $h($HeadColor) . ';"',
    'bodyAttr'  => 'style="background-color:' . $h($BodyBG) . '; color:' . $h($BodyColor) . '; max-height:' . $BodyHeight . 'px; overflow-y:auto; padding:0;"',
    'icon'      => $h($wdgicon),
    'title'     => $h($wdgTitle) . ' ' . $button_pl_config,
    'body'      => $css . '<div class="widget-stage"><div id="mydisqus">' . $body . '</div></div>',
);
$e->output(serialize($widgets));
return;
