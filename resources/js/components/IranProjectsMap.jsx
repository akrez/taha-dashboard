import { useState } from 'react';
import { Box, Card, Chip, CircularProgress, Typography } from '@mui/material';
import { Place as PlaceIcon } from '@mui/icons-material';
import { REGION_COUNTRIES } from './iranIraqProvincesData';
import { GULF_WATER_BODIES, GULF_WATER_LABELS, MAP_VIEWBOX } from './gulfWaterData';

const IDLE_FILL = 'rgba(148, 197, 255, 0.07)';
const IDLE_STROKE = 'rgba(96, 165, 250, 0.22)';

// برچسب کشورها روی نقشه (مختصات داخل viewBox مشترک).
const COUNTRY_LABELS = {
    IRN: { x: 640, y: 300 },
    IRQ: { x: 190, y: 300 },
};

function ProvincePath({ province, count, isActive, isHovered, gradientId, onHover, onSelect }) {
    const hasProject = count > 0;

    let fill = IDLE_FILL;
    let stroke = IDLE_STROKE;
    let strokeWidth = 0.7;

    if (hasProject) {
        fill = 'rgba(37, 99, 235, 0.5)';
        stroke = 'rgba(147, 197, 253, 0.7)';
        strokeWidth = 0.9;
    }

    if (isHovered && hasProject) {
        fill = 'rgba(96, 165, 250, 0.82)';
        stroke = '#bae6fd';
        strokeWidth = 1.4;
    }

    if (isActive) {
        fill = `url(#${gradientId})`;
        stroke = '#e0f2fe';
        strokeWidth = 1.8;
    }

    return (
        <path
            d={province.d}
            fill={fill}
            stroke={stroke}
            strokeWidth={strokeWidth}
            strokeLinejoin="round"
            style={{
                cursor: hasProject ? 'pointer' : 'default',
                transition:
                    'fill 220ms ease, stroke 220ms ease, stroke-width 220ms ease',
            }}
            onMouseEnter={() => onHover(hasProject ? province.name : null)}
            onMouseLeave={() => onHover(null)}
            onClick={() => {
                if (hasProject) {
                    onSelect(province.name);
                }
            }}
        >
            <title>
                {hasProject
                    ? `${province.name} • ${count} پروژه`
                    : province.name}
            </title>
        </path>
    );
}

function LegendItem({ color, border, label }) {
    return (
        <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.5 }}>
            <Box
                sx={{
                    width: 10,
                    height: 10,
                    borderRadius: '3px',
                    bgcolor: color,
                    border: `1px solid ${border}`,
                }}
            />
            <Typography sx={{ color: 'rgba(191, 219, 254, 0.72)', fontSize: '0.62rem' }}>
                {label}
            </Typography>
        </Box>
    );
}

/**
 * نقشهٔ تعاملی پروژه‌های استانی ایران و عراق روی یک بوم مشترک.
 *
 * استان‌های دارای پروژه روشن‌تر نمایش داده می‌شوند و با کلیک، به فهرست
 * استان‌های انتخاب‌شده اضافه یا از آن حذف می‌شوند. ساختار داده‌محور است؛
 * برای افزودن کشور جدید کافی است استان‌های آن با همان پروجکشن به
 * REGION_COUNTRIES اضافه شود.
 */
function flagBand(tL, tR, bL, bR) {
    return (
        `M0 ${tL} C14 ${tL - 0.6} 28 ${tR - 1.2} 42 ${tR} ` +
        `L42 ${bR} C28 ${bR + 1.2} 14 ${bL + 0.6} 0 ${bL} Z`
    );
}

/**
 * پرچم کوچک ایران که در میان خلیج فارس روی میله کاشته شده و پارچهٔ آن
 * با بادِ ملایم موج می‌خورد (حرکت با SMIL تا به CSS/انیمیشن بیرونی نیاز نباشد).
 */
function SeaFlag() {
    return (
        <g aria-hidden="true" style={{ pointerEvents: 'none' }}>
            {/* سایهٔ ملایم پرچم روی سطح آب */}
            <ellipse cx={578} cy={709.5} rx={5.5} ry={1.8} fill="rgba(2, 6, 23, 0.42)" />
            {/* میلهٔ فلزی */}
            <rect x={576.7} y={634.5} width={2.6} height={75} rx={1.3} fill="url(#flagPole)" />
            <circle cx={578} cy={634.2} r={2.7} fill="#fcd34d" />
            {/* پارچهٔ سهرنگ با موج */}
            <g transform="translate(578 654)">
                <g>
                    <animateTransform
                        attributeName="transform"
                        type="skewY"
                        values="0;3.4;0;-3.4;0"
                        keyTimes="0;0.25;0.5;0.75;1"
                        dur="2.8s"
                        repeatCount="indefinite"
                    />
                    <g>
                        <animateTransform
                            attributeName="transform"
                            type="scale"
                            values="1 1;0.982 1;1 1;0.982 1;1 1"
                            keyTimes="0;0.25;0.5;0.75;1"
                            dur="2.8s"
                            repeatCount="indefinite"
                        />
                        <path d={flagBand(-16, -19, -5.33, -8.33)} fill="#239f40" />
                        <path d={flagBand(-5.33, -8.33, 5.33, 2.67)} fill="#ffffff" />
                        <path d={flagBand(5.33, 2.67, 16, 13)} fill="#da0000" />
                        <rect x={18.6} y={-0.4} width={4.8} height={0.8} rx={0.4} fill="#da0000" />
                        <path
                            d={
                                'M20.9 -4.8 C20.4 -3.6 20.2 -1.6 21 -0.2 ' +
                                'C21.8 -1.6 21.6 -3.6 21.1 -4.8 Z ' +
                                'M20.9 4.8 C20.4 3.6 20.2 1.6 21 0.2 ' +
                                'C21.8 1.6 21.6 3.6 21.1 4.8 Z'
                            }
                            fill="#da0000"
                        />
                    </g>
                </g>
            </g>
        </g>
    );
}

