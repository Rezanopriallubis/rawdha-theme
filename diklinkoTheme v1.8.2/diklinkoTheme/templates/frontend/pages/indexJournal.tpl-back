{**
 * templates/frontend/pages/indexJournal.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Journal home page (the hero is injected above this content): current issue, about, announcements, extra content.
 *}
{call_hook name="Diklinko::IssueData" limit=6}
{include file="frontend/components/header.tpl" pageTitleTranslated=$currentContext->getLocalizedName()}

<div class="dk-fullpage dk-jhome">
	<div class="dk-wrap dk-body">

		{call_hook name="Templates::Index::journal"}

		{if $dkIssue && $dkSections}
			<section class="dk-hsec">
				<div class="dk-hsec-head">
					<h2>{translate key="plugins.themes.diklinko.currentIssue"} <span class="dk-hsec-sub">{$dkIssue.label|escape}</span></h2>
					<a class="dk-hbtn" href="{url page="issue" op="archive"}">{translate key="plugins.themes.diklinko.allIssues"}</a>
				</div>
				{include file="frontend/components/dkIssueToc.tpl"}
				<p class="dk-hsec-more"><a class="dk-hbtn dk-hbtn-p" href="{url page="issue" op="current"}">{translate key="plugins.themes.diklinko.viewIssue"}</a></p>
			</section>
		{/if}

		{if $dkNews}
			<section class="dk-hsec">
				<div class="dk-hsec-head">
					<h2>{translate key="plugins.themes.diklinko.news"}</h2>
					<a class="dk-hbtn" href="{$dkNewsUrl|escape}">{translate key="plugins.themes.diklinko.allNews"}</a>
				</div>
				<ul class="dk-news">
					{foreach $dkNews as $n}
						<li class="dk-newscard">
							{if $n.date}<time datetime="{$n.date|date_format:'Y-m-d'}">{$n.date|date_format:$dateFormatLong}</time>{/if}
							<h3><a href="{$n.url|escape}">{$n.title|escape}</a></h3>
							{if $n.text}<p>{$n.text|escape}</p>{/if}
						</li>
					{/foreach}
				</ul>
			</section>
		{/if}

		{if $currentContext->getLocalizedData('description')}
			<section class="dk-hsec dk-about">
				<h2>{translate key="plugins.themes.diklinko.aboutJournal"}</h2>
				<div class="dk-prose">{$currentContext->getLocalizedData('description')|strip_unsafe_html}</div>
			</section>
		{/if}

		{if $additionalHomeContent}
			<section class="dk-hsec"><div class="dk-prose">{$additionalHomeContent}</div></section>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
