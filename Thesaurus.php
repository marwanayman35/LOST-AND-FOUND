<?php

declare(strict_types=1);

namespace App\Services\Matching\Semantic;

/**
 * A small dictionary of MEANINGS for the semantic matching strategy.
 *
 * Words that mean the same object (e.g. "mobile", "smartphone", "هاتف") belong to one
 * concept ("phone"). Each concept also has a broader group ("electronics"), so two related
 * objects (a hoodie and a jacket) are still a little similar. Colours are a separate list,
 * because two reports with different colours are most likely different objects.
 *
 * Both English and Arabic words are listed, so an Arabic report can match an English one.
 */
final class Thesaurus
{
    /** concept => [broader group, words that mean it] */
    public const CONCEPTS = [
        'phone'      => ['electronics', ['phone', 'mobile', 'smartphone', 'cellphone', 'iphone',
                         'هاتف', 'موبايل', 'جوال', 'تليفون', 'تلفون', 'موبيل']],
        'earphones'  => ['electronics', ['earphones', 'earphone', 'earbuds', 'earbud', 'airpods', 'airpod',
                         'headphones', 'headphone', 'headset', 'buds', 'سماعة', 'سماعات', 'ايربودز']],
        'laptop'     => ['electronics', ['laptop', 'macbook', 'chromebook', 'لابتوب', 'لاب']],
        'tablet'     => ['electronics', ['tablet', 'ipad', 'تابلت', 'ايباد']],
        'charger'    => ['electronics', ['charger', 'cable', 'adapter', 'adaptor', 'powerbank', 'شاحن', 'كابل']],
        'calculator' => ['electronics', ['calculator', 'casio', 'حاسبة', 'كالكوليتر']],
        'usb'        => ['electronics', ['usb', 'flashdrive', 'pendrive', 'thumbdrive', 'flash', 'فلاشة', 'فلاشه']],
        'watch'      => ['accessories', ['watch', 'smartwatch', 'wristwatch', 'ساعة', 'ساعه']],
        'glasses'    => ['accessories', ['glasses', 'spectacles', 'eyeglasses', 'sunglasses', 'نظارة', 'نضارة']],
        'jewellery'  => ['accessories', ['ring', 'necklace', 'bracelet', 'earring', 'earrings', 'jewellery',
                         'jewelry', 'خاتم', 'سلسلة', 'انسيال', 'حلق']],
        'umbrella'   => ['accessories', ['umbrella', 'مظلة', 'شمسية']],
        'keys'       => ['keys', ['key', 'keys', 'keychain', 'keyring', 'مفتاح', 'مفاتيح']],
        'wallet'     => ['valuables', ['wallet', 'purse', 'cardholder', 'محفظة']],
        'money'      => ['valuables', ['money', 'cash', 'pounds', 'egp', 'dollars', 'فلوس', 'نقود']],
        'bag'        => ['bags', ['bag', 'backpack', 'rucksack', 'schoolbag', 'handbag', 'tote', 'satchel',
                         'حقيبة', 'شنطة', 'شنطه']],
        'idcard'     => ['documents', ['id', 'identity', 'carnet', 'badge', 'كارنيه', 'كارنية', 'هوية', 'بطاقة']],
        'bankcard'   => ['documents', ['visa', 'mastercard', 'credit', 'debit', 'atm']],
        'passport'   => ['documents', ['passport', 'جواز']],
        'book'       => ['stationery', ['book', 'textbook', 'novel', 'كتاب']],
        'notebook'   => ['stationery', ['notebook', 'copybook', 'notepad', 'notes', 'كشكول', 'دفتر', 'مذكرة']],
        'pen'        => ['stationery', ['pen', 'pencil', 'قلم', 'اقلام']],
        'jacket'     => ['clothing', ['jacket', 'coat', 'blazer', 'parka', 'جاكيت', 'جاكت', 'بالطو']],
        'sweater'    => ['clothing', ['hoodie', 'sweater', 'sweatshirt', 'jumper', 'pullover', 'cardigan',
                         'هودي', 'سويتشيرت', 'بلوفر']],
        'scarf'      => ['clothing', ['scarf', 'shawl', 'وشاح', 'كوفية', 'ايشارب']],
        'hat'        => ['clothing', ['hat', 'cap', 'beanie', 'قبعة', 'كاب']],
        'shoes'      => ['clothing', ['shoes', 'shoe', 'sneakers', 'trainers', 'boots', 'sandals', 'حذاء', 'كوتشي']],
        'bottle'     => ['containers', ['bottle', 'flask', 'thermos', 'tumbler', 'زجاجة', 'ازازة', 'زمزمية']],
        'bike'       => ['vehicles', ['bike', 'bicycle', 'دراجة', 'عجلة']],
    ];

