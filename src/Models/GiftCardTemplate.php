<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Flame\Database\Model;
use Igniter\System\Models\Concerns\Switchable;
use Illuminate\Support\Facades\App;

/**
 * Gift Card Design Template Model
 *
 * @property int $template_id
 * @property string $code
 * @property string $name
 * @property string $category
 * @property string|null $description
 * @property string|null $default_headline
 * @property string|null $default_message
 * @property string|null $badge_text
 * @property string $design_type
 * @property string $background_type
 * @property string $bg_primary
 * @property string $bg_secondary
 * @property string $accent_color
 * @property string $text_color
 * @property string|null $pattern
 * @property string $font_style
 * @property string|null $artwork_svg
 * @property string|null $cover_image
 * @property array|null $preset_amounts
 * @property array|null $translations
 * @property bool $allow_custom_design
 * @property bool $is_featured
 * @property int $priority
 * @property bool $status
 */
class GiftCardTemplate extends Model
{
    use Switchable;

    public const string SWITCHABLE_COLUMN = 'status';

    protected $table = 'gift_card_templates';

    protected $primaryKey = 'template_id';

    public $timestamps = true;

    protected $guarded = ['template_id'];

    protected $casts = [
        'preset_amounts' => 'array',
        'translations' => 'array',
        'allow_custom_design' => 'boolean',
        'is_featured' => 'boolean',
        'priority' => 'integer',
        'status' => 'boolean',
    ];

    public $relation = [
        'hasMany' => [
            'gift_cards' => [GiftCard::class, 'foreignKey' => 'template_id'],
        ],
    ];

    public static function getDropdownOptions(): array
    {
        return self::query()
            ->orderBy('priority')
            ->orderBy('template_id')
            ->get()
            ->mapWithKeys(fn(self $tpl): array => [$tpl->template_id => $tpl->localized('name')])
            ->all();
    }

    public static function categoryOptions(): array
    {
        return [
            'classic' => 'lang:rossinipaolo.giftcards::default.categories.classic',
            'birthday' => 'lang:rossinipaolo.giftcards::default.categories.birthday',
            'holiday' => 'lang:rossinipaolo.giftcards::default.categories.holiday',
            'love' => 'lang:rossinipaolo.giftcards::default.categories.love',
            'thank_you' => 'lang:rossinipaolo.giftcards::default.categories.thank_you',
            'celebration' => 'lang:rossinipaolo.giftcards::default.categories.celebration',
            'gourmet' => 'lang:rossinipaolo.giftcards::default.categories.gourmet',
            'business' => 'lang:rossinipaolo.giftcards::default.categories.business',
            'custom' => 'lang:rossinipaolo.giftcards::default.categories.custom',
        ];
    }

    public static function patternOptions(): array
    {
        return [
            'gold_foil' => 'Gold Foil Shimmer',
            'confetti' => 'Festive Confetti',
            'stars' => 'Starlight Sparkle',
            'waves' => 'Silk Waves',
            'botanical' => 'Botanical Leaves',
            'grid' => 'Architectural Grid',
            'stripes' => 'Executive Diagonal',
            'minimal' => 'Clean Minimal',
        ];
    }

    public static function fontStyleOptions(): array
    {
        return [
            'serif' => 'Editorial Serif',
            'sans' => 'Modern Sans',
            'display' => 'Bold Display',
            'mono' => 'Precision Mono',
        ];
    }

    public static function artworkOptions(): array
    {
        return [
            'gift' => 'Gift Box',
            'crown' => 'Atelier Crown',
            'cake' => 'Birthday Cake',
            'snowflake' => 'Winter Snowflake',
            'heart' => 'Heart',
            'leaf' => 'Botanical Leaf',
            'utensils' => 'Culinary Fork & Spoon',
            'sparkles' => 'Celebration Sparkles',
            'award' => 'VIP Ribbon',
            'camera' => 'Custom Photo Studio',
        ];
    }

    public function localized(string $field, ?string $locale = null): string
    {
        $locale = strtolower(trim((string) ($locale ?: App::getLocale() ?: 'en')));
        $short = explode('_', str_replace('-', '_', $locale))[0];
        $translations = is_array($this->translations) ? $this->translations : [];

        $translationKey = $field === 'default_headline' ? 'headline' : $field;

        foreach ([$locale, $short, 'en'] as $candidate) {
            if ($candidate !== '' && !empty($translations[$candidate][$translationKey])) {
                return (string) $translations[$candidate][$translationKey];
            }
        }

        return (string) ($this->{$field} ?? '');
    }

    public function toFrontendPayload(?string $locale = null): array
    {
        return [
            'template_id' => $this->template_id,
            'code' => $this->code,
            'category' => $this->category,
            'name' => $this->localized('name', $locale),
            'description' => $this->localized('description', $locale),
            'headline' => $this->localized('default_headline', $locale),
            'default_message' => $this->localized('default_message', $locale),
            'badge_text' => $this->localized('badge_text', $locale),
            'design_type' => $this->design_type,
            'background_type' => $this->background_type,
            'bg_primary' => $this->bg_primary ?: '#181412',
            'bg_secondary' => $this->bg_secondary ?: '#3B2C1A',
            'accent_color' => $this->accent_color ?: '#EAB308',
            'text_color' => $this->text_color ?: '#FFFFFF',
            'pattern' => $this->pattern ?: 'gold_foil',
            'font_style' => $this->font_style ?: 'serif',
            'artwork_svg' => $this->artwork_svg ?: 'gift',
            'cover_image_url' => $this->coverImageUrl(),
            'allow_custom_design' => (bool) $this->allow_custom_design,
            'is_featured' => (bool) $this->is_featured,
            'preset_amounts' => $this->preset_amounts,
        ];
    }

    public function coverImageUrl(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://') || str_starts_with($this->cover_image, '/')) {
            return $this->cover_image;
        }

        return function_exists('media_url') ? media_url($this->cover_image) : url('storage/' . ltrim($this->cover_image, '/'));
    }
}
