import {
    BarChart,
    PieChart,
} from '@mui/x-charts';
import {
    AccessTime as AccessTimeIcon,
    BarChart as BarChartIcon,
    CalendarToday as CalendarTodayIcon,
    FiberManualRecord as LiveDotIcon,
    Insights as InsightsIcon,
    Link as LinkIcon,
    PieChartOutlined as PieChartOutlineIcon,
    TrendingUp as TrendingUpIcon,
} from '@mui/icons-material';
import {
    Box,
    Button,
    Card,
    Chip,
    CircularProgress,
    Typography,
} from '@mui/material';
import { alpha } from '@mui/material/styles';
import axios from 'axios';
import { useEffect, useState } from 'react';
import { useOutletContext } from 'react-router-dom';
import DashboardProjectsOverview from './DashboardProjectsOverview';
import NewsStrip from './NewsStrip';
import SlidesCarousel, { SLIDESHOW_HEIGHT } from './SlidesCarousel';
import SlideshowSidebar from './SlideshowSidebar';

const faMonths = [
    'فروردین',
    'اردیبهشت',
    'خرداد',
    'تیر',
    'مرداد',
    'شهریور',
    'مهر',
    'آبان',
    'آذر',
    'دی',
    'بهمن',
    'اسفند',
];

/**
 * پیکربندی محور عمودی به‌گونه‌ای که فقط اعداد صحیح نمایش داده شوند.
 */
function integerAxis(data) {
    const max = Math.max(0, ...data.map((value) => Number(value) || 0));
    const step = max <= 5 ? 1 : Math.ceil(max / 5);
    const axisMax = max <= 5 ? Math.max(1, max) : step * 5;

    return {
        min: 0,
        max: axisMax,
        tickNumber: max <= 5 ? axisMax + 1 : 6,
        valueFormatter: (value) =>
            Number.isInteger(value) ? Number(value).toLocaleString('fa-IR') : '',
    };
}

/**
 * نمایش خلاصهٔ مبلغ ریالی برای برچسب‌ها و محور نمودار.
 */
function formatRialCompact(value) {
    const amount = Number(value) || 0;

    if (amount >= 1_000_000_000) {
        return `${(amount / 1_000_000_000).toLocaleString('fa-IR', { maximumFractionDigits: 1 })} میلیارد`;
    }

    if (amount >= 1_000_000) {
        return `${(amount / 1_000_000).toLocaleString('fa-IR', { maximumFractionDigits: 1 })} میلیون`;
    }

    return amount.toLocaleString('fa-IR');
}

function rialAxis(data) {
    return {
        ...integerAxis(data),
        valueFormatter: (value) =>
            Number.isFinite(value) ? formatRialCompact(value) : '',
    };
}

