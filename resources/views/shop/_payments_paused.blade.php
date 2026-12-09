{{-- shown wherever paying would be possible while payments are switched off from the dashboard --}}
<div class="pay-paused{{ ! empty($compact) ? ' compact' : '' }}" role="status">
<span class="pp-ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M7 15h3"/><path d="M15 15l4 4M19 15l-4 4"/></svg></span>
<div><b>پرداخت آنلاین موقتاً متوقف است</b><p>{{ \App\Support\SiteSwitch::paymentsPausedText() }}</p></div>
</div>
