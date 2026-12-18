<?php

namespace App\Http\Resources\Api\News;

use App\Services\FileService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'short_description' => $this->short_description,
            'description' => $this->description,
            // تاریخ در پایگاه داده میلادی است؛ نسخهٔ شمسی برای فرم و برچسب نمایش آماده می‌شود.
            'publish_date' => $this->publish_date?->format('Y-m-d'),
            'publish_date_jalali' => $this->publish_date ? verta($this->publish_date)->format('Y-m-d') : null,
            'publish_date_label' => $this->publish_date ? verta($this->publish_date)->format('j F Y') : null,
            'sort_order' => $this->sort_order,
            'is_visible' => $this->is_visible,
            'show_on_home' => $this->show_on_home,
            'image_url' => $this->file ? app(FileService::class)->url($this->file) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
