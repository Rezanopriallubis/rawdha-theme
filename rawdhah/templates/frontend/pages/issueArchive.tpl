{**
 * templates/frontend/pages/issueArchive.tpl - Rawdhah
 *}
{capture assign="pageTitle"}{if $prevPage}{translate key="archive.archivesPageNumber" pageNumber=$prevPage+1}{else}{translate key="archive.archives"}{/if}{/capture}
{include file="frontend/components/header.tpl" pageTitleTranslated=$pageTitle}

<div class="dk-page dk-archive">
	<section class="dk-card">
		<div class="dk-card-head">
			<h1 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="book"} {$dk.t.archives|escape}</h1>
			<span class="dk-head-meta">{$dk.t.total|escape} {$total|default:0} {$dk.t.issues|escape}</span>
		</div>
		<div class="dk-card-body">
			<p class="dk-intro">{$dk.t.archiveIntro|escape} {$currentJournal->getLocalizedName()|escape}.</p>
			<div class="dk-filter" data-dk-filter data-all="{$dk.t.allYears|escape}" data-label="{$dk.t.filterYear|escape}"></div>
		</div>
	</section>

	{if empty($issues)}
		<section class="dk-card"><div class="dk-card-body">{translate key="current.noCurrentIssueDesc"}</div></section>
	{else}
		<div class="dk-issue-grid">
			{foreach from=$issues item=issue}
				{include file="frontend/objects/issue_summary.tpl"}
			{/foreach}
		</div>

		{if $prevPage > 1}
			{capture assign=prevUrl}{url page="issue" op="archive" path=$prevPage}{/capture}
		{elseif $prevPage === 1}
			{capture assign=prevUrl}{url page="issue" op="archive"}{/capture}
		{/if}
		{if $nextPage}
			{capture assign=nextUrl}{url page="issue" op="archive" path=$nextPage}{/capture}
		{/if}
		{include file="frontend/components/pagination.tpl" prevUrl=$prevUrl nextUrl=$nextUrl showingStart=$showingStart showingEnd=$showingEnd total=$total}
	{/if}
</div>

{include file="frontend/components/footer.tpl"}
