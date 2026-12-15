{**
 * templates/frontend/components/dkStats.tpl - Visitor statistics dashboard (Google Analytics 4 data)
 * Injected into the custom page (path "statistik" or the [dk-statistik] token).
 *}
<div class="dk-stats">
{if !$dkGa.ok}
	{if $dkGa.configured}<p class="dk-muted">{$dk.t.stNone|escape}</p>{/if}
{else}
	<div class="dk-sec-head">
		<h2 class="dk-mono-label dk-h2">{$dk.t.stHead|escape}</h2>
		<p class="dk-muted">{$dk.t.stSub|escape}</p>
		<p class="dk-stats-meta">
			{if $dkGa.since}<span>{$dk.t.stSince|escape} {$dkGa.since|escape}</span>{/if}
			{if $dkGa.updated}<span>{$dk.t.stUpdated|escape} {$dkGa.updated|escape}</span>{/if}
			{if $dkGa.realtime}<span class="dk-live"><i></i>{$dkGa.realtime|escape} {$dk.t.stOnline|escape}</span>{/if}
		</p>
	</div>

	<div class="dk-metrics">
		<div class="dk-metric dk-metric-mint"><span class="dk-metric-t">{$dk.t.stUsers|escape}</span><strong>{$dkGa.totals.users|escape}</strong><small>{$dk.t.stUsersSub|escape}</small></div>
		<div class="dk-metric dk-metric-amber"><span class="dk-metric-t">{$dk.t.stSessions|escape}</span><strong>{$dkGa.totals.sessions|escape}</strong><small>{$dk.t.stSessionsSub|escape}</small></div>
		<div class="dk-metric"><span class="dk-metric-t">{$dk.t.stViews|escape}</span><strong>{$dkGa.totals.views|escape}</strong><small>{$dk.t.stViewsSub|escape}</small></div>
		<div class="dk-metric"><span class="dk-metric-t">{$dk.t.stNew|escape}</span><strong>{$dkGa.totals.newUsers|escape}</strong><small>{$dk.t.stNewSub|escape}</small></div>
		<div class="dk-metric"><span class="dk-metric-t">{$dk.t.stDur|escape}</span><strong>{$dkGa.totals.avgDur|escape}</strong><small>&nbsp;</small></div>
		<div class="dk-metric"><span class="dk-metric-t">{$dk.t.stEng|escape}</span><strong>{$dkGa.totals.engage|escape}</strong><small>&nbsp;</small></div>
	</div>

	{if $dkGa.months|@count}
		<div class="dk-trend">
			<div class="dk-trend-head">
				<h2 class="dk-mono-label dk-h2">{$dk.t.stTrend|escape} ({$dkGa.range|escape})</h2>
				<span class="dk-legend"><i class="v"></i>{$dk.t.stLegendUsers|escape}<i class="d"></i>{$dk.t.stLegendSessions|escape}</span>
			</div>
			<div class="dk-scroll">
				<div class="dk-bars dk-bars-12">
					{foreach from=$dkGa.months item=dkM}
						<div class="dk-bar-col">
							<div class="dk-bar-pair">
								<span class="dk-bar v" style="height:{$dkM.uh}%" title="{$dk.t.stLegendUsers|escape}: {$dkM.users|escape}"></span>
								<span class="dk-bar d" style="height:{$dkM.sh}%" title="{$dk.t.stLegendSessions|escape}: {$dkM.sessions|escape}"></span>
							</div>
							<span class="dk-bar-label">{$dkM.label|escape}</span>
						</div>
					{/foreach}
				</div>
			</div>
		</div>
	{/if}

	<div class="dk-stats-grid">
		{if $dkGa.countries|@count}
			<section class="dk-card">
				<div class="dk-card-head"><h2 class="dk-hd">{$dk.t.stCountries|escape}</h2><span class="dk-head-meta">{$dkGa.countryCount|escape} {$dk.t.stCountriesSub|escape}</span></div>
				<ol class="dk-rank">
					{foreach from=$dkGa.countries item=dkC}
						<li><span class="dk-rank-n">{$dkC.name|escape}</span><span class="dk-rank-code">{$dkC.code|escape}</span><span class="dk-rank-bar"><i style="width:{$dkC.w}%"></i></span><span class="dk-rank-v">{$dkC.users|escape}</span><span class="dk-rank-p">{$dkC.pct|escape}</span></li>
					{/foreach}
				</ol>
			</section>
		{/if}
		{if $dkGa.cities|@count}
			<section class="dk-card">
				<div class="dk-card-head"><h2 class="dk-hd">{$dk.t.stCities|escape}</h2></div>
				<ol class="dk-rank">
					{foreach from=$dkGa.cities item=dkC}
						<li><span class="dk-rank-n">{$dkC.name|escape}</span><span class="dk-rank-code">{$dkC.code|escape}</span><span class="dk-rank-bar"><i style="width:{$dkC.w}%"></i></span><span class="dk-rank-v">{$dkC.users|escape}</span><span class="dk-rank-p"></span></li>
					{/foreach}
				</ol>
			</section>
		{/if}
		{if $dkGa.devices|@count}
			<section class="dk-card">
				<div class="dk-card-head"><h2 class="dk-hd">{$dk.t.stDevices|escape}</h2></div>
				<ol class="dk-rank">
					{foreach from=$dkGa.devices item=dkD}
						<li><span class="dk-rank-n">{$dkD.name|escape}</span><span class="dk-rank-code"></span><span class="dk-rank-bar"><i style="width:{$dkD.w}%"></i></span><span class="dk-rank-v">{$dkD.users|escape}</span><span class="dk-rank-p">{$dkD.pct|escape}</span></li>
					{/foreach}
				</ol>
			</section>
		{/if}
		{if $dkGa.channels|@count}
			<section class="dk-card">
				<div class="dk-card-head"><h2 class="dk-hd">{$dk.t.stChannels|escape}</h2></div>
				<ol class="dk-rank">
					{foreach from=$dkGa.channels item=dkD}
						<li><span class="dk-rank-n">{$dkD.name|escape}</span><span class="dk-rank-code"></span><span class="dk-rank-bar"><i style="width:{$dkD.w}%"></i></span><span class="dk-rank-v">{$dkD.users|escape}</span><span class="dk-rank-p">{$dkD.pct|escape}</span></li>
					{/foreach}
				</ol>
			</section>
		{/if}
	</div>

	{if $dkGa.pages|@count}
		<section class="dk-card">
			<div class="dk-card-head"><h2 class="dk-hd">{$dk.t.stPages|escape}</h2></div>
			<ol class="dk-toplist">
				{foreach from=$dkGa.pages item=dkP}
					<li><a href="{$dkP.path|escape}">{$dkP.title|escape}</a><span class="dk-mono">{$dkP.views|escape} {$dk.t.stViewsWord|escape}</span></li>
				{/foreach}
			</ol>
		</section>
	{/if}

	<p class="dk-muted dk-stats-note">{$dk.t.stSource|escape}</p>
{/if}
</div>
