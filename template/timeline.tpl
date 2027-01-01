<link rel="stylesheet" type="text/css" href="{$PEM_ROOT_URL_PLUGINS}styles/css/timeline.css?{$TIMELINE_CSS_DATE}">

<div class="container" id="timeline">

  <div class="timeline-header">
    <h1>{'Latest releases'|translate}</h1>
    <div class="timeline-filters">
{foreach from=$timeline_filters item=filter}
      <a href="{$filter.url|escape:'html'}"{if $filter.is_active} class="active" aria-current="true"{/if}>{$filter.label}</a>
{/foreach}
    </div>
  </div>

{foreach from=$timeline_days item=day}
  <section class="timeline-day">
    <h2><span>{if $day.is_today}{'today'|translate}{else}{$day.day_name}{/if}</span> <small>{$day.date}</small></h2>
    <div>
  {foreach from=$day.releases item=release}
      <div class="timeline-release">
        <i class="timeline-category category-{$release.category_id} {$release.icon_class}" title="{$release.category|translate}"></i>
        <a class="timeline-name" href="{$release.url|escape:'html'}">{$release.name|escape:'html'}</a>
        <span class="timeline-version">{$release.version|escape:'html'}</span>
        <span class="timeline-summary">
    {if $release.is_new}<strong>{'New'|translate}</strong>{/if}
    {if $release.nb_revisions > 1}<em title="{$release.all_versions|escape:'html'}">{'%d revisions'|translate:$release.nb_revisions}</em>{/if}
          {$release.summary|escape:'html'}
        </span>
        <span class="timeline-compatibility" title="{'Compatible with Piwigo'|translate}">{$release.compatibility|escape:'html'}</span>
        <span class="timeline-author">{if !empty($release.author)}<a href="{$PEM_ROOT_URL}index.php?uid={$release.author_id}">{$release.author|escape:'html'}</a>{/if}</span>
      </div>
  {/foreach}
    </div>
  </section>
{foreachelse}
  <p class="timeline-empty">{'No release found'|translate}</p>
{/foreach}

  <div class="timeline-pagination">
{if isset($U_LATEST)}
    <a class="btn btn-secondary" href="{$U_LATEST|escape:'html'}">{'Latest releases'|translate}</a>
{/if}
{if isset($U_OLDER)}
    <a class="btn btn-secondary" href="{$U_OLDER|escape:'html'}">{'Older releases'|translate}</a>
{/if}
  </div>

</div>
