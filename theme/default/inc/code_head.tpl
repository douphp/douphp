<script>window.__douRouteConfig = {$js_route_config_json nofilter};</script>
{if $canonical}<link rel="canonical" href="{$canonical}" />{/if}
{if $robots}<meta name="robots" content="{$robots}" />{/if}
<meta property="og:type" content="{$og_type}" />
<meta property="og:site_name" content="{$site.site_name}" />
{if $page_title}<meta property="og:title" content="{$page_title}" />{/if}
{if $description}<meta property="og:description" content="{$description}" />{/if}
{if $canonical}<meta property="og:url" content="{$canonical}" />{/if}
{if $og_image}<meta property="og:image" content="{$og_image}" />{elseif $site.site_logo}<meta property="og:image" content="{$site.theme_url}images/{$site.site_logo}" />{/if}
<meta name="twitter:card" content="summary_large_image" />
{$code_head nofilter}
