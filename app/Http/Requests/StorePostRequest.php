<?php

namespace App\Http\Requests;

use App\Models\Post;
use App\Services\RichText;
use App\Services\VideoTranscoder;
use App\Support\Loc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Post::class);
    }

    public function rules(): array
    {
        $maxKb = (int) config('mdjob.uploads.post_image_max_kb');
        $maxImages = (int) config('mdjob.uploads.gallery_max_images');
        $kinds = app(VideoTranscoder::class)->available() ? Post::KINDS : array_diff(Post::KINDS, ['video']);
        $imageRule = [File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max($maxKb),
            'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'];

        return [
            'kind' => ['required', Rule::in($kinds)],
            'source_lang' => ['required', Rule::in(Loc::LOCALES)],
            'image' => ['required_if:kind,image', 'nullable', ...$imageRule],
            'images' => ['required_if:kind,gallery', 'nullable', 'array', 'min:2', 'max:'.$maxImages],
            'images.*' => ['required', ...$imageRule],
            // Container is checked here; ffprobe checks the actual streams afterwards.
            'video' => ['required_if:kind,video', 'nullable', 'file', 'max:'.(int) config('mdjob.video.max_upload_kb'),
                'mimetypes:video/mp4,video/quicktime,video/webm,video/x-matroska,video/3gpp,video/3gpp2'],
            'caption' => ['required_if:kind,image,gallery,video', 'nullable', 'string', 'max:2000'],
            'body_html' => ['required_if:kind,text', 'nullable', 'string', 'max:20000'],
            'role' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'salary' => ['nullable', 'string', 'max:120'],
            'openings' => ['required', 'integer', 'min:1', 'max:10000'],
            'deadline' => ['nullable', 'date', 'after_or_equal:today', 'before:+2 years'],
            'contact' => ['nullable', 'string', 'max:120'],
            'job_listing_id' => ['nullable', 'integer', Rule::exists('job_listings', 'id')->where('employer_id', $this->user()->id)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // The sanitised text must not be empty (e.g. a body of only tags or a pasted script).
                if ($this->input('kind') === 'text'
                    && RichText::plain(app(RichText::class)->sanitize($this->input('body_html'))) === '') {
                    $validator->errors()->add('body_html', __('ui.composerError'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'body_html' => __('ui.postTypeText'),
            'caption' => __('ui.caption'),
            'role' => __('ui.role'),
            'openings' => __('ui.openings'),
            'deadline' => __('ui.deadline'),
            'image' => __('ui.uploadImage'),
            'images' => __('ui.uploadImages'),
            'images.*' => __('ui.uploadImages'),
            'video' => __('ui.uploadVideo'),
        ];
    }
}
