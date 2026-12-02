<?php

namespace App\Filament\Forms;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Concerns\HasLabel;
use Nomanur\FilamentSeoPro\DTOs\SeoAnalysisResult;
use Nomanur\FilamentSeoPro\Services\SeoAnalyzer;
use Nomanur\FilamentSeoPro\Services\SeoScoreCalculator;

class SeoAudit extends Component
{
    use HasLabel;

    protected string $view = 'filament.forms.seo-audit';

    protected string $titleField = '';

    protected string $descriptionField = '';

    protected ?string $fallbackTitleField = null;

    protected ?string $fallbackDescriptionField = null;

    protected ?string $contentField = null;

    protected ?string $slugField = null;

    protected ?string $keywordField = null;

    protected string $auditLabel;

    public static function make(string $name = 'seo_audit'): static
    {
        $static = app(static::class);
        $static->statePath($name);
        $static->hiddenLabel();
        $static->dehydrated(false);
        $static->columnSpanFull();
        $static->auditLabel = __('SEO check');

        return $static;
    }

    public function auditLabel(string $label): static
    {
        $this->auditLabel = $label;

        return $this;
    }

    public function titleField(string $field): static
    {
        $this->titleField = $field;

        return $this;
    }

    public function descriptionField(string $field): static
    {
        $this->descriptionField = $field;

        return $this;
    }

    public function fallbackTitleField(string $field): static
    {
        $this->fallbackTitleField = $field;

        return $this;
    }

    public function fallbackDescriptionField(string $field): static
    {
        $this->fallbackDescriptionField = $field;

        return $this;
    }

    public function contentField(?string $field): static
    {
        $this->contentField = $field;

        return $this;
    }

    public function slugField(?string $field): static
    {
        $this->slugField = $field;

        return $this;
    }

    public function keywordField(?string $field): static
    {
        $this->keywordField = $field;

        return $this;
    }

    public function getAuditLabel(): string
    {
        return $this->auditLabel;
    }

    /**
     * @return array{
     *     score: int,
     *     grade: string,
     *     color: string,
     *     title_length: int,
     *     description_length: int,
     *     title_min: int,
     *     title_max: int,
     *     description_min: int,
     *     description_max: int,
     *     checks: list<array{label: string, status: string, message: string}>
     * }
     */
    public function getAudit(callable $get): array
    {
        $title = self::plain($get($this->titleField));
        if ($title === '' && $this->fallbackTitleField !== null) {
            $title = self::plain($get($this->fallbackTitleField));
        }

        $description = self::plain($get($this->descriptionField));
        if ($description === '' && $this->fallbackDescriptionField !== null) {
            $description = self::plain($get($this->fallbackDescriptionField));
        }

        return self::analyze(
            title: $title,
            description: $description,
            content: $this->contentField !== null ? self::plain($get($this->contentField)) : null,
            slug: $this->slugField !== null ? self::plain($get($this->slugField)) : null,
            keyword: $this->keywordField !== null ? self::plain($get($this->keywordField)) : null,
        );
    }

    /**
     * @return array{
     *     score: int,
     *     grade: string,
     *     color: string,
     *     title_length: int,
     *     description_length: int,
     *     title_min: int,
     *     title_max: int,
     *     description_min: int,
     *     description_max: int,
     *     checks: list<array{label: string, status: string, message: string}>
     * }
     */
    public static function analyze(
        string $title,
        string $description,
        ?string $content = null,
        ?string $slug = null,
        ?string $keyword = null,
    ): array {
        $result = app(SeoAnalyzer::class)->analyze([
            'title' => $title,
            'description' => $description,
            'focus_keyword' => $keyword ?? '',
            'content' => $content ?? '',
            'slug' => $slug ?? '',
            'url' => '',
        ]);

        $categories = ['Title', 'Meta Description'];
        if ($slug !== null) {
            $categories[] = 'URL';
        }
        if ($content !== null) {
            $categories[] = 'Content';
            $categories[] = 'Links';
        }

        $checks = array_values(array_filter(
            $result->checks,
            function ($check) use ($categories, $keyword): bool {
                if (! in_array($check->category, $categories, true)) {
                    return false;
                }

                if ($keyword === null && str_starts_with($check->key, 'keyword_')) {
                    return false;
                }

                return true;
            },
        ));

        $scored = app(SeoScoreCalculator::class)->calculate(new SeoAnalysisResult(
            checks: $checks,
            score: 0,
            grade: '',
        ));

        return [
            'score' => $scored['score'],
            'grade' => $scored['grade'],
            'color' => match (true) {
                $scored['score'] <= 30 => '#dc2626',
                $scored['score'] <= 60 => '#d97706',
                $scored['score'] <= 80 => '#2563eb',
                default => '#16a34a',
            },
            'title_length' => mb_strlen($title),
            'description_length' => mb_strlen($description),
            'title_min' => (int) config('filament-seo-pro.title_length.min', 50),
            'title_max' => (int) config('filament-seo-pro.title_length.max', 60),
            'description_min' => (int) config('filament-seo-pro.description_length.min', 120),
            'description_max' => (int) config('filament-seo-pro.description_length.max', 160),
            'checks' => array_map(fn ($check): array => [
                'label' => $check->label,
                'status' => $check->status->value,
                'message' => $check->message,
            ], $checks),
        ];
    }

    private static function plain(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (is_array($value)) {
            $locale = app()->getLocale();
            $picked = $value[$locale] ?? reset($value);

            return is_string($picked) ? trim($picked) : '';
        }

        return '';
    }
}
