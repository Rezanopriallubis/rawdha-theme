{**
 * templates/frontend/objects/issue_toc.tpl - Rawdhah: article lists grouped by section, one box per section
 *}
{foreach from=$publishedSubmissions item=section}
	{if $section.articles}
		<section class="dk-card dk-section-card">
			<div class="dk-card-head dk-card-head-light">
				<h2 class="dk-hd">{if $section.title}{$section.title|escape}{else}{$dk.t.articlesWord|escape}{/if}</h2>
				<span class="dk-muted">{$section.articles|@count} {$dk.t.manuscripts|escape}</span>
			</div>
			<ul class="dk-article-list">
				{foreach from=$section.articles item=article}
					<li>{include file="frontend/objects/article_summary.tpl"}</li>
				{/foreach}
			</ul>
		</section>
	{/if}
{/foreach}
