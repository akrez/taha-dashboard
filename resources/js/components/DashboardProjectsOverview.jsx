import { useEffect, useState } from 'react';
import {
    AccountTree as ProjectsIcon,
    CheckCircle as FinishedIcon,
    Paid as AmountIcon,
    PlayCircleFilled as InProgressIcon,
    Search as SearchIcon,
} from '@mui/icons-material';
import {
    Alert,
    Autocomplete,
    Box,
    Card,
    Chip,
    CircularProgress,
    InputAdornment,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TablePagination,
    TableRow,
    TextField,
    Typography,
} from '@mui/material';
import axios from 'axios';
import IranProjectsMap from './IranProjectsMap';

const PER_PAGE = 10;

function faNum(value) {
    return Number(value || 0).toLocaleString('fa-IR');
}

/**
 * مبالغ ریالی را به‌صورت فشرده و بر حسب «میلیارد ریال» برمی‌گرداند.
 */
function formatBillions(value) {
    const amount = Number(value) || 0;
    const billions = amount / 1_000_000_000;

    if (billions >= 1000) {
        return {
            value: (billions / 1000).toLocaleString('fa-IR', {
                maximumFractionDigits: 2,
            }),
            unit: 'هزار میلیارد ریال',
        };
    }

    return {
        value: billions.toLocaleString('fa-IR', { maximumFractionDigits: 2 }),
        unit: 'میلیارد ریال',
    };
}

function KpiCard({ title, subtitle, value, unit, icon, accent }) {
    return (
        <Card
            sx={{
                height: '100%',
                display: 'flex',
                flexDirection: 'column',
                justifyContent: 'center',
                position: 'relative',
                overflow: 'hidden',
                borderRadius: 2.5,
                border: '1px solid rgba(226, 232, 240, 0.85)',
                boxShadow: '0 4px 18px rgba(0, 0, 0, 0.05)',
                transition: 'all 0.25s ease',
                '&:hover': {
                    transform: 'translateY(-3px)',
                    boxShadow: '0 8px 24px rgba(37, 99, 235, 0.12)',
                },
                '&::before': {
                    content: '""',
                    position: 'absolute',
                    top: 0,
                    right: 0,
                    left: 0,
                    height: '3px',
                    background: accent,
                },
            }}
        >
            <Box sx={{ p: 2, display: 'flex', alignItems: 'center', gap: 1.5 }}>
                <Box
                    sx={{
                        width: 44,
                        height: 44,
                        borderRadius: '10px',
                        flexShrink: 0,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        bgcolor: 'rgba(37, 99, 235, 0.08)',
                        color: '#1d4ed8',
                    }}
                >
                    {icon}
                </Box>
                <Box sx={{ minWidth: 0 }}>
                    <Typography
                        variant="body2"
                        sx={{ color: '#334155', fontWeight: 600, fontSize: '0.8rem' }}
                    >
                        {title}
                    </Typography>
                    <Box sx={{ display: 'flex', alignItems: 'baseline', gap: 0.5, mt: 0.25 }}>
                        <Typography
                            sx={{ color: '#0a1128', fontWeight: 800, fontSize: '1.25rem', lineHeight: 1.2 }}
                        >
                            {value}
                        </Typography>
                        {unit && (
                            <Typography
                                sx={{ color: '#64748b', fontSize: '0.66rem', whiteSpace: 'nowrap' }}
                            >
                                {unit}
                            </Typography>
                        )}
                    </Box>
                    {subtitle && (
                        <Typography
                            sx={{ color: '#94a3b8', fontSize: '0.64rem', mt: 0.2 }}
                        >
                            {subtitle}
                        </Typography>
                    )}
                </Box>
            </Box>
        </Card>
    );
}

/**
 * بخش «جزییات پروژه» داشبورد مدیریتی: شاخص‌های کلیدی، فیلترها، نقشه و
 * فهرست صفحه‌بندی‌شدهٔ پروژه‌های فعال سیستمی. دادهٔ این بخش از همان
 * endpoint داشبورد (`/api/dashboard-charts`) و با فیلترها دریافت می‌شود.
 */
