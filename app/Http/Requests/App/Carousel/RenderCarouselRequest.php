<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Carousel;

use App\Enums\Carousel\Format;
use App\Enums\Carousel\Preset;
use App\Enums\Carousel\Size;
use App\Enums\Media\Type as MediaType;
use App\Models\CarouselTemplate;
use App\Models\Media;
use App\Models\Workspace;
use App\Support\Carousel\Slide;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RenderCarouselRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', CarouselTemplate::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'carousel_template_id' => [
                'nullable',
                'uuid',
                Rule::exists('carousel_templates', 'id')->where('workspace_id', $this->user()->current_workspace_id),
            ],
            'preset' => ['nullable', Rule::enum(Preset::class)],
            'size' => ['nullable', Rule::enum(Size::class)],
            'format' => ['required', Rule::enum(Format::class)],
            'author_name' => ['nullable', 'string', 'max:80'],
            'author_handle' => ['nullable', 'string', 'max:80'],
            'author_avatar_id' => ['nullable', 'uuid', Rule::exists(Media::class, 'id')
                ->where('mediable_type', Relation::getMorphAlias(Workspace::class))
                ->where('mediable_id', $this->user()->current_workspace_id)
                ->whereIn('collection', [Media::COLLECTION_UPLOADS, Media::COLLECTION_LIBRARY])
                ->where('type', MediaType::Image->value)],
            'author_verified' => ['nullable', 'boolean'],
            'slides' => ['required', 'array', 'min:'.Slide::MIN_SLIDES, 'max:'.Slide::MAX_SLIDES],
            'slides.*.heading' => ['required', 'string', 'max:'.Slide::HEADING_MAX],
            'slides.*.body' => ['nullable', 'string', 'max:'.Slide::BODY_MAX],
            'slides.*.image_id' => ['nullable', 'uuid', Rule::exists(Media::class, 'id')
                ->where('mediable_type', Relation::getMorphAlias(Workspace::class))
                ->where('mediable_id', $this->user()->current_workspace_id)
                ->whereIn('collection', [Media::COLLECTION_UPLOADS, Media::COLLECTION_LIBRARY])
                ->where('type', MediaType::Image->value)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slides.min' => 'A carousel needs at least '.Slide::MIN_SLIDES.' slides.',
            'slides.max' => 'A carousel takes at most '.Slide::MAX_SLIDES.' slides.',
            'slides.*.heading.required' => 'Give every slide a heading.',
        ];
    }
}