function PremiumCard({ title, subtitle, icon, badge, kpiTotal, kpiLabel, kpiCurrent, kpiCurrentLabel, gradient, gridColumn, gridRow, children }) {
    return (
        <Card
            sx={{
                height: '100%',
                gridColumn,
                gridRow,
                display: 'flex',
                flexDirection: 'column',
                borderRadius: 2.5,
                boxShadow: '0 4px 18px rgba(0, 0, 0, 0.05)',
                border: '1px solid rgba(226, 232, 240, 0.85)',
                transition: 'all 0.25s ease',
                '&:hover': {
                    transform: 'translateY(-3px)',
                    boxShadow: '0 8px 24px rgba(37, 99, 235, 0.12)',
                    borderColor: 'rgba(59, 130, 246, 0.35)',
                },
                position: 'relative',
                overflow: 'hidden',
                '&::before': {
                    content: '""',
                    position: 'absolute',
                    top: 0,
                    right: 0,
                    left: 0,
                    height: '3px',
                    background: gradient || 'linear-gradient(90deg, #0a1128 0%, #2563eb 50%, #38bdf8 100%)',
                },
            }}
        >
            {/* Header */}
            <Box
                sx={{
                    px: 2.5,
                    pt: 2.2,
                    pb: 1.2,
                    display: 'flex',
                    alignItems: 'flex-start',
                    justifyContent: 'space-between',
                    borderBottom: '1px solid rgba(241, 245, 249, 0.9)',
                }}
            >
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.25 }}>
                    <Box
                        sx={{
                            width: 36,
                            height: 36,
                            borderRadius: '8px',
                            bgcolor: 'rgba(37, 99, 235, 0.08)',
                            color: '#1d4ed8',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            flexShrink: 0,
                        }}
                    >
                        {icon}
                    </Box>
                    <Box>
                        <Typography variant="subtitle1" fontWeight={700} sx={{ color: '#0f172a', lineHeight: 1.3, fontSize: '0.95rem' }}>
                            {title}
                        </Typography>
                        <Typography variant="caption" sx={{ color: '#64748b', fontSize: '0.73rem', display: 'block', mt: 0.25 }}>
                            {subtitle}
                        </Typography>
                    </Box>
                </Box>
                {badge && (
                    <Chip
                        label={badge}
                        size="small"
                        sx={{
                            bgcolor: 'rgba(37, 99, 235, 0.08)',
                            color: '#1d4ed8',
                            fontWeight: 600,
                            fontSize: '0.7rem',
                            height: 22,
                        }}
                    />
                )}
            </Box>

            {/* KPI Stat Banner if provided */}
            {kpiTotal != null && (
                <Box
                    sx={{
                        px: 2.5,
                        py: 1.2,
                        bgcolor: 'rgba(248, 250, 252, 0.8)',
                        borderBottom: '1px solid rgba(226, 232, 240, 0.6)',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        flexWrap: 'wrap',
                        gap: 1,
                    }}
                >
                    <Box sx={{ display: 'flex', alignItems: 'baseline', gap: 0.75 }}>
                        <Typography variant="caption" sx={{ color: '#64748b', fontWeight: 500, fontSize: '0.72rem' }}>
                            {kpiLabel}:
                        </Typography>
                        <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128', fontSize: '1.05rem', lineHeight: 1 }}>
                            {kpiTotal}
                        </Typography>
                        <Typography variant="caption" sx={{ color: '#64748b', fontSize: '0.7rem' }}>
                            بازدید
                        </Typography>
                    </Box>

                    {kpiCurrent != null && (
                        <Chip
                            label={`${kpiCurrentLabel}: ${kpiCurrent}`}
                            size="small"
                            sx={{
                                bgcolor: '#e0f2fe',
                                color: '#0369a1',
                                fontWeight: 600,
                                fontSize: '0.7rem',
                                height: 22,
                            }}
                        />
                    )}
                </Box>
            )}

            {/* Chart Area */}
            <Box sx={{ p: 2, flexGrow: 1, display: 'flex', flexDirection: 'column' }}>
                {children}
            </Box>
        </Card>
    );
}

