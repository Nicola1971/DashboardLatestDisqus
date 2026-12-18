//<?php
/**
 * DashboardLatestDisqus
 * Latest Disqus Comments widget for Evolution cms Dashboard
 *
 * @author      Nicola Lambathakis http://www.tattoocms.it/
 * @category    plugin
 * @version     3.4
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnManagerWelcomeHome
 * @internal    @installset base
 * @internal    @modx_category Dashboard
 * @documentation Requirements: Evolution CMS 1.4.x or 3.x, PHP cURL or allow_url_fopen
 * @reportissues https://github.com/Nicola1971/DashboardLatestDisqus/issues
 * @link        https://github.com/Nicola1971/DashboardLatestDisqus
 * @lastupdate  18/12/2026
 * @internal    @properties &wdgVisibility=Show widget for:;list;All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly;All &ThisRole=Show only to this role id:;string;;;enter the role id &ThisUser=Show only to this username:;string;;;enter the username &wdgTitle=Widget Title:;string;Latest Disqus Comments &wdgicon=widget icon:;string;fa-commenting-o &wdgposition=widget position:;list;1,2,3,4,5,6,7,8,9,10;1 &wdgsizex=widget width:;list;12,6,4,3;6 &DisqusDomain=Disqus forum shortname (ie: tattoocms):;string; &DisqusApiKey=Disqus Public Key:;string;;;from disqus.com/api/applications &num_items=Number of comments to show in the widget:;string;5;;1-100 &CacheTime=Cache time (seconds):;string;600;;0 for no cache &BodyHeight=Widget Body max-height:;string;300 &HeadBG=Widget Title Background color:;string; &HeadColor=Widget Title text color:;string; &BodyBG=Widget Body Background color:;string; &BodyColor=Widget Body text color:;string;
 */
// Run the main code
$DashboardLatestDisqusFile = MODX_BASE_PATH . 'assets/plugins/dashboarddisqus/DashboardLatestDisqus.php';
if (is_file($DashboardLatestDisqusFile)) {
    include $DashboardLatestDisqusFile;
}
