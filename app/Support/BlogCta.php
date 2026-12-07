<?php

namespace App\Support;

/**
 * The call-to-action box under every blog article. Texts and the main link come from
 * admin settings (section «کادر دعوت به اقدام پایین مقاله‌ها»); empty fields fall back to defaults.
 */
class BlogCta
{
    public const DEFAULT_TITLE = 'برای انتخاب درست، با کارشناس ما مشورت کنید';

    public const DEFAULT_TEXT = 'هنوز مطمئن نیستید کدام مدل مناسب کار شماست؟ کارشناسان ما رایگان راهنمایی‌تان می‌کنند تا با بودجه‌ای که دارید بهترین انتخاب را داشته باشید.';

    public const DEFAULT_BUTTON = 'مشاهده محصولات و تخفیف‌ها';

    public static function enabled(): bool
    {
        return setting('blog_cta_enabled', '1') !== '0';
    }

    /** @return array{title: string, text: string, button: string, link: string, tel: string, phone: string, whatsapp: ?string} */
    public static function data(): array
    {
        $phone = (string) setting('phone', '021-41603');

        return [
            'title' => (string) setting('blog_cta_title', self::DEFAULT_TITLE),
            'text' => (string) setting('blog_cta_text', self::DEFAULT_TEXT),
            'button' => (string) setting('blog_cta_button', self::DEFAULT_BUTTON),
            'link' => safe_url(setting('blog_cta_link'), route('discounts')),
            'tel' => preg_replace('/\D/', '', digits_en($phone)),
            'phone' => $phone,
            'whatsapp' => self::whatsappUrl(setting('whatsapp')),
        ];
    }

    /** "0912 123 4567" / "+98912..." / "98912..." -> https://wa.me/98912...; anything else -> null. */
    public static function whatsappUrl(?string $number): ?string
    {
        $d = preg_replace('/\D/', '', digits_en((string) $number));
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (str_starts_with($d, '0')) {
            $d = '98'.substr($d, 1);
        }

        return strlen($d) >= 10 && strlen($d) <= 15 ? 'https://wa.me/'.$d : null;
    }
}
