{**
 * templates/frontend/objects/issue_summary.tpl - Rawdhah archive card
 *}
{assign var=dkCover value=$issue->getLocalizedCoverImageUrl()}
{capture assign=dkIssueUrl}{url page="issue" op="view" path=$issue->getBestIssueId()}{/capture}
{assign var=dkDesc value=$issue->getLocalizedDescription()}
<article class="dk-issue-card" data-year="{$issue->getYear()|escape}">
	<div class="dk-issue-card-top">
		<a class="dk-issue-cover" href="{$dkIssueUrl}" tabindex="-1" aria-hidden="true">
			{if $dkCover}
				<img src="{$dkCover|escape}" alt="" width="92" height="123" loading="lazy" decoding="async">
			{else}
				<span class="dk-cover-ph">{include file="frontend/components/dkIcon.tpl" n="book"}<b>Vol. {$issue->getVolume()|escape}<br>No. {$issue->getNumber()|escape}</b></span>
			{/if}
		</a>
		<div class="dk-issue-card-info">
			<div class="dk-mono-row"><span>Vol. {$issue->getVolume()|escape} No. {$issue->getNumber()|escape}</span><span>{$issue->getYear()|escape}</span></div>
			<h2 class="dk-issue-card-h"><a class="dk-issue-card-title" href="{$dkIssueUrl}">{$issue->getIssueIdentification(['showVolume' => false, 'showNumber' => false, 'showYear' => false])|default:$issue->getIssueIdentification()|escape}</a></h2>
			{if $dkDesc}<p class="dk-issue-card-desc">{$dkDesc|dk_excerpt:120|escape}</p>{/if}
			<span class="dk-pub">{$dk.t.published|escape}: {$issue->getDatePublished()|dk_date}</span>
		</div>
	</div>
	<div class="dk-issue-card-foot">
		<span>{dk_issue_count issue=$issue} {$dk.t.articlesIn|escape}</span>
		<a href="{$dkIssueUrl}">{$dk.t.tocShort|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
	</div>
</article>
