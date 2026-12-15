{**
 * templates/frontend/pages/issue.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Current issue and issue view: header band, issue details sidebar, sections with article cards.
 *}
{call_hook name="Diklinko::IssueData"}
{capture assign="dkPageTitle"}{if $dkIssue}{$dkIssue.label|escape}{else}{translate key="plugins.themes.diklinko.currentIssue"}{/if}{/capture}
{include file="frontend/components/header.tpl" pageTitleTranslated=$dkPageTitle}

<div class="dk-fullpage dk-issue-page">
	<header class="dk-page-head">
		<div class="dk-wrap">
			<nav class="dk-crumbs dk-crumbs-top" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				<ol>
					<li><a href="{url page="index"}">{translate key="plugins.themes.diklinko.home"}</a></li>
					<li><a href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.archives"}</a></li>
					<li>{$dkPageTitle|escape}</li>
				</ol>
			</nav>
			{if $dkIssue}
				<p class="dk-eyebrow">{if $requestedOp == 'current'}{translate key="plugins.themes.diklinko.currentIssue"}{else}{translate key="plugins.themes.diklinko.issue"}{/if}</p>
				<h1>{$dkIssue.label|escape}</h1>
				{if $dkIssue.series}<p class="dk-page-sub">{$dkIssue.series|escape}</p>{/if}
			{else}
				<h1>{translate key="plugins.themes.diklinko.currentIssue"}</h1>
			{/if}
		</div>
	</header>

	<div class="dk-wrap dk-body">
		{if !$dkIssue}
			<p class="dk-empty">{translate key="current.noCurrentIssueDesc"}</p>
		{else}
			<div class="dk-issue-layout">
				<div class="dk-issue-main">
					{if $dkIssue.desc}<div class="dk-prose dk-issue-desc">{$dkIssue.desc|strip_unsafe_html}</div>{/if}
					{if $dkSections}
						{include file="frontend/components/dkIssueToc.tpl"}
					{else}
						<p class="dk-empty">{translate key="plugins.themes.diklinko.noArticles"}</p>
					{/if}
				</div>

				<aside class="dk-issue-side" aria-label="{translate key="plugins.themes.diklinko.issueDetails"}">
					<div class="dk-side-card">
						{if $dkIssue.cover}
							<img class="dk-issue-cover" src="{$dkIssue.cover|escape}" alt="{$dkIssue.coverAlt|escape}">
						{/if}
						<dl class="dk-meta-list">
							{if $dkIssue.date}<div><dt>{translate key="plugins.themes.diklinko.published"}</dt><dd>{$dkIssue.date|date_format:$dateFormatLong}</dd></div>{/if}
							{if $dkIssue.count}<div><dt>{translate key="plugins.themes.diklinko.articlesCount"}</dt><dd>{$dkIssue.count}</dd></div>{/if}
							{if $dkIssue.doiUrl}<div><dt>DOI</dt><dd><a href="{$dkIssue.doiUrl|escape}" target="_blank" rel="noopener">{$dkIssue.doi|escape}<i class="dk-ext" aria-hidden="true"></i></a></dd></div>{/if}
						</dl>
						{if $dkIssue.galleys}
							<div class="dk-agalleys">
								{foreach $dkIssue.galleys as $g}{include file="frontend/objects/galley_link.tpl" parent=$dkIssue.obj galley=$g purchaseFee=$currentContext->getData('purchaseArticleFee') purchaseCurrency=$currentContext->getData('currency')}{/foreach}
							</div>
						{/if}
						<a class="dk-hbtn dk-block-btn" href="{$dkIssue.archive|escape}">{translate key="plugins.themes.diklinko.allIssues"}</a>
					</div>
					{if count($dkSections) > 1}
						<nav class="dk-side-card dk-jump" aria-label="{translate key="plugins.themes.diklinko.sections"}">
							<p class="dk-side-h">{translate key="plugins.themes.diklinko.sections"}</p>
							<ul>{foreach $dkSections as $sec}{if $sec.title}<li><a href="#{$sec.id|escape}">{$sec.title|escape}</a></li>{/if}{/foreach}</ul>
						</nav>
					{/if}
				</aside>
			</div>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
