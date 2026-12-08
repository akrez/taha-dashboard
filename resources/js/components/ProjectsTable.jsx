import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    CardContent,
    Chip,
    CircularProgress,
    IconButton,
    InputAdornment,
    Stack,
    Switch,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    TextField,
    Tooltip,
    Typography,
} from '@mui/material';
import {
    Add as AddIcon,
    Edit as EditIcon,
    PlaylistAdd as AddendaIcon,
    RequestQuote as StatementIcon,
    Search as SearchIcon,
} from '@mui/icons-material';
import { useNavigate } from 'react-router-dom';
import { can } from '../auth';

function apiError(error, fallback = 'خطایی رخ داد.') {
    const errors = error.response?.data?.errors;

    if (errors) {
        const first = Object.values(errors)[0];

        if (Array.isArray(first) && first.length) {
            return first[0];
        }

        if (typeof first === 'string') {
            return first;
        }
    }

    return error.response?.data?.message ?? fallback;
}

function formatMoney(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return Number(value).toLocaleString('fa-IR');
}

export default function ProjectsTable() {
    const navigate = useNavigate();
    const [projects, setProjects] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [statusError, setStatusError] = useState('');
    const [statusSavingId, setStatusSavingId] = useState(null);
    const [search, setSearch] = useState('');

    const load = useCallback(async () => {
        setLoading(true);

        try {
            const { data } = await axios.get('/api/projects', {
                params: search.trim() ? { search: search.trim() } : {},
            });

            setProjects(data.data ?? []);
            setError('');
        } catch (err) {
            setError(apiError(err, 'بارگذاری پروژه‌ها ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, [search]);

    useEffect(() => {
        // برای جلوگیری از ارسال درخواست به‌ازای هر کاراکتر، جستجو با تأخیر کوتاه اجرا می‌شود.
        const timer = setTimeout(load, search.trim() ? 300 : 0);

        return () => clearTimeout(timer);
    }, [load, search]);

    /**
     * وضعیت پروژه در سیستم را با endpoint اختصاصی تغییر می‌دهد؛
     * نیازی به ارسال کل اطلاعات پروژه نیست.
     */
    const toggleSystemStatus = async (project) => {
        setStatusError('');
        setStatusSavingId(project.id);

        try {
            await axios.patch(`/api/projects/${project.id}/system-status`, {
                is_active: !project.is_active,
            });

            await load();
        } catch (err) {
            setStatusError(apiError(err, 'تغییر وضعیت پروژه ناموفق بود.'));
        } finally {
            setStatusSavingId(null);
        }
    };

    return (
        <Card>
            <CardContent>
                <Box sx={{ display: 'flex', alignItems: 'center', mb: 2 }}>
                    <Typography variant="h6">پروژه‌ها</Typography>
                    <Button
                        variant="contained"
                        startIcon={<AddIcon />}
                        onClick={() => navigate('/projects/create')}
                        sx={{ ml: 'auto' }}
                    >
                        پروژه جدید
                    </Button>
                </Box>

                <Box sx={{ mb: 2, maxWidth: 420 }}>
                    <TextField
                        fullWidth
                        size="small"
                        placeholder="جستجو بر اساس نام، کد سپهر یا شماره قرارداد"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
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

                {error && (
                    <Alert severity="error" sx={{ mb: 2 }}>
                        {error}
                    </Alert>
                )}

                {statusError && (
                    <Alert severity="error" sx={{ mb: 2 }} onClose={() => setStatusError('')}>
                        {statusError}
                    </Alert>
                )}

                <TableContainer>
                    <Table>
                        <TableHead>
                            <TableRow>
                                <TableCell>نام پروژه</TableCell>
                                <TableCell>کد داخلی سپهر</TableCell>
                                <TableCell>شماره قرارداد</TableCell>
                                <TableCell>مبلغ قرارداد به اضافه الحاقیه‌ها</TableCell>
                                <TableCell>تاریخ خاتمه با الحاقیه</TableCell>
                                <TableCell>کارفرما</TableCell>
                                <TableCell>وضعیت پروژه در سیستم</TableCell>
                                <TableCell>عملیات</TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {loading ? (
                                <TableRow>
                                    <TableCell colSpan={8}>
                                        <CircularProgress size={24} sx={{ my: 2 }} />
                                    </TableCell>
                                </TableRow>
                            ) : (
                                projects.map((project) => (
                                    <TableRow key={project.id} hover>
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {project.project_name}
                                            </Typography>
                                        </TableCell>
                                        <TableCell>{project.internal_code}</TableCell>
                                        <TableCell>{project.contract_number}</TableCell>
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {formatMoney(project.total_amount_rials)} ریال
                                            </Typography>
                                            {project.currency_totals?.length > 0 && (
                                                <Stack spacing={0.25} sx={{ mt: 0.5 }}>
                                                    {project.currency_totals.map((item) => (
                                                        <Typography
                                                            key={item.name}
                                                            variant="caption"
                                                            color="text.secondary"
                                                        >
                                                            {item.trans}: {formatMoney(item.total)}
                                                        </Typography>
                                                    ))}
                                                </Stack>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {project.contract_end_date_with_addendum || '—'}
                                        </TableCell>
                                        <TableCell>
                                            {project.employer?.name || '—'}
                                            {project.employer?.is_active === false && (
                                                <Chip
                                                    size="small"
                                                    label="غیرفعال"
                                                    variant="outlined"
                                                    sx={{ ml: 1 }}
                                                />
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Stack
                                                direction="row"
                                                spacing={1}
                                                alignItems="center"
                                                justifyContent="center"
                                            >
                                                <Chip
                                                    size="small"
                                                    label={project.is_active ? 'فعال' : 'غیرفعال'}
                                                    color={project.is_active ? 'success' : 'default'}
                                                    variant={project.is_active ? 'filled' : 'outlined'}
                                                />
                                                <Tooltip
                                                    title={project.is_active ? 'غیرفعال کردن' : 'فعال کردن'}
                                                >
                                                    <span>
                                                        <Switch
                                                            size="small"
                                                            checked={Boolean(project.is_active)}
                                                            disabled={statusSavingId === project.id}
                                                            onChange={() => toggleSystemStatus(project)}
                                                        />
                                                    </span>
                                                </Tooltip>
                                            </Stack>
                                        </TableCell>
                                        <TableCell>
                                            <Stack direction="row" spacing={0.5}>
                                                <Tooltip title="الحاقیه‌ها">
                                                    <IconButton
                                                        size="small"
                                                        onClick={() => navigate(`/projects/${project.id}/addenda`)}
                                                    >
                                                        <AddendaIcon fontSize="small" />
                                                    </IconButton>
                                                </Tooltip>
                                                {can('Statement') && (
                                                    <Tooltip title="صورت وضعیت">
                                                        <IconButton
                                                            size="small"
                                                            onClick={() => navigate(`/projects/${project.id}/statements`)}
                                                        >
                                                            <StatementIcon fontSize="small" />
                                                        </IconButton>
                                                    </Tooltip>
                                                )}
                                                <Tooltip title="ویرایش">
                                                    <IconButton
                                                        size="small"
                                                        onClick={() => navigate(`/projects/${project.id}/edit`)}
                                                    >
                                                        <EditIcon fontSize="small" />
                                                    </IconButton>
                                                </Tooltip>
                                            </Stack>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                            {!loading && projects.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={8}>
                                        پروژه‌ای یافت نشد
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </TableContainer>
            </CardContent>
        </Card>
    );
}