export default function DashboardIndex() {
    const { visits, slides, news, links, loading } = useOutletContext();
    const [chartData, setChartData] = useState(null);
    const [chartLoading, setChartLoading] = useState(true);

    // داده‌های نمودارهای واقعی پس از رندر شدن صفحه با AJAX دریافت می‌شوند.
    useEffect(() => {
        let active = true;

        axios
            .get('/api/dashboard-charts')
            .then((response) => {
                if (active) {
                    setChartData(response.data);
                }
            })
            .catch(() => {
                if (active) {
                    setChartData(null);
                }
            })
            .finally(() => {
                if (active) {
                    setChartLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, []);

    if (loading) {
        return (
            <Box
                sx={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    minHeight: '60vh',
                }}
            >
                <CircularProgress />
            </Box>
        );
    }

    const topLinks = (links ?? []).filter((link) => link.show_in_top);
    const bottomLinks = (links ?? []).filter((link) => link.show_in_bottom);
    const sidebarLinks = (links ?? []).filter((link) => link.show_in_sidebar);

    // واقعی: داده‌های آمار زنده بازدیدها از بک‌اند
    const hourlyData = visits?.hourlyChart?.data ?? [];
    const hourlyLabels = (visits?.hourlyChart?.labels ?? []).map((h) => `${Number(h)}:00`);
    const totalHourly = hourlyData.reduce((acc, v) => acc + Number(v || 0), 0);
    const currentHour = visits?.currentHourTotal ?? (hourlyData[hourlyData.length - 1] || 0);

    const dailyData = visits?.dailyChart?.data ?? [];
    const dailyLabels = (visits?.dailyChart?.labels ?? []).map((d) => `روز ${Number(d)}`);
    const totalDaily = dailyData.reduce((acc, v) => acc + Number(v || 0), 0);
    const currentDay = visits?.currentDayTotal ?? (dailyData[dailyData.length - 1] || 0);

    const monthlyData = visits?.monthlyChart?.data ?? [];
    const monthlyLabels = (visits?.monthlyChart?.labels ?? []).map((m) => faMonths[Number(m) - 1] ?? m);
    const totalMonthly = monthlyData.reduce((acc, v) => acc + Number(v || 0), 0);
    const currentYear = visits?.currentYearTotal ?? totalMonthly;
    const currentMonth = visits?.currentMonthTotal ?? (monthlyData[monthlyData.length - 1] || 0);

    const groupChart = chartData?.projectsByGroup ?? { labels: [], data: [] };
    const statusChart = chartData?.projectsByStatus ?? { labels: [], data: [] };
    const civilChart = chartData?.projectsByCivil ?? { labels: [], data: [] };
    const contractChart = chartData?.projectsByContract ?? { labels: [], data: [] };
    const activityChart = chartData?.projectsByActivity ?? { labels: [], data: [] };
    const topApprovedChart = chartData?.topApprovedProjects ?? { labels: [], data: [] };
    const groupTotal = groupChart.data.reduce((acc, value) => acc + Number(value || 0), 0);
    const statusTotal = statusChart.data.reduce((acc, value) => acc + Number(value || 0), 0);
    const topApprovedTotal = topApprovedChart.data.reduce((acc, value) => acc + Number(value || 0), 0);
    const groupYAxis = integerAxis(groupChart.data);
    const statusYAxis = integerAxis(statusChart.data);
    const topApprovedYAxis = rialAxis(topApprovedChart.data);

    // نمودارهای دایره‌ای سومین کارت: عنوان، داده‌ها، رنگ‌ها و مجموع
    // هر نمودار یک خانوادهٔ رنگی متمایز با طیف روشن→تیره دارد تا سه نمودار
    // از هم جدا و درون هر نمودار طیف رنگی زیبایی دیده شود.
    const pieCharts = [
        {
            key: 'civil',
            title: 'وضعیت عمرانی',
            chart: civilChart,
            // خانوادهٔ آبی/نیلی
            colors: ['#1e3a8a', '#2563eb', '#60a5fa', '#bfdbfe'],
        },
        {
            key: 'contract',
            title: 'نوع قراردادها',
            chart: contractChart,
            // خانوادهٔ سبز زمردی
            colors: ['#047857', '#10b981', '#5eead4', '#a7f3d0'],
        },
        {
            key: 'activity',
            title: 'جاری / غیر جاری',
            chart: activityChart,
            // خانوادهٔ کهربایی/نارنجی
            colors: ['#c2410c', '#f59e0b', '#fcd34d', '#fde68a'],
        },
    ].map((pie) => {
        const data = pie.chart.labels.map((label, index) => ({
            id: index,
            label,
            value: Number(pie.chart.data[index] || 0),
        }));
        const total = data.reduce((acc, item) => acc + item.value, 0);

        return { ...pie, data, total };
    });
    const activeProjectsCount = pieCharts[0]?.total ?? 0;

    return (
        <>
            {/* تعریف گرادیان‌های SVG برای رنگ‌بندی ستون‌های نمودارها */}
            <svg width="0" height="0" style={{ position: 'absolute' }} aria-hidden="true" focusable="false">
                <defs>
                    <linearGradient id="kpiGroupGradient" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#60a5fa" />
                        <stop offset="100%" stopColor="#1d4ed8" />
                    </linearGradient>
                    <linearGradient id="kpiStatusGradient" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#38bdf8" />
                        <stop offset="100%" stopColor="#0284c7" />
                    </linearGradient>
                    <linearGradient id="kpiApprovedGradient" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#34d399" />
                        <stop offset="100%" stopColor="#0f766e" />
                    </linearGradient>
                </defs>
            </svg>
            <Box sx={{ position: 'relative' }}>
                <Box
                    component="img"
                    src="/banner.png"
                    alt="بنر"
                    sx={{
                        display: 'block',
                        width: '100%',
                        height: 'auto',
                        borderRadius: 0,
                    }}
                />
                <Box
                    sx={{
                        position: 'absolute',
                        inset: 0,
                        display: 'flex',
                        justifyContent: 'flex-start',
                        p: { xs: 1.5, sm: 2.5, md: 3 },
                        pointerEvents: 'none',
                    }}
                >
                    <Box
                        component="img"
                        src="/logo.png"
                        alt="لوگوی پروژه"
                        sx={{
                            display: 'block',
                            width: 'auto',
                            height: '100%',
                            objectFit: 'contain',
                        }}
                    />
                </Box>
            </Box>

            {topLinks.length > 0 && (
                <Box
                    component="nav"
                    sx={{
                        display: 'flex',
                        flexWrap: 'wrap',
                        alignItems: 'center',
                        justifyContent: 'center',
                        gap: { xs: 0.5, sm: 1 },
                        bgcolor: 'primary.main',
                        color: 'primary.contrastText',
                        px: { xs: 1, sm: 3 },
                        py: 0.75,
                        boxShadow: '0 2px 6px rgba(0, 0, 0, 0.12)',
                    }}
                >
                    {topLinks.map((link) => (
                        <Button
                            key={link.id}
                            component="a"
                            href={link.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            color="inherit"
                            sx={{
                                px: { xs: 1, sm: 1.5 },
                                py: 0.5,
                                fontSize: 18,
                                fontWeight: 600,
                                textTransform: 'none',
                                transition: 'background-color 150ms ease',
                                '&:hover': {
                                    bgcolor: (theme) =>
                                        alpha(theme.palette.common.white, 0.18),
                                },
                            }}
                        >
                            {link.title}
                        </Button>
                    ))}
                </Box>
            )}

            {slides.length > 0 && sidebarLinks.length > 0 ? (
                <Box sx={{ display: 'flex', alignItems: 'stretch', height: SLIDESHOW_HEIGHT }}>
                    {/* In RTL the first flex child sits on the right, so the
                        rail lines up with the right side of the slideshow. */}
                    <SlideshowSidebar links={sidebarLinks} />
                    <Box sx={{ flexGrow: 1, minWidth: 0 }}>
                        <SlidesCarousel slides={slides} />
                    </Box>
                </Box>
            ) : (
                <SlidesCarousel slides={slides} />
            )}

            {/* بخش جزییات پروژه: شاخص‌های کلیدی، فیلترها، نقشه و جدول */}
            <DashboardProjectsOverview />

            {/* عنوان بخش داشبورد مدیریتی و شاخص‌های کلیدی عملکرد */}
            <Box
                sx={{
                    px: { xs: 2, sm: 3 },
                    mt: 3.5,
                    mb: 2.5,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    flexWrap: 'wrap',
                    gap: 1.5,
                }}
            >
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.25 }}>
                    <Box
                        sx={{
                            width: 4,
                            height: 24,
                            borderRadius: 2,
                            bgcolor: '#2563eb',
                        }}
                    />
                    <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128', fontSize: '1.15rem' }}>
                        داشبورد مدیریتی و تحلیل شاخص‌های عملکرد (KPI)
                    </Typography>
                </Box>
                <Chip
                    label="آمار و شاخص‌های تحلیلی پروژه‌ها"
                    size="small"
                    sx={{
                        bgcolor: '#0a1128',
                        color: '#ffffff',
                        fontWeight: 600,
                        fontSize: '0.75rem',
                        px: 0.5,
                    }}
                />
            </Box>

            {/* دو نمودار واقعی شاخص‌های عملکرد (KPI) */}
            <Box
                sx={{
                    display: 'grid',
                    gap: 2.5,
                    px: { xs: 2, sm: 3 },
                    mb: 4,
                    gridTemplateColumns: {
                        xs: '1fr',
                        md: 'repeat(2, minmax(0, 1fr))',
                        lg: 'repeat(3, minmax(0, 1fr))',
                    },
                }}
            >
                {/* نمودار واقعی ۱: تعداد پروژه‌های جاری هر گروه */}
                <PremiumCard
                    title="تعداد پروژه‌های جاری هر گروه"
                    subtitle="پروژه‌های فعال سیستمی با وضعیت فعالیت «جاری»"
                    icon={<BarChartIcon fontSize="small" />}
                    badge={`${Number(groupTotal).toLocaleString('fa-IR')} پروژه`}
                    gradient="linear-gradient(90deg, #0a1128 0%, #1d4ed8 100%)"
                    gridColumn={{ xs: 'auto', md: '1' }}
                    gridRow={{ xs: 'auto', md: 1 }}
                >
                    {chartLoading ? (
                        <Box sx={{ width: '100%', height: 330, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <CircularProgress size={32} />
                        </Box>
                    ) : (
                        <Box sx={{ width: '100%', height: 330 }}>
                            <BarChart
                                height={330}
                                xAxis={[{
                                    scaleType: 'band',
                                    data: groupChart.labels.length ? groupChart.labels : ['—'],
                                    height: 112,
                                    tickLabelInterval: () => true,
                                    tickLabelStyle: { fontSize: 11, angle: -90, textAnchor: 'start', fill: '#ffffff', stroke: '#0a1128', strokeWidth: 3, paintOrder: 'stroke', strokeLinejoin: 'round', fontWeight: 800 },
                                }]}
                                yAxis={[groupYAxis]}
                                series={[
                                    {
                                        data: groupChart.data.length ? groupChart.data : [0],
                                        color: '#1d4ed8',
                                        barLabel: (item) => Number(item.value).toLocaleString('fa-IR'),
                                        barLabelPlacement: 'outside',
                                    },
                                ]}
                                hideLegend
                                borderRadius={5}
                                grid={{ horizontal: true }}
                                margin={{ top: 20, bottom: 0, left: 30, right: 12 }}
                                slotProps={{
                                    barLabel: {
                                        style: { fill: '#0f172a', fontWeight: 700, fontSize: 13 },
                                    },
                                }}
                                sx={{
                                    '& .MuiBarChart-element': { fill: 'url(#kpiGroupGradient)' },
                                    '& .MuiChartsGrid-line': { stroke: 'rgba(148, 163, 184, 0.25)' },
                                }}
                            />
                        </Box>
                    )}
                </PremiumCard>

                {/* نمودار واقعی ۲: تعداد پروژه‌ها از نظر وضعیت */}
                <PremiumCard
                    title="تعداد پروژه‌ها از نظر وضعیت از ابتدای شرکت"
                    subtitle="پروژه‌های فعال سیستمی به تفکیک وضعیت فعالیت"
                    icon={<InsightsIcon fontSize="small" />}
                    badge={`${Number(statusTotal).toLocaleString('fa-IR')} پروژه`}
                    gradient="linear-gradient(90deg, #1d4ed8 0%, #0284c7 100%)"
                    gridColumn={{ xs: 'auto', md: '1' }}
                    gridRow={{ xs: 'auto', md: 2 }}
                >
                    {chartLoading ? (
                        <Box sx={{ width: '100%', height: 330, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <CircularProgress size={32} />
                        </Box>
                    ) : (
                        <Box sx={{ width: '100%', height: 330 }}>
                            <BarChart
                                height={330}
                                xAxis={[{
                                    scaleType: 'band',
                                    data: statusChart.labels.length ? statusChart.labels : ['—'],
                                    height: 112,
                                    tickLabelInterval: () => true,
                                    tickLabelStyle: { fontSize: 11, angle: -90, textAnchor: 'start', fill: '#ffffff', stroke: '#0a1128', strokeWidth: 3, paintOrder: 'stroke', strokeLinejoin: 'round', fontWeight: 800 },
                                }]}
                                yAxis={[statusYAxis]}
                                series={[
                                    {
                                        data: statusChart.data.length ? statusChart.data : [0],
                                        color: '#0284c7',
                                        barLabel: (item) => Number(item.value).toLocaleString('fa-IR'),
                                        barLabelPlacement: 'outside',
                                    },
                                ]}
                                hideLegend
                                borderRadius={5}
                                grid={{ horizontal: true }}
                                margin={{ top: 20, bottom: 0, left: 30, right: 12 }}
                                slotProps={{
                                    barLabel: {
                                        style: { fill: '#0f172a', fontWeight: 700, fontSize: 13 },
                                    },
                                }}
                                sx={{
                                    '& .MuiBarChart-element': { fill: 'url(#kpiStatusGradient)' },
                                    '& .MuiChartsGrid-line': { stroke: 'rgba(148, 163, 184, 0.25)' },
                                }}
                            />
                        </Box>
                    )}
                </PremiumCard>

                {/* کارت سوم: سه نمودار دایره‌ای (درصد) */}
                <PremiumCard
                    title="وضعیت قراردادها"
                    subtitle="نسبت پروژه‌های فعال از سه منظر"
                    icon={<PieChartOutlineIcon fontSize="small" />}
                    badge={`${Number(activeProjectsCount).toLocaleString('fa-IR')} پروژه`}
                    gradient="linear-gradient(90deg, #0284c7 0%, #0ea5e9 100%)"
                    gridColumn={{ xs: 'auto', md: '2 / span 2' }}
                    gridRow={{ xs: 'auto', md: 1 }}
                >
                    {chartLoading ? (
                        <Box sx={{ width: '100%', height: 330, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <CircularProgress size={32} />
                        </Box>
                    ) : (
                        <Box
                            sx={{
                                width: '100%',
                                height: 330,
                                display: 'grid',
                                gridTemplateColumns: 'repeat(3, minmax(0, 1fr))',
                                gap: 1,
                                alignItems: 'stretch',
                            }}
                        >
                            {pieCharts.map((pie) => (
                                <Box
                                    key={pie.key}
                                    sx={{
                                        display: 'flex',
                                        flexDirection: 'column',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        height: '100%',
                                        minWidth: 0,
                                    }}
                                >
                                    <Typography
                                        variant="caption"
                                        sx={{
                                            color: '#0f172a',
                                            fontWeight: 700,
                                            fontSize: '0.72rem',
                                            textAlign: 'center',
                                            mb: 0.5,
                                        }}
                                    >
                                        {pie.title}
                                    </Typography>

                                    <Box sx={{ width: '100%', height: 210 }}>
                                        <PieChart
                                            series={[{
                                                data: pie.data,
                                                innerRadius: '45%',
                                                outerRadius: '88%',
                                                paddingAngle: 2,
                                                cornerRadius: 4,
                                                arcLabel: (item) =>
                                                    pie.total ? `${Math.round((item.value / pie.total) * 100)}%` : '',
                                                arcLabelMinAngle: 28,
                                            }]}
                                            colors={pie.colors}
                                            hideLegend
                                            height={210}
                                            margin={{ top: 6, bottom: 6, left: 6, right: 6 }}
                                            slotProps={{
                                                arcLabel: {
                                                    style: { fontSize: 12, fontWeight: 800, fill: '#ffffff' },
                                                },
                                            }}
                                        />
                                    </Box>

                                    <Box
                                        sx={{
                                            display: 'flex',
                                            flexWrap: 'wrap',
                                            gap: 0.5,
                                            justifyContent: 'center',
                                            mt: 0.5,
                                        }}
                                    >
                                        {pie.data.map((item, index) => (
                                            <Box
                                                key={item.id}
                                                sx={{ display: 'flex', alignItems: 'center', gap: 0.4 }}
                                            >
                                                <Box
                                                    sx={{
                                                        width: 8,
                                                        height: 8,
                                                        borderRadius: '50%',
                                                        bgcolor: pie.colors[index % pie.colors.length],
                                                        flexShrink: 0,
                                                    }}
                                                />
                                                <Typography
                                                    variant="caption"
                                                    sx={{ fontSize: '0.64rem', color: '#334155', whiteSpace: 'nowrap' }}
                                                >
                                                    {item.label} ({pie.total ? Math.round((item.value / pie.total) * 100) : 0}٪)
                                                </Typography>
                                            </Box>
                                        ))}
                                    </Box>
                                </Box>
                            ))}
                        </Box>
                    )}
                </PremiumCard>

                {/* نمودار جدید: بیشترین تایید از نظر کارفرما */}
                <PremiumCard
                    title="بیشترین تایید از نظر کارفرما"
                    subtitle="۱۰ پروژه با بیشترین مجموع قیمت تاییدی صورت‌وضعیت‌ها"
                    icon={<TrendingUpIcon fontSize="small" />}
                    badge={`${formatRialCompact(topApprovedTotal)} ریال`}
                    gradient="linear-gradient(90deg, #0f766e 0%, #10b981 100%)"
                    gridColumn={{ xs: 'auto', md: '2 / span 2' }}
                    gridRow={{ xs: 'auto', md: 2 }}
                >
                    {chartLoading ? (
                        <Box sx={{ width: '100%', height: 330, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                            <CircularProgress size={32} />
                        </Box>
                    ) : (
                        <Box sx={{ width: '100%', height: 330 }}>
                            <BarChart
                                height={330}
                                xAxis={[{
                                    scaleType: 'band',
                                    data: topApprovedChart.labels.length ? topApprovedChart.labels : ['—'],
                                    height: 112,
                                    tickLabelInterval: () => true,
                                    tickLabelStyle: { fontSize: 11, angle: -90, textAnchor: 'start', fill: '#ffffff', stroke: '#0a1128', strokeWidth: 3, paintOrder: 'stroke', strokeLinejoin: 'round', fontWeight: 800 },
                                }]}
                                yAxis={[topApprovedYAxis]}
                                series={[
                                    {
                                        data: topApprovedChart.data.length ? topApprovedChart.data : [0],
                                        color: '#10b981',
                                        barLabel: (item) => formatRialCompact(item.value),
                                        barLabelPlacement: 'outside',
                                    },
                                ]}
                                hideLegend
                                borderRadius={5}
                                grid={{ horizontal: true }}
                                margin={{ top: 20, bottom: 0, left: 30, right: 12 }}
                                slotProps={{
                                    barLabel: {
                                        style: { fill: '#0f172a', fontWeight: 700, fontSize: 12 },
                                    },
                                }}
                                sx={{
                                    '& .MuiBarChart-element': { fill: 'url(#kpiApprovedGradient)' },
                                    '& .MuiChartsGrid-line': { stroke: 'rgba(148, 163, 184, 0.25)' },
                                }}
                            />
                        </Box>
                    )}
                </PremiumCard>
            </Box>

            {/* ردیف اخبار بالای نمودارهای آمار بازدید */}
            <NewsStrip news={news} />

            {/* بخش لینک‌ها بالای نمودارهای آمار بازدید */}
            {bottomLinks.length > 0 && (
                <Box
                    sx={{
                        px: { xs: 2, sm: 3 },
                        mt: 4,
                        mb: 1.5,
                        display: 'flex',
                        alignItems: 'center',
                        gap: 1.25,
                    }}
                >
                    <Box sx={{ width: 4, height: 24, borderRadius: 2, bgcolor: '#1d4ed8' }} />
                    <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128', fontSize: '1.15rem' }}>
                        لینک‌های مفید
                    </Typography>
                </Box>
            )}

            {bottomLinks.length > 0 && (
                <Box
                    sx={{
                        display: 'grid',
                        gap: 2,
                        px: { xs: 2, sm: 3 },
                        mb: 3,
                        gridTemplateColumns: {
                            xs: 'repeat(3, minmax(0, 1fr))',
                            sm: 'repeat(4, minmax(0, 1fr))',
                            md: 'repeat(6, minmax(0, 1fr))',
                            xl: 'repeat(12, minmax(0, 1fr))',
                        },
                    }}
                >
                    {bottomLinks.map((link) => (
                        <Card
                            key={link.id}
                            component="a"
                            href={link.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            elevation={0}
                            sx={{
                                display: 'flex',
                                flexDirection: 'column',
                                height: '100%',
                                overflow: 'hidden',
                                textDecoration: 'none',
                                color: 'text.primary',
                                border: '1px solid',
                                borderColor: 'divider',
                                transition: 'transform 150ms ease, box-shadow 150ms ease',
                                '&:hover': {
                                    transform: 'translateY(-2px)',
                                    boxShadow: 3,
                                },
                            }}
                        >
                            <Box
                                sx={{
                                    width: '100%',
                                    aspectRatio: '1 / 1',
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    bgcolor: 'action.hover',
                                    backgroundImage: link.file_url
                                        ? `url(${link.file_url})`
                                        : 'none',
                                    backgroundSize: 'cover',
                                    backgroundPosition: 'center',
                                }}
                            >
                                {!link.file_url && <LinkIcon color="disabled" />}
                            </Box>
                            <Typography
                                variant="caption"
                                sx={{
                                    p: 1,
                                    fontWeight: 700,
                                    textAlign: 'center',
                                    overflow: 'hidden',
                                    textOverflow: 'ellipsis',
                                    whiteSpace: 'nowrap',
                                }}
                            >
                                {link.title}
                            </Typography>
                        </Card>
                    ))}
                </Box>
            )}

            {/* عنوان بخش آمار واقعی بازدیدها */}
            <Box
                sx={{
                    px: { xs: 2, sm: 3 },
                    mt: 4,
                    mb: 2,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    flexWrap: 'wrap',
                    gap: 1.5,
                }}
            >
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.25 }}>
                    <Box
                        sx={{
                            width: 4,
                            height: 24,
                            borderRadius: 2,
                            bgcolor: '#1d4ed8',
                        }}
                    />
                    <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128', fontSize: '1.15rem' }}>
                        پایش زنده ترافیک و مراجعات به سامانه
                    </Typography>
                </Box>
                <Chip
                    icon={<LiveDotIcon sx={{ fontSize: '12px !important', color: '#22c55e !important' }} />}
                    label="آمار برخط و لحظه‌ای (داده‌های واقعی سرور)"
                    size="small"
                    sx={{
                        bgcolor: 'rgba(34, 197, 94, 0.1)',
                        color: '#15803d',
                        fontWeight: 600,
                        fontSize: '0.74rem',
                        border: '1px solid rgba(34, 197, 94, 0.25)',
                    }}
                />
            </Box>

            {/* ۳ نمودار واقعی بالا با طراحی مدرن و شکیل */}
            <Box
                sx={{
                    display: 'grid',
                    gap: 2.5,
                    px: { xs: 2, sm: 3 },
                    mb: 4,
                    gridTemplateColumns: {
                        xs: '1fr',
                        md: 'repeat(3, minmax(0, 1fr))',
                    },
                }}
            >
                {/* نمودار واقعی ۱: بازدید ساعتی ۲۴ ساعت اخیر */}
                <PremiumCard
                    title="پایش ساعتی مراجعات"
                    subtitle="ترافیک کاربران در ۲۴ ساعت گذشته"
                    icon={<AccessTimeIcon fontSize="small" />}
                    badge="۲۴ ساعت گذشته"
                    kpiLabel="مجموع ۲۴ ساعت"
                    kpiTotal={Number(totalHourly).toLocaleString('fa-IR')}
                    kpiCurrentLabel="ساعت جاری"
                    kpiCurrent={Number(currentHour).toLocaleString('fa-IR')}
                    gradient="linear-gradient(90deg, #0a1128 0%, #1d4ed8 100%)"
                >
                    <Box sx={{ width: '100%', height: 230 }}>
                        <BarChart
                            xAxis={[{ scaleType: 'band', data: hourlyLabels.length ? hourlyLabels : ['۰۰:۰۰'] }]}
                            series={[
                                {
                                    data: hourlyData.length ? hourlyData : [0],
                                    label: 'تعداد بازدید',
                                    color: '#1d4ed8',
                                },
                            ]}
                            height={220}
                            margin={{ top: 20, bottom: 30, left: 35, right: 10 }}
                        />
                    </Box>
                </PremiumCard>

                {/* نمودار واقعی ۲: بازدید روزانه ۳۰ روز اخیر */}
                <PremiumCard
                    title="توزیع تردد ۳۰ روز اخیر"
                    subtitle="روند فعالیت کاربران در روزهای ماه"
                    icon={<CalendarTodayIcon fontSize="small" />}
                    badge="۳۰ روز گذشته"
                    kpiLabel="مجموع ۳۰ روز"
                    kpiTotal={Number(totalDaily).toLocaleString('fa-IR')}
                    kpiCurrentLabel="امروز"
                    kpiCurrent={Number(currentDay).toLocaleString('fa-IR')}
                    gradient="linear-gradient(90deg, #1d4ed8 0%, #2563eb 100%)"
                >
                    <Box sx={{ width: '100%', height: 230 }}>
                        <BarChart
                            xAxis={[{ scaleType: 'band', data: dailyLabels.length ? dailyLabels : ['روز ۱'] }]}
                            series={[
                                {
                                    data: dailyData.length ? dailyData : [0],
                                    label: 'بازدید روزانه',
                                    color: '#2563eb',
                                },
                            ]}
                            height={220}
                            margin={{ top: 20, bottom: 30, left: 35, right: 10 }}
                        />
                    </Box>
                </PremiumCard>

                {/* نمودار واقعی ۳: عملکرد ماهانه ۱۲ ماه سال جاری */}
                <PremiumCard
                    title="روند بازدیدهای ماهانه"
                    subtitle="ترافیک تجمعی در ۱۲ ماه سال جاری"
                    icon={<InsightsIcon fontSize="small" />}
                    badge="سال جاری"
                    kpiLabel="کل سال"
                    kpiTotal={Number(currentYear).toLocaleString('fa-IR')}
                    kpiCurrentLabel="ماه جاری"
                    kpiCurrent={Number(currentMonth).toLocaleString('fa-IR')}
                    gradient="linear-gradient(90deg, #2563eb 0%, #0284c7 100%)"
                >
                    <Box sx={{ width: '100%', height: 230 }}>
                        <BarChart
                            xAxis={[{ scaleType: 'band', data: monthlyLabels.length ? monthlyLabels : ['فروردین'] }]}
                            series={[
                                {
                                    data: monthlyData.length ? monthlyData : [0],
                                    label: 'بازدید ماهانه',
                                    color: '#0284c7',
                                },
                            ]}
                            height={220}
                            margin={{ top: 20, bottom: 30, left: 35, right: 10 }}
                        />
                    </Box>
                </PremiumCard>
            </Box>
        </>
    );
}
