{**
 * templates/frontend/pages/issue.tpl - Rawdhah single issue
 *}
{if !$issueIdentification && $issue}{assign var=issueIdentification value=$issue->getIssueIdentification()}{/if}
{include file="frontend/components/header.tpl" pageTitleTranslated=$issueIdentification}

<div class="dk-page dk-issue-page">
	<a class="dk-back" href="{url page="issue" op="archive"}">{include file="frontend/components/dkIcon.tpl" n="left"} {$dk.t.backArchive|escape}</a>

	{if !$issue}
		<section class="dk-card"><div class="dk-card-body">{$dk.t.noIssue|escape}</div></section>
	{else}
		{assign var=dkTotal value=0}
		{foreach from=$publishedSubmissions item=dkSec}{assign var=dkTotal value=$dkTotal+$dkSec.articles|@count}{/foreach}
		{assign var=dkCover value=$issue->getLocalizedCoverImageUrl()}
		{assign var=dkIssueTitle value=$issue->getLocalizedTitle()}
		{assign var=dkIssueDesc value=$issue->getLocalizedDescription()}
		<section class="dk-card">
			<div class="dk-card-head">
				<span>{include file="frontend/components/dkIcon.tpl" n="book"} {$issueIdentification|escape}</span>
				<span class="dk-head-meta">{$issue->getDatePublished()|dk_date}</span>
			</div>
			<div class="dk-card-body">
				<div class="dk-issue-row">
					<div class="dk-issue-cover">
						{if $dkCover}<img src="{$dkCover|escape}" alt="{$issue->getIssueIdentification()|escape}" width="130" height="173" decoding="async">
						{else}<span class="dk-cover-ph">{include file="frontend/components/dkIcon.tpl" n="book"}<b>Vol. {$issue->getVolume()|escape}<br>No. {$issue->getNumber()|escape}</b></span>{/if}
					</div>
					<div class="dk-issue-info">
						<div class="dk-chips">
							<span class="dk-chip">{$dkTotal} {$dk.t.articlesBadge|escape}</span>
							<span class="dk-mono-line">{$dk.t.year|escape} {$issue->getYear()|escape}</span>
						</div>
						<h1 class="dk-issue-title">{if $dkIssueTitle}{$dkIssueTitle|escape}{else}{$issueIdentification|escape}{/if}</h1>
						{if $dkIssueDesc}<div class="dk-issue-desc">{$dkIssueDesc|strip_unsafe_html}</div>{/if}
						{if $issueGalleys}
							<div class="dk-issue-actions">
								<span class="dk-prelims dk-prelims-btn">{include file="frontend/components/dkIcon.tpl" n="download"}
								{foreach from=$issueGalleys item=galley}
									{include file="frontend/objects/galley_link.tpl" parent=$issue purchaseFee=$currentJournal->getData('purchaseIssueFee') purchaseCurrency=$currentJournal->getData('currency')}
								{/foreach}
								</span>
							</div>
						{/if}
					</div>
				</div>
			</div>
		</section>

		{include file="frontend/objects/issue_toc.tpl"}
	{/if}
</div>

{include file="frontend/components/footer.tpl"}
