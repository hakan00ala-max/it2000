{{-- Live Tehran clock with Jalali + Gregorian date, in the admin top bar on every page. Updated by the script in admin.layout from the server's time. --}}
@php
    $nowT = now()->setTimezone(\App\Support\Jalali::tz());
    $gMonths = ['', 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'];
@endphp
<div class="now-card" id="now-card" data-now="{{ now()->getTimestampMs() }}" data-tz="{{ \App\Support\Jalali::tz() }}" role="timer" aria-label="تاریخ و ساعت تهران">
<span class="now-clock"><time data-clock dir="ltr" aria-live="off">{{ fa($nowT->format('H:i:s')) }}</time></span>
<span class="now-dates">
<b class="now-jdate"><span class="now-wd" data-wd>{{ \App\Support\Jalali::WEEKDAYS[$nowT->dayOfWeek] }}</span> <span data-date>{{ jd($nowT, 'j F Y') }}</span></b>
<small class="now-gdate" data-gdate>{{ fa($nowT->format('j')) }} {{ $gMonths[(int) $nowT->format('n')] }} {{ fa($nowT->format('Y')) }}</small>
</span>
</div>