export default function DashboardProjectsOverview() {
    const [provinces, setProvinces] = useState([]);
    const [groups, setGroups] = useState([]);
    const [statuses, setStatuses] = useState([]);
    const [searchInput, setSearchInput] = useState('');
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(0);
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    // جستجو با تأخیر کوتاه اجرا می‌شود تا به‌ازای هر کاراکتر درخواست ارسال نشود.
    useEffect(() => {
        const timer = setTimeout(() => setSearch(searchInput.trim()), searchInput.trim() ? 300 : 0);

        return () => clearTimeout(timer);
    }, [searchInput]);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError('');

        axios
            .get('/api/dashboard-charts', {
                params: {
                    provinces: provinces.length ? provinces : undefined,
                    groups: groups.length ? groups : undefined,
                    statuses: statuses.length ? statuses : undefined,
                    search: search || undefined,
                    page: page + 1,
                },
            })
            .then((response) => {
                if (active) {
                    setData(response.data);
                }
            })
            .catch(() => {
                if (active) {
                    setError('دریافت اطلاعات پروژه‌ها ناموفق بود.');
                }
            })
            .finally(() => {
                if (active) {
                    setLoading(false);
                }
            });

        return () => {
            active = false;
        };
    }, [provinces, groups, statuses, search, page]);

    const allProvinces = data?.filters?.provinces ?? [];
    const allGroups = data?.filters?.groups ?? [];
    const allStatuses = data?.filters?.statuses ?? [];
    const selectedGroups = allGroups.filter((option) => groups.includes(option.value));
    const selectedStatuses = allStatuses.filter((option) => statuses.includes(option.value));

    const kpis = data?.kpis ?? {
        total_projects: 0,
        total_amount_rials: 0,
        in_progress: 0,
        final_delivery: 0,
    };
    const amount = formatBillions(kpis.total_amount_rials);
    const rows = data?.projects?.data ?? [];
    const meta = data?.projects?.meta ?? { current_page: 1, per_page: PER_PAGE, total: 0 };

    const selectedProvinces = provinces
        .map((value) => allProvinces.find((item) => item.value === value))
        .filter(Boolean);
    const activeProvinceNames = selectedProvinces.map((item) => item.label);

    const handleMapSelect = (provinceName) => {
        const match = allProvinces.find((item) => item.label === provinceName);

        if (!match) {
            return;
        }

        // کلیک دوباره روی استان انتخاب‌شده، فیلتر آن را برمی‌دارد.
        setProvinces((current) =>
            current.includes(match.value)
                ? current.filter((value) => value !== match.value)
                : [...current, match.value],
        );
        setPage(0);
    };

    const handleRemoveProvince = (value) => {
        setProvinces((current) => current.filter((item) => item !== value));
        setPage(0);
    };

    return (
        <Box sx={{ px: { xs: 2, sm: 3 }, mt: 3.5 }}>
            {error && (
                <Alert severity="error" sx={{ mb: 2 }}>
                    {error}
                </Alert>
            )}

            <Box
                sx={{
                    display: 'grid',
                    gap: 2.5,
                    alignItems: 'stretch',
                    gridTemplateColumns: {
                        xs: '1fr',
                        lg: 'minmax(0, 340px) minmax(0, 1fr)',
                    },
                }}
            >
                {/* نقشه: در RTL ستون اول سمت راست قرار می‌گیرد */}
                <Box sx={{ order: { xs: 2, lg: 1 }, minWidth: 0 }}>
                    <IranProjectsMap
                        counts={data?.map?.counts ?? {}}
                        activeProvinceNames={activeProvinceNames}
                        selectedProvinces={selectedProvinces}
                        onSelect={handleMapSelect}
                        onRemove={handleRemoveProvince}
                        loading={loading && !data}
                    />
                </Box>

                {/* ستون اصلی: کارت‌های KPI و جدول جزییات پروژه */}
                <Box
                    sx={{
                        order: { xs: 1, lg: 2 },
                        display: 'flex',
                        flexDirection: 'column',
                        gap: 2.5,
                        minWidth: 0,
                    }}
                >
                    <Box
                        sx={{
                            display: 'grid',
                            gap: 2,
                            gridTemplateColumns: {
                                xs: '1fr',
                                sm: 'repeat(2, minmax(0, 1fr))',
                                xl: 'repeat(4, minmax(0, 1fr))',
                            },
                        }}
                    >
                        <KpiCard
                            title="تعداد پروژه‌ها"
                            value={faNum(kpis.total_projects)}
                            icon={<ProjectsIcon fontSize="small" />}
                            accent="linear-gradient(90deg, #0a1128 0%, #1d4ed8 100%)"
                        />
                        <KpiCard
                            title="مبلغ کل پروژه‌ها"
                            value={amount.value}
                            unit={amount.unit}
                            icon={<AmountIcon fontSize="small" />}
                            accent="linear-gradient(90deg, #0f766e 0%, #10b981 100%)"
                        />
                        <KpiCard
                            title="تعداد پروژه‌های جاری"
                            value={faNum(kpis.in_progress)}
                            icon={<InProgressIcon fontSize="small" />}
                            accent="linear-gradient(90deg, #1d4ed8 0%, #0284c7 100%)"
                        />
                        <KpiCard
                            title="تعداد پروژه‌های خاتمه‌یافته"
                            value={faNum(kpis.final_delivery)}
                            icon={<FinishedIcon fontSize="small" />}
                            accent="linear-gradient(90deg, #c2410c 0%, #f59e0b 100%)"
                        />
                    </Box>

                    <Card
                        sx={{
                            borderRadius: 2.5,
                            border: '1px solid rgba(226, 232, 240, 0.85)',
                            boxShadow: '0 4px 18px rgba(0, 0, 0, 0.05)',
                            overflow: 'hidden',
                        }}
                    >
                        <Box
                            sx={{
                                px: 2,
                                py: 1.5,
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'space-between',
                                flexWrap: 'wrap',
                                gap: 1.5,
                                borderBottom: '1px solid rgba(226, 232, 240, 0.9)',
                            }}
                        >
                            <Box sx={{ display: 'flex', alignItems: 'center', gap: 1 }}>
                                <Box
                                    sx={{
                                        width: 4,
                                        height: 22,
                                        borderRadius: 2,
                                        bgcolor: '#2563eb',
                                    }}
                                />
                                <Typography
                                    sx={{ color: '#0a1128', fontWeight: 700, fontSize: '1rem' }}
                                >
                                    جزییات پروژه
                                </Typography>
                            </Box>
                        </Box>

                {/* فیلترهای جدول جزییات پروژه: جستجو، عنوان گروه و وضعیت پروژه */}
                <Box
                    sx={{
                        display: 'flex',
                        flexWrap: 'wrap',
                        gap: 1.5,
                        alignItems: 'center',
                        px: 2,
                        py: 1.5,
                        borderBottom: '1px solid rgba(226, 232, 240, 0.9)',
                    }}
                >
                    <Box sx={{ flex: { xs: '1 1 100%', sm: '1 1 260px' }, minWidth: 220 }}>
                        <TextField
                            fullWidth
                            size="small"
                            placeholder="جستجو بر اساس نام، نام کوتاه، کد سپهر یا شماره قرارداد"
                            value={searchInput}
                            onChange={(event) => {
                                setSearchInput(event.target.value);
                                setPage(0);
                            }}
                            slotProps={{
                                input: {
                                    startAdornment: (
                                        <InputAdornment position="start">
                                            <SearchIcon fontSize="small" color="action" />
                                        </InputAdornment>
                                    ),
                                },
                            }}
                        />
                    </Box>

                    <Autocomplete
                        multiple
                        disableCloseOnSelect
                        size="small"
                        options={allGroups}
                        value={selectedGroups}
                        onChange={(event, value) => {
                            setGroups(value.map((option) => option.value));
                            setPage(0);
                        }}
                        getOptionLabel={(option) => option.label}
                        isOptionEqualToValue={(option, value) => option.value === value.value}
                        noOptionsText="موردی یافت نشد"
                        sx={{ flex: { xs: '1 1 100%', sm: '1 1 220px' }, minWidth: 200 }}
                        renderInput={(params) => (
                            <TextField {...params} label="عنوان گروه" placeholder="همه گروه‌ها" />
                        )}
                    />

                    <Autocomplete
                        multiple
                        disableCloseOnSelect
                        size="small"
                        options={allStatuses}
                        value={selectedStatuses}
                        onChange={(event, value) => {
                            setStatuses(value.map((option) => option.value));
                            setPage(0);
                        }}
                        getOptionLabel={(option) => option.label}
                        isOptionEqualToValue={(option, value) => option.value === value.value}
                        noOptionsText="موردی یافت نشد"
                        sx={{ flex: { xs: '1 1 100%', sm: '1 1 220px' }, minWidth: 200 }}
                        renderInput={(params) => (
                            <TextField {...params} label="وضعیت پروژه" placeholder="همه وضعیت‌ها" />
                        )}
                    />
                </Box>

                <TableContainer>
                            <Table size="small">
                                <TableHead>
                                    <TableRow>
                                        <TableCell align="center" sx={{ fontWeight: 700 }}>
                                            ردیف
                                        </TableCell>
                                        <TableCell sx={{ fontWeight: 700 }}>عنوان پروژه</TableCell>
                                        <TableCell sx={{ fontWeight: 700 }}>عنوان گروه</TableCell>
                                        <TableCell sx={{ fontWeight: 700 }}>نام کارفرما</TableCell>
                                        <TableCell align="center" sx={{ fontWeight: 700 }}>
                                            وضعیت پروژه
                                        </TableCell>
                                        <TableCell align="center" sx={{ fontWeight: 700 }}>
                                            مبلغ قرارداد (میلیارد ریال)
                                        </TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {loading && !data ? (
                                        <TableRow>
                                            <TableCell colSpan={6} align="center">
                                                <CircularProgress size={24} sx={{ my: 2 }} />
                                            </TableCell>
                                        </TableRow>
                                    ) : rows.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={6} align="center" sx={{ py: 3 }}>
                                                پروژه‌ای یافت نشد
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        rows.map((row, index) => (
                                            <TableRow key={row.id} hover>
                                                <TableCell align="center">
                                                    {faNum(
                                                        (meta.current_page - 1) * meta.per_page +
                                                            index +
                                                            1,
                                                    )}
                                                </TableCell>
                                                <TableCell sx={{ maxWidth: 260 }}>
                                                    <Typography
                                                        variant="body2"
                                                        fontWeight={600}
                                                        noWrap
                                                        title={row.project_name || row.short_name || ''}
                                                    >
                                                        {row.short_name || row.project_name || '—'}
                                                    </Typography>
                                                </TableCell>
                                                <TableCell sx={{ maxWidth: 150 }}>
                                                    <Typography
                                                        variant="body2"
                                                        noWrap
                                                        title={
                                                            row.project_group_trans ||
                                                            row.project_group ||
                                                            ''
                                                        }
                                                    >
                                                        {row.project_group_trans ||
                                                            row.project_group ||
                                                            '—'}
                                                    </Typography>
                                                </TableCell>
                                                <TableCell sx={{ maxWidth: 170 }}>
                                                    <Typography
                                                        variant="body2"
                                                        noWrap
                                                        title={row.employer?.name || ''}
                                                    >
                                                        {row.employer?.name || '—'}
                                                    </Typography>
                                                </TableCell>
                                                <TableCell align="center">
                                                    <Chip
                                                        size="small"
                                                        label={
                                                            row.activity_status_trans ||
                                                            row.activity_status ||
                                                            '—'
                                                        }
                                                        sx={{
                                                            bgcolor: 'rgba(37, 99, 235, 0.08)',
                                                            color: '#1d4ed8',
                                                            fontWeight: 600,
                                                            fontSize: '0.7rem',
                                                        }}
                                                    />
                                                </TableCell>
                                                <TableCell align="center">
                                                    {formatBillions(row.total_amount_rials).value}
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </TableContainer>

                        <TablePagination
                            component="div"
                            count={meta.total || 0}
                            page={Math.max(0, (meta.current_page || 1) - 1)}
                            onPageChange={(event, newPage) => setPage(newPage)}
                            rowsPerPage={meta.per_page || PER_PAGE}
                            rowsPerPageOptions={[PER_PAGE]}
                            labelRowsPerPage="در هر صفحه"
                            labelDisplayedRows={({ from, to, count }) =>
                                `${faNum(from)}–${faNum(to)} از ${faNum(count)}`
                            }
                            showFirstButton
                            showLastButton
                            sx={{
                                borderTop: '1px solid rgba(226, 232, 240, 0.9)',
                            }}
                        />
                    </Card>
                </Box>
            </Box>
        </Box>
    );
}
