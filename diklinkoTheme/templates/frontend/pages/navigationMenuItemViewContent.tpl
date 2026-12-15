{**
 * templates/frontend/pages/navigationMenuItemViewContent.tpl
 * Diklinko Journal Theme 1.6.0
 *
 * Custom pages created in the OJS navigation menus.
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$title}

<div class="dk-fullpage dk-content-page page_{$path|escape}">
	<header class="dk-page-head">
		<div class="dk-wrap dk-wrap-narrow">
			<nav class="dk-crumbs dk-crumbs-top" aria-label="{translate key="plugins.themes.diklinko.breadcrumb"}">
				<ol>
					<li><a href="{url page="index"}">{translate key="plugins.themes.diklinko.home"}</a></li>
					<li>{$title|escape}</li>
				</ol>
			</nav>
			<h1>{$title|escape}</h1>
		</div>
	</header>
	<div class="dk-wrap dk-wrap-narrow dk-body">
		<div class="dk-prose dk-prose-lg">{$content}</div>
	</div>
</div>

{include file="frontend/components/footer.tpl"}
