<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Link\LinkResource;
use App\Http\Resources\Api\News\NewsResource;
use App\Http\Resources\Api\Project\ProjectResource;
use App\Http\Resources\Api\Slide\SlideResource;
use App\Services\LinkService;
use App\Services\NewsService;
use App\Services\ProjectService;
use App\Services\SlideService;
use App\Services\VisitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        protected SlideService $slideService,
        protected VisitService $visitService,
        protected LinkService $linkService,
        protected ProjectService $projectService,
        protected NewsService $newsService,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'visits' => $this->visitService->stats(),
            'slides' => SlideResource::collection($this->slideService->visible()),
            'news' => NewsResource::collection($this->newsService->homeFeed()),
            'links' => LinkResource::collection($this->linkService->visible()),
            'date' => [
                'jalali' => verta()->now()->format('l j F Y'),
                'gregorian' => now()->format('l j F Y'),
            ],
        ]);
    }

    /**
     * داده‌های داشبورد مدیریتی (KPI): نمودارها به‌همراه بخش «جزییات پروژه».
     *
     * بخش جزییات پروژه با فهرست اختیاری «استان‌ها» (به‌صورت آرایه یا رشتهٔ
     * جداشده با کاما) فیلتر و با «صفحه» صفحه‌بندی می‌شود (۱۰ پروژه در هر صفحه).
     */
    public function charts(Request $request): JsonResponse
    {
        $provinces = $this->queryArray($request, 'provinces', 'province');
        $groups = $this->queryArray($request, 'groups', 'group');
        $statuses = $this->queryArray($request, 'statuses', 'status');
        $search = trim((string) $request->query('search', ''));

        $data = $this->projectService->dashboardCharts(
            $provinces,
            perPage: 10,
            filters: [
                'search' => $search,
                'groups' => $groups,
                'statuses' => $statuses,
            ],
        );

        // فهرست صفحه‌بندی‌شده را به ساختار استاندارد data/meta لاراول تبدیل می‌کند.
        $data['projects'] = ProjectResource::collection($data['projects'])
            ->response()
            ->getData(true);

        return response()->json($data);
    }

    /**
     * خواندن پارامتر آرایه‌ای از کوئری؛ هم آرایه و هم رشتهٔ جداشده با کاما پشتیبانی می‌شود.
     *
     * @return array<int, string>
     */
    private function queryArray(Request $request, string $plural, string $singular): array
    {
        $value = $request->query($plural, $request->query($singular, []));

        if (is_string($value)) {
            $value = $value === '' ? [] : explode(',', $value);
        }

        return is_array($value)
            ? array_values(array_filter($value, fn ($item) => is_string($item) && $item !== ''))
            : [];
    }
}
