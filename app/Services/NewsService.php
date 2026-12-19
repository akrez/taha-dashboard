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
     * اخبار منتشرشده (تاریخ انتشار رسیده و تاریخ انقضا نرسیده يا نداشته)،
     * به‌ترتیب نزولی تاریخ انتشار.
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
     * همهٔ اخبار، به‌ترتیب نزولی تاریخ انتشار، برای صفحهٔ مدیریت.
     */
    public function index(): Collection
    {
        return News::query()
            ->with('file')
            ->orderByDesc('publish_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * نسخهٔ منتشرشدهٔ یک خبر مشخص؛ در صورت منتشرنبودن، null برمی‌گرداند.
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

        if ($image) {
            $news->file_hash = $this->files->store($image, $createdBy)?->hash;
        }

        $this->fillDates($news, $data);
        $news->save();

        return $news;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(News $news, array $data, ?UploadedFile $image = null): News
    {
        $news->fill($data);

        if ($image) {
            $news->file_hash = $this->files->store($image, $news->created_by)?->hash;
        }

        $this->fillDates($news, $data);
        $news->save();

        return $news;
    }

    public function delete(News $news): void
    {
        $news->delete();
    }

    /**
     * تاریخ‌های شمسی فرم را به میلادی تبدیل و روی مدل می‌نشاند.
     * تاریخ انتشار خالی یعنی «امروز» و تاریخ انقضای خالی یعنی «بدون انقضا».
     *
     * @param  array<string, mixed>  $data
     */
    private function fillDates(News $news, array $data): void
    {
        $news->publish_date = $this->toGregorian($data['publish_date'] ?? null) ?? now();
        $news->expiry_date = $this->toGregorian($data['expiry_date'] ?? null);
    }

    /**
     * سازندهٔ کوئری اخبار منتشرشده.
     */
    private function publishedQuery()
    {
        return News::query()
            ->with('file')
            ->where(fn ($query) => $query
                ->whereNull('publish_date')
                ->orWhere('publish_date', '<=', now()))
            ->where(fn ($query) => $query
                ->whereNull('expiry_date')
                ->orWhere('expiry_date', '>=', now()))
            ->orderByDesc('publish_date')
            ->orderByDesc('id');
    }

    /**
     * تاریخ و ساعت شمسی Y-m-d H:i را به Carbon میلادی تبدیل می‌کند؛ خالی یعنی null.
     */
    private function toGregorian(?string $jalali): ?Carbon
    {
        if ($jalali === null || $jalali === '') {
            return null;
        }

        return Verta::parse($jalali)->toCarbon();
    }
}
