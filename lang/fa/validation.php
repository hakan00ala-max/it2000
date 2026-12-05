<?php

// Persian validation messages. Before this file existed, form errors on the site showed in English
// (for example "The آدرس field is required."). Field names come from each controller's attribute list.

return [
    'accepted' => ':attribute باید پذیرفته شود.',
    'after' => ':attribute باید تاریخی بعد از :date باشد.',
    'after_or_equal' => ':attribute باید تاریخی برابر یا بعد از :date باشد.',
    'alpha_dash' => ':attribute فقط می‌تواند حروف، عدد، خط تیره و زیرخط داشته باشد.',
    'array' => ':attribute باید یک فهرست باشد.',
    'before' => ':attribute باید تاریخی قبل از :date باشد.',
    'before_or_equal' => ':attribute باید تاریخی برابر یا قبل از :date باشد.',
    'between' => [
        'array' => ':attribute باید بین :min و :max مورد داشته باشد.',
        'file' => 'حجم :attribute باید بین :min و :max کیلوبایت باشد.',
        'numeric' => ':attribute باید بین :min و :max باشد.',
        'string' => ':attribute باید بین :min و :max حرف باشد.',
    ],
    'boolean' => ':attribute فقط می‌تواند بله یا خیر باشد.',
    'confirmed' => 'تکرار :attribute با آن یکسان نیست.',
    'current_password' => 'رمز عبور فعلی درست نیست.',
    'date' => ':attribute یک تاریخ معتبر نیست.',
    'different' => ':attribute و :other باید متفاوت باشند.',
    'digits' => ':attribute باید :digits رقم باشد.',
    'digits_between' => ':attribute باید بین :min و :max رقم باشد.',
    'distinct' => ':attribute تکراری است.',
    'email' => ':attribute باید یک ایمیل معتبر باشد.',
    'exists' => ':attribute انتخاب‌شده معتبر نیست.',
    'file' => ':attribute باید یک فایل باشد.',
    'gte' => [
        'numeric' => ':attribute باید بزرگ‌تر یا مساوی :value باشد.',
    ],
    'image' => ':attribute باید یک تصویر باشد.',
    'in' => ':attribute انتخاب‌شده معتبر نیست.',
    'integer' => ':attribute باید عدد صحیح باشد.',
    'lte' => [
        'numeric' => ':attribute باید کوچک‌تر یا مساوی :value باشد.',
    ],
    'max' => [
        'array' => ':attribute نباید بیشتر از :max مورد داشته باشد.',
        'file' => 'حجم :attribute نباید بیشتر از :max کیلوبایت باشد.',
        'numeric' => ':attribute نباید بیشتر از :max باشد.',
        'string' => ':attribute نباید بیشتر از :max حرف باشد.',
    ],
    'mimes' => ':attribute باید فایلی از نوع :values باشد.',
    'mimetypes' => ':attribute باید فایلی از نوع :values باشد.',
    'min' => [
        'array' => ':attribute باید حداقل :min مورد داشته باشد.',
        'file' => 'حجم :attribute باید حداقل :min کیلوبایت باشد.',
        'numeric' => ':attribute باید حداقل :min باشد.',
        'string' => ':attribute باید حداقل :min حرف باشد.',
    ],
    'numeric' => ':attribute باید عدد باشد.',
    'regex' => 'قالب :attribute معتبر نیست.',
    'required' => 'وارد کردن :attribute الزامی است.',
    'required_if' => 'وقتی :other برابر :value است، :attribute الزامی است.',
    'required_with' => 'وقتی :values وارد شده، :attribute الزامی است.',
    'same' => ':attribute و :other باید یکسان باشند.',
    'size' => [
        'numeric' => ':attribute باید :size باشد.',
        'string' => ':attribute باید :size حرف باشد.',
    ],
    'string' => ':attribute باید متن باشد.',
    'unique' => 'این :attribute قبلاً ثبت شده است.',
    'uploaded' => 'بارگذاری :attribute ناموفق بود.',
    'url' => ':attribute باید یک آدرس اینترنتی معتبر باشد.',

    'custom' => [],

    // shared field names; controllers can still pass their own names
    'attributes' => [
        'mobile' => 'شماره موبایل',
        'code' => 'کد',
        'password' => 'رمز عبور',
        'name' => 'نام',
        'title' => 'عنوان',
        'email' => 'ایمیل',
        'address_id' => 'آدرس',
        'qty' => 'تعداد',
    ],
];