export default function IranProjectsMap({
    counts = {},
    activeProvinceNames = [],
    selectedProvinces = [],
    onSelect,
    onRemove,
    loading = false,
}) {
    const [hovered, setHovered] = useState(null);
    const activeNames = new Set(activeProvinceNames);

    const highlightedCount = REGION_COUNTRIES.reduce(
        (total, country) =>
            total +
            country.provinces.filter((province) => (counts[province.name] || 0) > 0)
                .length,
        0,
    );

    return (
        <Card
            sx={{
                position: 'relative',
                height: '100%',
                overflow: 'hidden',
                borderRadius: 2.5,
                border: '1px solid rgba(226, 232, 240, 0.85)',
                boxShadow: '0 8px 28px rgba(15, 23, 42, 0.08)',
                color: '#ffffff',
                background:
                    'radial-gradient(circle at 80% 12%, rgba(56, 189, 248, 0.2), transparent 34%), radial-gradient(circle at 16% 88%, rgba(37, 99, 235, 0.22), transparent 42%), linear-gradient(155deg, #060b1d 0%, #0b1533 48%, #060b1d 100%)',
                '&::before': {
                    content: '""',
                    position: 'absolute',
                    inset: 0,
                    backgroundImage:
                        'linear-gradient(rgba(96, 165, 250, 0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(96, 165, 250, 0.05) 1px, transparent 1px)',
                    backgroundSize: '34px 34px',
                    maskImage:
                        'radial-gradient(circle at 50% 40%, #000 0%, transparent 80%)',
                    pointerEvents: 'none',
                },
            }}
        >
            <Box
                sx={{
                    position: 'relative',
                    zIndex: 1,
                    p: { xs: 1.75, sm: 2 },
                    display: 'flex',
                    flexDirection: 'column',
                    gap: 1.25,
                    height: '100%',
                }}
            >
                <Box
                    sx={{
                        display: 'flex',
                        alignItems: 'flex-start',
                        justifyContent: 'space-between',
                        gap: 1,
                    }}
                >
                    <Box>
                        <Typography
                            sx={{ fontWeight: 800, fontSize: '0.95rem', lineHeight: 1.35 }}
                        >
                            پراکندگی پروژه‌های استانی
                        </Typography>
                        <Typography
                            sx={{
                                color: 'rgba(191, 219, 254, 0.72)',
                                fontSize: '0.68rem',
                                mt: 0.3,
                            }}
                        >
                            نقشه تعاملی ایران و عراق
                        </Typography>
                    </Box>
                    <Chip
                        icon={<PlaceIcon sx={{ fontSize: '14px !important' }} />}
                        label={`${highlightedCount.toLocaleString('fa-IR')} استان دارای پروژه`}
                        size="small"
                        sx={{
                            height: 24,
                            bgcolor: 'rgba(56, 189, 248, 0.14)',
                            color: '#7dd3fc',
                            border: '1px solid rgba(56, 189, 248, 0.3)',
                            fontWeight: 600,
                            fontSize: '0.64rem',
                            '& .MuiChip-icon': { color: '#7dd3fc' },
                        }}
                    />
                </Box>

                <Box
                    sx={{
                        position: 'relative',
                        flexGrow: 1,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        minHeight: 0,
                    }}
                >
                    {loading && (
                        <Box
                            sx={{
                                position: 'absolute',
                                inset: 0,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                bgcolor: 'rgba(6, 11, 29, 0.55)',
                                borderRadius: 2,
                                zIndex: 2,
                            }}
                        >
                            <CircularProgress size={28} sx={{ color: '#7dd3fc' }} />
                        </Box>
                    )}

                    <Box
                        component="svg"
                        viewBox={MAP_VIEWBOX}
                        role="img"
                        aria-label="نقشه تعاملی ایران و عراق"
                        sx={{
                            display: 'block',
                            width: '100%',
                            height: 'auto',
                            maxHeight: { xs: 300, md: 430 },
                            overflow: 'visible',
                            filter: 'drop-shadow(0 10px 22px rgba(2, 6, 23, 0.5))',
                        }}
                    >
                        <defs>
                            <linearGradient id="provinceActive" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stopColor="#38bdf8" />
                                <stop offset="55%" stopColor="#2563eb" />
                                <stop offset="100%" stopColor="#1d4ed8" />
                            </linearGradient>
                            <linearGradient id="gulfWater" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stopColor="#5eead4" stopOpacity="0.92" />
                                <stop offset="45%" stopColor="#22d3ee" stopOpacity="0.82" />
                                <stop offset="100%" stopColor="#0e7490" stopOpacity="0.74" />
                            </linearGradient>
                            <linearGradient id="flagPole" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%" stopColor="#e2e8f0" />
                                <stop offset="45%" stopColor="#94a3b8" />
                                <stop offset="100%" stopColor="#475569" />
                            </linearGradient>
                            <filter id="gulfWaterSoft" x="-6%" y="-6%" width="112%" height="112%">
                                <feGaussianBlur stdDeviation="1.6" />
                            </filter>
                        </defs>

                        {/* پهنهٔ آبی خلیج فارس و دریای عمان (زیر لایهٔ خشکی). */}
                        <g aria-hidden="true" filter="url(#gulfWaterSoft)">
                            {GULF_WATER_BODIES.map((body) => (
                                <path
                                    key={body.name}
                                    d={body.d}
                                    fill="url(#gulfWater)"
                                    stroke="rgba(153, 246, 228, 0.55)"
                                    strokeWidth={0.8}
                                    strokeLinejoin="round"
                                    fillRule="evenodd"
                                />
                            ))}
                        </g>

                        {REGION_COUNTRIES.map((country) => (
                            <g key={country.code}>
                                {country.provinces.map((province) => (
                                    <ProvincePath
                                        key={`${country.code}-${province.name}`}
                                        province={province}
                                        count={counts[province.name] || 0}
                                        isActive={activeNames.has(province.name)}
                                        isHovered={province.name === hovered}
                                        gradientId="provinceActive"
                                        onHover={setHovered}
                                        onSelect={(name) => onSelect?.(name)}
                                    />
                                ))}
                                {COUNTRY_LABELS[country.code] && (
                                    <text
                                        x={COUNTRY_LABELS[country.code].x}
                                        y={COUNTRY_LABELS[country.code].y}
                                        textAnchor="middle"
                                        style={{
                                            fill: 'rgba(191, 219, 254, 0.5)',
                                            fontSize: 26,
                                            fontWeight: 700,
                                            pointerEvents: 'none',
                                            letterSpacing: 1,
                                        }}
                                    >
                                        {country.name}
                                    </text>
                                )}
                            </g>
                        ))}

                        {/* برچسب آب‌های جنوبی و شمالی روی لایهٔ خشکی. */}
                        {GULF_WATER_LABELS.map((label) => (
                            <text
                                key={label.name}
                                x={label.x}
                                y={label.y}
                                textAnchor="middle"
                                aria-hidden="true"
                                style={{
                                    fill: 'rgba(204, 251, 241, 0.95)',
                                    fontSize: 20,
                                    fontWeight: 700,
                                    letterSpacing: 1,
                                    pointerEvents: 'none',
                                    paintOrder: 'stroke',
                                    stroke: 'rgba(2, 6, 23, 0.6)',
                                    strokeWidth: 3.5,
                                }}
                            >
                                {label.name}
                            </text>
                        ))}

                        {/* پرچم ایران در میان خلیج فارس. */}
                        <SeaFlag />
                    </Box>
                </Box>

                {selectedProvinces.length > 0 && (
                    <Box
                        sx={{
                            display: 'flex',
                            flexWrap: 'wrap',
                            alignItems: 'center',
                            gap: 0.75,
                        }}
                    >
                        {selectedProvinces.map((province) => (
                            <Chip
                                key={province.value}
                                label={province.label}
                                size="small"
                                onDelete={() => onRemove?.(province.value)}
                                sx={{
                                    height: 26,
                                    bgcolor: 'rgba(56, 189, 248, 0.16)',
                                    color: '#bae6fd',
                                    border: '1px solid rgba(56, 189, 248, 0.4)',
                                    fontWeight: 600,
                                    fontSize: '0.68rem',
                                    '& .MuiChip-deleteIcon': {
                                        color: 'rgba(186, 230, 253, 0.75)',
                                        '&:hover': { color: '#fecaca' },
                                    },
                                }}
                            />
                        ))}
                    </Box>
                )}

                <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 1.25 }}>
                    <LegendItem
                        color="rgba(37, 99, 235, 0.5)"
                        border="rgba(147, 197, 253, 0.7)"
                        label="دارای پروژه"
                    />
                    <LegendItem color="#38bdf8" border="#e0f2fe" label="انتخاب‌شده" />
                    <LegendItem color={IDLE_FILL} border={IDLE_STROKE} label="بدون پروژه" />
                    <LegendItem
                        color="rgba(45, 212, 191, 0.45)"
                        border="rgba(153, 246, 228, 0.65)"
                        label="پهنهٔ آبی"
                    />
                </Box>
            </Box>
        </Card>
    );
}
