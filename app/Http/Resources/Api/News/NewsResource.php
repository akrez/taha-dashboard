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
            // تاریخ‌ها در پایگاه داده میلادی هستند؛ نسخهٔ شمسی برای فرم و برچسب نمایش آماده می‌شود.
            'publish_date' => $this->publish_date?->format('Y-m-d H:i'),
            'publish_date_jalali' => $this->publish_date ? verta($this->publish_date)->format('Y-m-d H:i') : null,
            'publish_date_label' => $this->publish_date
                ? verta($this->publish_date)->format('j F Y').' - '.verta($this->publish_date)->format('H:i')
                : null,
            'expiry_date' => $this->expiry_date?->format('Y-m-d H:i'),
            'expiry_date_jalali' => $this->expiry_date ? verta($this->expiry_date)->format('Y-m-d H:i') : null,
            'expiry_date_label' => $this->expiry_date
                ? verta($this->expiry_date)->format('j F Y').' - '.verta($this->expiry_date)->format('H:i')
                : null,
            'show_on_home' => $this->show_on_home,
            'image_url' => $this->file ? app(FileService::class)->url($this->file) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
