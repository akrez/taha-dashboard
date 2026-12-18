<?php

namespace App\Services;

use App\Models\News;
use Hekmatinasser\Verta\Verta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class NewsService
{
    public function __construct(protected FileService $files) {}

    /**
     * اخبار منتشرشده (نمایش‌دار و رسیده به تاریخ انتشار)، به‌ترتیب نمایش.
     */
    public function published(): Collection
    {
        return $this->publishedQuery()->get();
    }

    /**
     * اخبار منتشرشده‌ای که باید در ردیف صفحهٔ اول نمایش داده شوند.
     */
    public function homeFeed(): Collection
    {
        return $this->publishedQuery()
            ->where('show_on_home', true)
            ->get();
    }

    /**
     * همهٔ اخبار، به‌ترتیب نمایش، برای صفحهٔ مدیریت.
     */
    public function index(): Collection
    {
        return News::query()
            ->with('file')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * نسخهٔ منتشرشدهٔ یک خبر مشخص؛ در صورت نبودن/منتشرنبودن، null برمی‌گرداند.
     */
    public function findPublished(News $news): ?News
    {
        return $this->publishedQuery()
            ->whereKey($news->getKey())
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $image, ?int $createdBy): News
    {
        $news = new News($data);
        $news->created_by = $createdBy;
        $news->publish_date = $this->normalizeDate($data['publish_date'] ?? null);

        if ($image) {
            $news->file_hash = $this->files->store($image, $createdBy)?->hash;
        }

        $news->save();

        return $news;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(News $news, array $data, ?UploadedFile $image = null): News
    {
        $news->fill($data);

        if (array_key_exists('publish_date', $data)) {
            $news->publish_date = $this->normalizeDate($data['publish_date'] ?? null);
        }

        if ($image) {
            $news->file_hash = $this->files->store($image, $news->created_by)?->hash;
        }

        $news->save();

        return $news;
    }

    public function delete(News $news): void
    {
        $news->delete();
    }

    /**
     * سازندهٔ کوئری اخبار منتشرشده؛ تاریخ خالی به‌معنای «همین حالا» و منتشرشده است.
     */
    private function publishedQuery()
    {
        return News::query()
            ->with('file')
            ->where('is_visible', true)
            ->where(fn ($query) => $query
                ->whereNull('publish_date')
                ->orWhereDate('publish_date', '<=', today()))
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * تاریخ شمسی ورودی را به تاریخ میلادی تبدیل می‌کند؛ تاریخ خالی یعنی امروز.
     */
    private function normalizeDate(?string $jalali): Carbon
    {
        if ($jalali === null || $jalali === '') {
            return now()->startOfDay();
        }

        return Verta::parse($jalali)->toCarbon()->startOfDay();
    }
}
