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
		{if $a.oa}<span class="dk-oa" role="img" aria-label="{translate key="plugins.themes.diklinko.openAccess"}" title="{translate key="plugins.themes.diklinko.openAccess"}"><svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M25.297 17.984c-0.204-0.484-0.443-0.948-0.719-1.391v-8.041c0.005-2.265-0.901-4.443-2.511-6.047-1.599-1.609-3.776-2.511-6.047-2.505-2.272-0.005-4.448 0.896-6.052 2.505-1.609 1.599-2.511 3.781-2.505 6.047v1.172h3.427v-1.172c0-1.364 0.531-2.656 1.505-3.625 0.959-0.963 2.265-1.505 3.625-1.5 2.828 0.005 5.124 2.297 5.129 5.125v4.683c-1.557-0.928-3.339-1.417-5.151-1.412-2.677-0.005-5.245 1.057-7.136 2.953-1.895 1.891-2.957 4.459-2.952 7.136-0.005 2.672 1.057 5.239 2.952 7.129 1.891 1.896 4.459 2.964 7.136 2.964s5.245-1.063 7.136-2.959c1.895-1.891 2.957-4.459 2.952-7.135 0-1.36-0.265-2.683-0.791-3.928zM16 28.573c-3.672 0-6.661-2.989-6.661-6.661s2.989-6.661 6.661-6.661c3.672 0 6.661 2.984 6.661 6.661 0 3.672-2.989 6.661-6.661 6.661zM18.86 21.943c0 3.765-5.652 3.765-5.652 0 0-3.771 5.652-3.771 5.652 0z"/></svg></span>{/if}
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
