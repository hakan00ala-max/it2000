{{-- Discount code box. $s = cart summary. $outside = true when rendered inside another <form> (checkout): the inputs then point to standalone forms by id. --}}
@php($c = $s['coupon'] ?? ['code' => null, 'amount' => 0, 'error' => null])
@php($fa = ! empty($outside) ? 'coupon-apply' : null)
@php($fr = ! empty($outside) ? 'coupon-remove' : null)
<div class="coupon" aria-labelledby="cp-title">
<h3 id="cp-title" class="coupon-title">کد تخفیف</h3>
@if ($c['code'] && ! $c['error'])
<div class="coupon-on" role="status"><span>کد <b class="ltr">{{ $c['code'] }}</b> اعمال شد</span>
@if ($fr)<button class="btn sm ghost" type="submit" form="{{ $fr }}">حذف کد</button>
@else<form method="POST" action="{{ route('cart.coupon.remove') }}">@csrf<button class="btn sm ghost" type="submit">حذف کد</button></form>@endif
</div>
@else
@if (! $fa)<form method="POST" action="{{ route('cart.coupon') }}">@csrf @endif
<div class="f coupon-row">
<label for="cp-code" class="sr-only">کد تخفیف</label>
<input id="cp-code" name="code" @if ($fa) form="{{ $fa }}" @endif value="{{ old('code', $c['code']) }}" placeholder="کد تخفیف را وارد کنید" autocomplete="off" autocapitalize="characters" maxlength="50" class="ltr"
 @if ($errors->has('code') || $c['error']) aria-invalid="true" aria-describedby="cp-err" @endif>
<button class="btn sm out" type="submit" @if ($fa) form="{{ $fa }}" @endif>اعمال</button>
</div>
@if (! $fa)</form>@endif
@if ($errors->has('code') || $c['error'])<p id="cp-err" class="coupon-err">{{ $errors->first('code') ?: $c['error'] }}
@if ($c['error'])@if ($fr) <button class="link" type="submit" form="{{ $fr }}">حذف کد</button>@else<form method="POST" action="{{ route('cart.coupon.remove') }}" style="display:inline">@csrf<button class="link" type="submit">حذف کد</button></form>@endif @endif</p>@endif
@endif
</div>
