{**
 * templates/frontend/objects/article_summary.tpl - Rawdhah article row
 *}
{assign var=dkPub value=$article->getCurrentPublication()}
{capture assign=dkArtUrl}{url page="article" op="view" path=$article->getBestId()}{/capture}
{assign var=dkDoi value=$dkPub->getData('doiObject')}
{assign var=dkPages value=$dkPub->getData('pages')}
{assign var=dkAbs value=$dkPub->getLocalizedData('abstract')}
<article class="dk-article">
	<div class="dk-article-top">
		<div class="dk-article-main">
			<h3 class="dk-article-title"><a href="{$dkArtUrl}">{$dkPub->getLocalizedTitle(null, 'html')|strip_unsafe_html}</a></h3>
			<div class="dk-article-authors">
				{foreach from=$dkPub->getData('authors') item=dkAu name=dkAuL}
					<span class="dk-au">{$dkAu->getFullName()|escape}{if $dkAu->getData('orcid')} <a class="dk-orcid" href="{$dkAu->getData('orcid')|escape}" target="_blank" rel="noopener" title="ORCID">iD</a>{/if}</span>
				{/foreach}
			</div>
		</div>
		{if $dkPages}<span class="dk-article-pages">{$dk.t.pageAbbr|escape} {$dkPages|escape}</span>{/if}
	</div>
	{if $showDatePublished && $dkPub->getData('datePublished')}
		<div class="dk-mono-label dk-muted">{$dkPub->getData('datePublished')|dk_date}</div>
	{/if}
	<div class="dk-article-bottom">
		<div class="dk-article-left">
			{if $dkDoi}<span class="dk-doi">DOI: {$dkDoi->getData('doi')|escape}</span>{/if}
			{if $dkAbs}
				<button type="button" class="dk-abs-toggle" aria-expanded="false" aria-controls="dk-abs-{$article->getId()}" data-open="{$dk.t.openAbs|escape}" data-close="{$dk.t.closeAbs|escape}"><span>{$dk.t.openAbs|escape}</span>{include file="frontend/components/dkIcon.tpl" n="chev"}</button>
			{/if}
		</div>
		<div class="dk-article-right">
			<a class="dk-detail" href="{$dkArtUrl}">{$dk.t.detail|escape}</a>
			{if !$hideGalleys}
				{foreach from=$article->getGalleys() item=galley}
					{if $primaryGenreIds}
						{assign var=file value=$galley->getFile()}
						{if !$galley->getData('urlRemote') && !($file && in_array($file->getData('genreId'), $primaryGenreIds))}
							{continue}
						{/if}
					{/if}
					{include file="frontend/objects/galley_link.tpl" parent=$article publication=$dkPub galley=$galley hasAccess=$hasAccess purchaseFee=$currentJournal->getData('purchaseArticleFee') purchaseCurrency=$currentJournal->getData('currency')}
				{/foreach}
			{/if}
		</div>
	</div>
	{if $dkAbs}<div class="dk-abs-body" id="dk-abs-{$article->getId()}" hidden>{$dkAbs|strip_unsafe_html}</div>{/if}
</article>
