{{-- Call to action under each article. $c = App\Support\BlogCta::data() --}}
<section class="post-cta" aria-labelledby="post-cta-h">
<div class="post-cta-ico" aria-hidden="true"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 01-11.6 7.1L4 20.5l1.4-5A8 8 0 1121 12z"/><path d="M8.5 10.5h7M8.5 13.5h4"/></svg></div>
<div class="post-cta-txt"><h2 id="post-cta-h">{{ $c['title'] }}</h2><p>{{ $c['text'] }}</p></div>
<div class="post-cta-btns">
<a class="btn" href="{{ $c['link'] }}" data-track="blog_cta">{{ $c['button'] }} <span aria-hidden="true">←</span></a>
<a class="btn cta-call" href="tel:{{ $c['tel'] }}" data-track="call_click"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/></svg><span class="ltr">{{ fa($c['phone']) }}</span></a>
@if ($c['whatsapp'])<a class="btn cta-wa" href="{{ $c['whatsapp'] }}" target="_blank" rel="noopener" data-track="whatsapp_click"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.4z"/></svg>مشاوره در واتس‌اپ</a>@endif
</div>
<ul class="post-cta-perks"><li>ضمانت اصالت کالا</li><li>ارسال سریع به سراسر کشور</li><li>مشاوره رایگان پیش از خرید</li></ul>
</section>
