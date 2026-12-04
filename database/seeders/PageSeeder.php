<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Seeds default content and upgrades untouched drafts from the original seeder.
 */
class PageSeeder extends Seeder
{
    // Fingerprints of the original title, meta description and body, with LF line endings.
    private const LEGACY_DRAFTS = [
        'about' => '2b13543e95a538075d8fc8f52521e253bdb504fae4541e7dc03bf0108864610a',
        'contact' => '6d914160594dce63469660cb009bd042cc4d001b7bd7d4c8dc2c3baca5fb0f58',
        'terms' => 'bb8e97cf5221878d50e1135d538b0ddffaf6bd04a6324b5f93f4a6aca96dd52e',
    ];

    public function run(): void
    {
        foreach ($this->pages() as $slug => $defaults) {
            $legacyFingerprint = self::LEGACY_DRAFTS[$slug] ?? null;
            $defaults['is_published'] = $legacyFingerprint !== null;
            $page = Page::firstOrCreate(['slug' => $slug], $defaults);

            if ($legacyFingerprint === null || $page->is_published) {
                continue;
            }

            $body = str_replace("\r\n", "\n", (string) $page->body);
            $fingerprint = hash('sha256', $page->title."\n".$page->meta_description."\n".$body);

            if ($fingerprint === $legacyFingerprint) {
                Page::whereKey($page->id)->where('is_published', false)->where([
                    'title' => $page->title,
                    'meta_description' => $page->meta_description,
                    'body' => $page->body,
                ])->update($defaults);
            }
        }
    }

    private function pages(): array
    {
        return [
            'about' => [
                'title' => 'دربارهٔ ایلنیا',
                'meta_description' => 'ایلنیا؛ عسل طبیعی و محصولات اصیل، به رسم نیاکان.',
                'body' => <<<'MD'
                ## به رسم نیاکان

                نام «ایلنیا» برای ما یعنی **به رسم نیاکان**. کارمان را با عسل شروع کرده‌ایم و می‌خواهیم خوراکی‌های طبیعی و اصیل جایی ساده برای پیدا کردن و خریدن داشته باشند.

                وقتی برای خرید عسل سر می‌زنید، وزن، قیمت و توضیحات هر محصول را در صفحهٔ خودش می‌بینید. توضیحاتی که دربارهٔ محصول می‌نویسیم، بر اطلاعاتی استوار است که بتوانیم تأیید کنیم.

                [دیدن محصولات ایلنیا](/products)
                MD,
            ],
            'contact' => [
                'title' => 'تماس با ما',
                'meta_description' => 'راه‌های ارتباط با ایلنیا.',
                'body' => <<<'MD'
                ## پیگیری سفارش

                برای دیدن وضعیت خریدتان، با شمارهٔ موبایلی که هنگام خرید وارد کردید به [سفارش‌های من](/account/orders) بروید. اگر کد رهگیری پستی برای سفارش ثبت شده باشد، همان‌جا نمایش داده می‌شود.
                MD,
            ],
            'shipping' => [
                'title' => 'شرایط ارسال',
                'meta_description' => 'روش و هزینهٔ ارسال سفارش‌های ایلنیا.',
                'body' => <<<'MD'
                ## روش ارسال

                همهٔ سفارش‌ها با **پست** ارسال می‌شوند. هزینهٔ ارسال و شرط ارسال رایگان در کادر بالای همین صفحه آمده و همیشه با مبلغی که در سبد خرید می‌بینید یکی است.

                ## مراحل سفارش

                1. بعد از پرداخت موفق، پیامک تأیید سفارش برایتان فرستاده می‌شود.
                2. سفارش آماده و بسته‌بندی می‌شود.
                3. بعد از تحویل به پست، **کد رهگیری** در صفحهٔ «سفارش‌های من» نمایش داده می‌شود.

                ## زمان ارسال

                [مثلاً: سفارش‌ها حداکثر تا ... روز کاری بعد از پرداخت به پست تحویل داده می‌شوند. زمان رسیدن به شهرهای مختلف معمولاً ... روز است.]

                ## آسیب در حمل

                [اگر بسته آسیب‌دیده برسد، مشتری چه کند؟ مثلاً: تا ... ساعت با عکس بسته به ما خبر دهید.]
                MD,
            ],
            'terms' => [
                'title' => 'قوانین و مقررات',
                'meta_description' => 'قوانین خرید از فروشگاه ایلنیا.',
                'body' => <<<'MD'
                این صفحه نسخهٔ اولیهٔ شرایط خرید از ایلنیاست.

                ## ثبت سفارش و مبلغ خرید

                قیمت‌ها به **تومان** نمایش داده می‌شوند. پیش از پرداخت، وزن و تعداد محصولات، هزینهٔ ارسال و مبلغ نهایی را در خلاصهٔ سفارش بررسی کنید.

                برای ورود به حساب، شمارهٔ موبایل و کد یک‌بارمصرف لازم است. کد ورود را فقط در صفحهٔ ورود سایت وارد کنید.

                ## ارسال و پیگیری

                سفارش‌ها با **پست** ارسال می‌شوند. پیش از ثبت سفارش، نام گیرنده، شمارهٔ تماس، نشانی و کد پستی را بررسی کنید. وضعیت سفارش و کد رهگیری ثبت‌شده در [سفارش‌های من](/account/orders) قابل مشاهده است.

                ## مشکلات سفارش و مرجوعی

                اگر کالای دریافتی با سفارش شما مطابقت ندارد یا بسته آسیب دیده است، شمارهٔ سفارش و در صورت امکان عکس بسته را برای پیگیری نگه دارید. جزئیات فرایند رسیدگی و مرجوعی به این صفحه اضافه خواهد شد.

                راه‌های پشتیبانی در صفحهٔ [تماس با ما](/contact) درج می‌شوند.
                MD,
            ],
        ];
    }
}