    /** colour => words for it */
    public const COLOURS = [
        'black'  => ['black', 'اسود', 'سوداء'],
        'white'  => ['white', 'ابيض', 'بيضاء'],
        'grey'   => ['grey', 'gray', 'رمادي', 'رصاصي'],
        'silver' => ['silver', 'فضي'],
        'blue'   => ['blue', 'navy', 'ازرق', 'زرقاء', 'كحلي'],
        'red'    => ['red', 'maroon', 'burgundy', 'احمر', 'حمراء'],
        'green'  => ['green', 'اخضر', 'خضراء'],
        'yellow' => ['yellow', 'اصفر', 'صفراء'],
        'pink'   => ['pink', 'وردي', 'بمبي'],
        'purple' => ['purple', 'violet', 'بنفسجي'],
        'brown'  => ['brown', 'بني'],
        'beige'  => ['beige', 'بيج'],
        'orange' => ['orange', 'برتقالي'],
        'gold'   => ['gold', 'golden', 'ذهبي'],
    ];

    /**
     * Common Arabic words of lost and found reports and their English word (brands, parts,
     * materials, places), so the details of an Arabic report can meet those of an English one.
     */
    public const TRANSLATIONS = [
        'سامسونج' => 'samsung', 'سامسونغ' => 'samsung', 'ابل' => 'apple', 'ايفون' => 'iphone',
        'هواوي' => 'huawei', 'شاومي' => 'xiaomi', 'اوبو' => 'oppo', 'ديل' => 'dell', 'لينوفو' => 'lenovo',
        'تويوتا' => 'toyota', 'هيونداي' => 'hyundai', 'كيا' => 'kia', 'نايك' => 'nike', 'اديداس' => 'adidas',
        'كاسيو' => 'casio',
        'شاشة' => 'screen', 'قفل' => 'lock', 'صورة' => 'photo', 'جراب' => 'case', 'كفر' => 'case',
        'علبة' => 'case', 'حافظة' => 'case', 'غلاف' => 'cover', 'شفاف' => 'clear', 'شحن' => 'charging',
        'لاسلكي' => 'wireless', 'لاسلكية' => 'wireless', 'كارت' => 'card', 'كرت' => 'card',
        'ميدالية' => 'keychain', 'جلد' => 'leather', 'جلدي' => 'leather', 'جلدية' => 'leather',
        'بلاستيك' => 'plastic', 'معدن' => 'metal', 'مكسور' => 'broken', 'مشروخ' => 'cracked',
        'صغير' => 'small', 'صغيرة' => 'small', 'كبير' => 'big', 'كبيرة' => 'big', 'اسم' => 'name',
        'اسمي' => 'name', 'شعار' => 'logo', 'مقاس' => 'size', 'سيارة' => 'car', 'بيت' => 'house',
        'منزل' => 'house', 'مكتبة' => 'library', 'كافتيريا' => 'cafeteria', 'معمل' => 'lab',
        'بوابة' => 'gate', 'قاعة' => 'hall', 'مدرج' => 'hall', 'ملعب' => 'field', 'جراج' => 'parking',
        'موقف' => 'parking', 'مصلى' => 'prayer', 'طاولة' => 'table', 'مكتب' => 'desk', 'كرسي' => 'chair',
        'جامعة' => 'university', 'جامعي' => 'university', 'طالب' => 'student',
    ];

