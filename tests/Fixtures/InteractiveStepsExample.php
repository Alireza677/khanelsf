<?php

namespace Tests\Fixtures;

use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/** Local test/demo content only. Never seeds an operational page or the media library. */
final class InteractiveStepsExample
{
    public static function data(array $mediaIds = []): array
    {
        $titles = ['امکان‌سنجی و مدل‌سازی اولیه', 'محاسبات سازه و نقشه‌های کارگاهی', 'برنامه‌ریزی و کنترل کیفیت تولید', 'نصب، نظارت و تحویل پروژه'];
        $descriptions = [
            'بررسی نیازها و شرایط پروژه؛ شکل‌دادن مسیر اجرا پیش از ورود به جزئیات.',
            'هماهنگی مدل سازه با معماری و آماده‌سازی نقشه‌های دقیق برای ساخت.',
            'برآورد مصالح و زمان، تولید قطعات و کنترل انطباق با نقشه‌های اجرایی.',
            'اجرای مرحله‌به‌مرحله، کنترل نهایی کیفیت و تحویل مستندات به کارفرما.',
        ];
        $details = [
            'خروجی این مرحله، مدل مفهومی و برنامه‌ای روشن برای تصمیم‌گیری آگاهانه است.',
            'جزئیات اتصالات و فهرست قطعات پیش از ورود به خط تولید بررسی و تأیید می‌شوند.',
            'کنترل ابعاد و کیفیت قطعات سازه سبک فولادی، پیش از ارسال به کارگاه انجام می‌شود.',
            'بازدید نهایی و ثبت نتایج آزمون‌ها، فرایند تحویل را شفاف و قابل پیگیری می‌کند.',
        ];
        $items = [];
        foreach ($titles as $index => $title) {
            $items[] = ['title' => $title, 'description' => '<p>'.$descriptions[$index].'</p>',
                'icon' => ['heroicon-o-cube-transparent', 'heroicon-o-pencil-square', 'heroicon-o-cog-6-tooth', 'heroicon-o-check-badge'][$index],
                'media_id' => $mediaIds[$index] ?? null, 'panel_title' => ['از نیاز تا یک طرح روشن', 'از مدل تا نقشه اجرایی', 'از نقشه تا قطعه دقیق', 'از اجرا تا تحویل مطمئن'][$index],
                'panel_description' => '<p>'.$details[$index].'</p>',
                'button' => ['label' => 'جزئیات این مرحله', 'action' => ['type' => 'custom_url', 'value' => '/workflow/step-'.($index + 1)]],
            ];
        }

        return ['content' => ['eyebrow' => 'ENGINEERING WORKFLOW', 'title' => 'چهار مرحله؛ از ایده تا تحویل',
            'description' => '<p>نمونه آزمایشی فرایند مهندسی خانه LSF؛ هر مرحله را انتخاب کنید تا تصویر و جزئیات آن نمایش داده شود.</p>', 'items' => $items],
            'settings' => ['heading_tag' => 'h2', 'section_layout' => ['spacing' => 'standard', 'surface' => 'dark', 'pattern' => 'fading_blueprint', 'width' => 'standard']]];
    }

    public static function media(User $user): array
    {
        $media = [];
        foreach (range(1, 4) as $phase) {
            $record = Media::create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Phase '.$phase,
                'file_name' => 'phase-'.$phase.'.svg', 'mime_type' => 'image/svg+xml', 'disk' => 'public', 'size' => 100,
                'manipulations' => [], 'custom_properties' => ['alt_text' => 'دیاگرام مرحله '.$phase.' فرایند مهندسی'], 'generated_conversions' => [], 'responsive_images' => []]);
            Storage::disk('public')->put($record->getPathRelativeToRoot(), file_get_contents(base_path('tests/Fixtures/interactive-steps/phase-'.$phase.'.svg')));
            $media[] = $record;
        }

        return $media;
    }

    public static function embedImages(string $markup, array $media): string
    {
        foreach ($media as $record) {
            $markup = str_replace($record->getUrl(), 'data:'.$record->mime_type.';base64,'.base64_encode(Storage::disk('public')->get($record->getPathRelativeToRoot())), $markup);
        }

        return $markup;
    }
}
