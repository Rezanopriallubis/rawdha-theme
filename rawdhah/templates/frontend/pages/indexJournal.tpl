{**
 * templates/frontend/pages/indexJournal.tpl - Rawdhah homepage
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$currentJournal->getLocalizedName() dkHome=true}

<div class="dk-page dk-home">
	{call_hook name="Templates::Index::journal"}

	<div class="dk-home-grid">
		<div class="dk-home-main">

			{* HERO *}
			<section class="dk-hero">
				<div class="dk-hero-copy">
					<div class="dk-hero-meta">
						{if $dk.accr.title}<span class="dk-chip">{include file="frontend/components/dkIcon.tpl" n="award"} {$dk.accr.title|escape}</span>{/if}
						{if $dk.issn.online || $dk.issn.print}
							<span class="dk-mono dk-mint">{if $dk.issn.online}E-ISSN: {$dk.issn.online|escape}{/if}{if $dk.issn.online && $dk.issn.print} &middot; {/if}{if $dk.issn.print}P-ISSN: {$dk.issn.print|escape}{/if}</span>
						{/if}
					</div>
					<h1 class="dk-hero-title">{$currentJournal->getLocalizedName()|escape}</h1>
					{if $dk.heroLead}<p class="dk-hero-lead">{$dk.heroLead|escape}</p>{/if}
					<div class="dk-hero-cta">
						<a class="dk-btn dk-btn-amber" href="{url page="submissions"}">{$dk.t.submitNow|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
						<a class="dk-btn dk-btn-ghost" href="{url page="issue" op="current"}">{include file="frontend/components/dkIcon.tpl" n="book"} {$dk.t.viewCurrent|escape}</a>
					</div>
				</div>
				{if $dk.stats|@count}
					<div class="dk-hero-stats">
						{foreach from=$dk.stats item=dkStat}
							<div class="dk-stat">
								<span class="dk-stat-l">{$dkStat.label|escape}</span>
								<strong class="dk-stat-v">{$dkStat.value|escape}</strong>
								<span class="dk-stat-s">{$dkStat.sub|escape}</span>
							</div>
						{/foreach}
					</div>
				{/if}
			</section>

			{* CURRENT ISSUE *}
			{if $issue}
				{assign var=dkTotal value=0}
				{foreach from=$publishedSubmissions item=dkSec}{assign var=dkTotal value=$dkTotal+$dkSec.articles|@count}{/foreach}
				{if $dkTotal > $dk.limit}{assign var=dkN value=$dk.limit}{else}{assign var=dkN value=$dkTotal}{/if}
				{assign var=dkCover value=$issue->getLocalizedCoverImageUrl()}
				{assign var=dkIssueTitle value=$issue->getLocalizedTitle()}
				{assign var=dkIssueDesc value=$issue->getLocalizedDescription()}
				<section class="dk-card dk-current">
					<div class="dk-card-head">
						<h2 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="book"} {$dk.t.currentIssue|escape}</h2>
						<span class="dk-head-meta">{$issue->getDatePublished()|dk_date}</span>
					</div>
					<div class="dk-card-body">
						<div class="dk-issue-row">
							<a class="dk-issue-cover" href="{url page="issue" op="view" path=$issue->getBestIssueId()}">
								{if $dkCover}
									<img src="{$dkCover|escape}" alt="{$issue->getIssueIdentification()|escape}" width="130" height="173" decoding="async">
								{else}
									<span class="dk-cover-ph">{include file="frontend/components/dkIcon.tpl" n="book"}<b>Vol. {$issue->getVolume()|escape}<br>No. {$issue->getNumber()|escape}</b></span>
								{/if}
							</a>
							<div class="dk-issue-info">
								<div class="dk-mono-line">{$issue->getIssueIdentification()|escape}</div>
								{if $dkIssueTitle}<h2 class="dk-issue-title">{$dkIssueTitle|escape}</h2>{/if}
								{if $dkIssueDesc}<p class="dk-issue-desc">{$dkIssueDesc|dk_excerpt:260|escape}</p>{/if}
								<div class="dk-issue-actions">
									<a class="dk-btn dk-btn-green" href="{url page="issue" op="view" path=$issue->getBestIssueId()}">{$dk.t.tocFull|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
									{if $issueGalleys}
										<span class="dk-prelims">{include file="frontend/components/dkIcon.tpl" n="download"}
										{foreach from=$issueGalleys item=galley}
											{include file="frontend/objects/galley_link.tpl" parent=$issue purchaseFee=$currentJournal->getData('purchaseIssueFee') purchaseCurrency=$currentJournal->getData('currency')}
										{/foreach}
										</span>
									{/if}
								</div>
							</div>
						</div>
					</div>
					{if $dkN > 0}
						<div class="dk-list-head">
							<span class="dk-mono-label">{$dk.t.featured|escape}</span>
							<span class="dk-mono-label dk-muted">{$dk.t.showing|escape} {$dkN} {$dk.t.articlesPub|escape}</span>
						</div>
						<ul class="dk-article-list">
							{assign var=dkShown value=0}
							{foreach from=$publishedSubmissions item=section}
								{foreach from=$section.articles item=article}
									{if $dkShown < $dk.limit}
										<li>{include file="frontend/objects/article_summary.tpl"}</li>
										{assign var=dkShown value=$dkShown+1}
									{/if}
								{/foreach}
							{/foreach}
						</ul>
					{/if}
				</section>
			{/if}

			{* ANNOUNCEMENTS *}
			{if $dk.announcements|@count}
				<section class="dk-card dk-ann">
					<div class="dk-card-head">
						<h2 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="bell"} {$dk.t.announcements|escape}</h2>
						<a class="dk-head-link" href="{url page="announcement"}">{$dk.t.allAnn|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
					</div>
					<ul class="dk-ann-list">
						{foreach from=$dk.announcements item=dkAnn}
							<li>
								<div class="dk-ann-top">
									<span class="dk-tag">{if $dkAnn.type}{$dkAnn.type|escape}{else}{$dk.t.annLabel|escape}{/if}</span>
									<span class="dk-mono-label dk-muted">{$dkAnn.date|escape}</span>
								</div>
								<h3 class="dk-ann-h"><a class="dk-ann-title" href="{$dkAnn.url|escape}">{$dkAnn.title|escape}</a></h3>
								{if $dkAnn.desc}<p class="dk-ann-desc">{$dkAnn.desc|escape}</p>{/if}
								<a class="dk-ann-more" href="{$dkAnn.url|escape}">{$dk.t.annRead|escape} {include file="frontend/components/dkIcon.tpl" n="arrow"}</a>
							</li>
						{/foreach}
					</ul>
				</section>
			{/if}

			{* INDEXERS *}
			{if $dk.indexers|@count}
				<section class="dk-card dk-idx">
					<div class="dk-card-body">
						<h2 class="dk-idx-title">{$dk.t.indexers|escape}</h2>
						<p class="dk-idx-note">{$dk.t.indexersNote|escape}</p>
						<ul class="dk-idx-grid">
							{foreach from=$dk.indexers item=dkIdx}
								<li>
									{if $dkIdx.url}<a href="{$dkIdx.url|escape}" target="_blank" rel="noopener">{/if}
									<img src="{$dkIdx.logo|escape}" alt="{$dkIdx.name|escape}" title="{$dkIdx.name|escape}" width="160" height="60" loading="lazy" decoding="async">
									{if $dkIdx.url}</a>{/if}
								</li>
							{/foreach}
						</ul>
					</div>
				</section>
			{/if}

			{if $additionalHomeContent}
				<section class="dk-card"><div class="dk-card-body dk-prose">{$additionalHomeContent}</div></section>
			{/if}
		</div>

		<aside class="dk-home-aside">
			{if $dk.accr.title || $dk.issn.online || $dk.issn.print}
				<section class="dk-card">
					<div class="dk-card-head">
						<h2 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="award"} {$dk.t.accrStatus|escape}</h2>
						{if $dk.accr.short}<span class="dk-chip dk-chip-sm">{$dk.accr.title|escape|replace:' ACCREDITED':''|replace:' Accredited':''}</span>{/if}
					</div>
					<div class="dk-card-body">
						{if $dk.accr.title}
							<div class="dk-accr-row">
								{if $dk.accr.short}<span class="dk-accr-circle">{$dk.accr.short|escape}</span>{/if}
								<div><strong>{$dk.accr.title|escape}</strong><br><span class="dk-muted">{$dk.accr.body|escape}</span></div>
							</div>
						{/if}
						{if $dk.accr.sk}<div class="dk-sk">{$dk.accr.sk|escape|nl2br}</div>{/if}
						{if $dk.issn.online}
							<div class="dk-kv"><span>{$dk.t.issnE|escape}</span><b class="dk-mono">{$dk.issn.online|escape}</b>
							<a class="dk-copy dk-issn-link" href="https://portal.issn.org/resource/ISSN/{$dk.issn.online|escape:"url"}" target="_blank" rel="noopener" aria-label="{$dk.t.issnPortal|escape}" title="{$dk.t.issnPortal|escape}">{include file="frontend/components/dkIcon.tpl" n="external"}</a></div>
						{/if}
						{if $dk.issn.print}
							<div class="dk-kv"><span>{$dk.t.issnP|escape}</span><b class="dk-mono">{$dk.issn.print|escape}</b>
							<a class="dk-copy dk-issn-link" href="https://portal.issn.org/resource/ISSN/{$dk.issn.print|escape:"url"}" target="_blank" rel="noopener" aria-label="{$dk.t.issnPortal|escape}" title="{$dk.t.issnPortal|escape}">{include file="frontend/components/dkIcon.tpl" n="external"}</a></div>
						{/if}
					</div>
				</section>
			{/if}
			<section class="dk-card">
				<div class="dk-card-head"><h2 class="dk-hd">{include file="frontend/components/dkIcon.tpl" n="send"} {$dk.t.authorPortal|escape}</h2></div>
				<div class="dk-card-body">
					<a class="dk-btn dk-btn-amber dk-btn-block" href="{url page="submissions"}">{$dk.t.submitOnline|escape}</a>
					<ul class="dk-link-list">
						<li><a href="{url page="about" op="submissions"}">{$dk.t.authorGuide|escape}</a></li>
						<li><a href="{url page="about"}">{$dk.t.aboutJournal|escape}</a></li>
						<li><a href="{url page="about" op="editorialMasthead"}">{$dk.t.editorialTeam|escape}</a></li>
					</ul>
				</div>
			</section>
			{if $hasSidebar}
				{capture assign=dkSidebarHtml}{call_hook name="Templates::Common::Sidebar"}{/capture}
				<div class="dk-sidebar">{$dkSidebarHtml|dk_blocks}</div>
			{/if}
		</aside>
	</div>
</div>

{include file="frontend/components/footer.tpl" dkHome=true}
