{**
 * templates/frontend/components/dkArticleCard.tpl
 * Diklinko Journal Theme 1.7.0
 *
 * Article card (publisher home page and journal home page). Expects $a.
 * Pass hideJournal=true to omit the journal name (journal home page).
 *}
<li class="dk-acard">
	<div class="dk-ameta">
		{if $a.section}<span class="dk-chip">{$a.section|escape}</span>{/if}
		{if $a.oa}<span class="dk-oa" role="img" aria-label="{translate key="plugins.themes.diklinko.openAccess"}" title="{translate key="plugins.themes.diklinko.openAccess"}"><svg width="16" height="16" viewBox="0 0 24 24" focusable="false" aria-hidden="true"><path d="M8 11V7.5a4 4 0 0 1 7.6-1.7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="11" width="15" height="10.5" rx="2.2" fill="currentColor"/><circle cx="12" cy="16" r="1.7" fill="#fff"/></svg></span>{/if}
		{if $a.pages}<span class="dk-apages">{$a.pages} {translate key="plugins.themes.diklinko.pages"}</span>{/if}
	</div>
	<h3 class="dk-atitle"><a href="{$a.url|escape}">{$a.title|strip_unsafe_html}</a></h3>
	{if $a.authors}<p class="dk-aby">{$a.authors|escape}</p>{/if}
	{if $a.abstract}<p class="dk-aabs">{$a.abstract|escape}</p>{/if}
	<p class="dk-afoot">
		{if !$hideJournal}<a class="dk-ajournal" href="{$a.journalUrl|escape}"><em>{$a.journal|escape}</em></a>{/if}
		{if $a.date}<time datetime="{$a.date|date_format:'Y-m-d'}">{$a.date|date_format:$dateFormatLong}</time>{/if}
		{if $a.views}<span class="dk-aviews">{$a.views|escape} {translate key="plugins.themes.diklinko.views"}</span>{/if}
	</p>
</li>
