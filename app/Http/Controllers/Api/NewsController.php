<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\News\StoreNewsRequest;
use App\Http\Requests\Api\News\UpdateNewsRequest;
use App\Http\Resources\Api\News\NewsResource;
use App\Models\News;
use App\Services\NewsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class NewsController extends Controller
{
    public function index(NewsService $news): JsonResponse
    {
        return NewsResource::collection($news->index())->response();
    }

    public function show(News $news): JsonResponse
    {
        return (new NewsResource($news->load('file')))->response();
    }

    public function store(StoreNewsRequest $request, NewsService $news): JsonResponse
    {
        $item = $news->create(
            Arr::except($request->validated(), ['image']),
            $request->file('image'),
            $request->user()->id,
        );

        return (new NewsResource($item->load('file')))->response()->setStatusCode(201);
    }

    public function update(UpdateNewsRequest $request, News $news, NewsService $service): JsonResponse
    {
        $service->update(
            $news,
            Arr::except($request->validated(), ['image']),
            $request->file('image'),
        );

        return (new NewsResource($news->load('file')))->response();
    }

    public function destroy(News $news, NewsService $service): JsonResponse
    {
        $service->delete($news);

        return response()->json(['message' => 'خبر حذف شد.']);
    }

    /**
     * فهرست عمومی اخبار منتشرشده برای صفحهٔ آرشیو (بدون نیاز به ورود).
     */
    public function publicFeed(NewsService $news): JsonResponse
    {
        return NewsResource::collection($news->published())->response();
    }

    /**
     * جزئیات عمومی یک خبر منتشرشده؛ در غیر این صورت ۴۰۴.
     */
    public function publicShow(News $news, NewsService $service): JsonResponse
    {
        $published = $service->findPublished($news);

        abort_if($published === null, 404);

        return (new NewsResource($published))->response();
    }
}