    /** Arabic words that say nothing about the object (English ones are in KeywordMatching) */
    public const ARABIC_STOP_WORDS = [
        'في', 'من', 'على', 'عن', 'الى', 'مع', 'هذا', 'هذه', 'ذلك', 'التي', 'الذي', 'كان', 'كانت', 'تم', 'لقد',
        'قد', 'عند', 'بعد', 'قبل', 'او', 'ثم', 'انا', 'لي', 'هو', 'هي', 'فيه', 'فيها', 'وجدت', 'فقدت', 'ضاع',
        'ضاعت', 'لقيت', 'لونه', 'لونها', 'يوم', 'امس', 'اليوم',
    ];

    /** @var array<string, string>|null normalised word => concept */
    private static ?array $conceptIndex = null;

    /** @var array<string, string>|null normalised word => colour */
    private static ?array $colourIndex = null;

    /** @var array<string, string>|null normalised Arabic word => English word */
    private static ?array $translationIndex = null;

    /** The English word for a listed Arabic word ("جراب" -> "case"); any other word is returned normalised. */
    public static function translate(string $word): string
    {
        if (self::$translationIndex === null) {
            self::$translationIndex = [];
            foreach (self::TRANSLATIONS as $arabic => $english) {
                self::$translationIndex[self::normalize($arabic)] = $english;
            }
        }
        $word = self::normalize($word);

        return self::$translationIndex[$word] ?? $word;
    }

    /** The concept a word means ("smartphones" -> "phone"), or null if the word is not listed. */
    public static function conceptOf(string $word): ?string
    {
        $index = self::conceptIndex();
        $word  = self::normalize($word);

        return $index[$word] ?? $index[self::stem($word)] ?? null;
    }

    public static function colourOf(string $word): ?string
    {
        $index = self::colourIndex();
        $word  = self::normalize($word);

        return $index[$word] ?? $index[self::stem($word)] ?? null;
    }

    /** The broader group of a concept ("phone" -> "electronics"). */
    public static function broaderOf(string $concept): ?string
    {
        return self::CONCEPTS[$concept][0] ?? null;
    }

    /**
     * Lower case, and the Arabic letters that are written in several ways made the same
     * (أ إ آ -> ا, ة -> ه, ى -> ي). "ال" (the) at the start of an Arabic word is removed.
     */
    public static function normalize(string $word): string
    {
        $word = mb_strtolower(trim($word));
        if (preg_match('/\p{Arabic}/u', $word) !== 1) {
            return $word;
        }

        $word = strtr($word, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        foreach (['وال', 'بال', 'فال', 'كال', 'ال'] as $prefix) {
            $length = mb_strlen($prefix);
            if (mb_substr($word, 0, $length) === $prefix && mb_strlen($word) - $length >= 3) {
                return mb_substr($word, $length);
            }
        }

        return $word;
    }

    /** A very light English stemmer for plurals: "keys" -> "key", "glasses" -> "glass", "batteries" -> "battery". */
    public static function stem(string $word): string
    {
        if (preg_match('/^[a-z]+$/', $word) !== 1 || strlen($word) <= 3) {
            return $word;
        }
        if (str_ends_with($word, 'ies') && strlen($word) > 4) {
            return substr($word, 0, -3) . 'y';
        }
        if (preg_match('/(s|x|z|ch|sh)es$/', $word) === 1) {
            return substr($word, 0, -2);
        }
        if (str_ends_with($word, 's') && !str_ends_with($word, 'ss')) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    /** @return array<string, string> */
    private static function conceptIndex(): array
    {
        if (self::$conceptIndex === null) {
            self::$conceptIndex = [];
            foreach (self::CONCEPTS as $concept => [, $words]) {
                foreach ($words as $word) {
                    self::$conceptIndex[self::normalize($word)] = $concept;
                }
            }
        }

        return self::$conceptIndex;
    }

    /** @return array<string, string> */
    private static function colourIndex(): array
    {
        if (self::$colourIndex === null) {
            self::$colourIndex = [];
            foreach (self::COLOURS as $colour => $words) {
                foreach ($words as $word) {
                    self::$colourIndex[self::normalize($word)] = $colour;
                }
            }
        }

        return self::$colourIndex;
    }
}
