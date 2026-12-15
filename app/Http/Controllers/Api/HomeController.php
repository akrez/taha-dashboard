<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Link\LinkResource;
use App\Http\Resources\Api\Project\ProjectResource;
use App\Http\Resources\Api\Slide\SlideResource;
use App\Services\LinkService;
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
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'visits' => $this->visitService->stats(),
            'slides' => SlideResource::collection($this->slideService->visible()),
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
        $provinces = $request->query('provinces', $request->query('province', []));

        if (is_string($provinces)) {
            $provinces = $provinces === '' ? [] : explode(',', $provinces);
        }

        $provinces = is_array($provinces)
            ? array_values(array_filter($provinces, fn ($province) => is_string($province) && $province !== ''))
            : [];

        $data = $this->projectService->dashboardCharts(
            $provinces,
            perPage: 10,
        );

        // فهرست صفحه‌بندی‌شده را به ساختار استاندارد data/meta لاراول تبدیل می‌کند.
        $data['projects'] = ProjectResource::collection($data['projects'])
            ->response()
            ->getData(true);

        return response()->json($data);
    }
}
