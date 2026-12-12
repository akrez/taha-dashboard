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
    Dialog,
    DialogActions,
    DialogContent,
    DialogTitle,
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
    Download as DownloadIcon,
    EditOutlined as EditIcon,
    PlaylistAddOutlined as AddendaIcon,
    RequestQuoteOutlined as StatementIcon,
    Search as SearchIcon,
    UploadFile as UploadIcon,
} from '@mui/icons-material';
import { useNavigate } from 'react-router-dom';
import { can } from '../auth';

function apiErrors(error, fallback = 'خطایی رخ داد.') {
    const errors = error.response?.data?.errors;

    if (errors) {
        const messages = Object.values(errors).flat().filter(Boolean);

        if (messages.length) {
            return messages;
        }
    }

    return [error.response?.data?.message ?? fallback];
}

function apiError(error, fallback = 'خطایی رخ داد.') {
    return apiErrors(error, fallback)[0];
}

function responseFileName(headers) {
    const disposition = headers['content-disposition'] ?? '';
    const utfName = disposition.match(/filename\*=UTF-8''([^;]+)/i)?.[1];
    const plainName = disposition.match(/filename="?([^";]+)"?/i)?.[1];

    return utfName
        ? decodeURIComponent(utfName)
        : plainName ?? `projects-${new Date().toISOString().slice(0, 10)}.xlsx`;
}

function ErrorAlert({ messages, sx }) {
    if (!messages.length) {
        return null;
    }

    return (
        <Alert severity="error" sx={sx}>
            {messages.length === 1 ? (
                messages[0]
            ) : (
                <Box component="ul" sx={{ m: 0, pr: 2 }}>
                    {messages.map((message, index) => (
                        <li key={`${message}-${index}`}>{message}</li>
                    ))}
                </Box>
            )}
        </Alert>
    );
}

function formatMoney(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return Number(value).toLocaleString('fa-IR');
}

export default function ProjectsTable() {
    const navigate = useNavigate();
    const canManageProjects = can('Project');

    const [projects, setProjects] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [statusError, setStatusError] = useState('');
    const [statusSavingId, setStatusSavingId] = useState(null);
    const [search, setSearch] = useState('');

    const [dialogOpen, setDialogOpen] = useState(false);
    const [file, setFile] = useState(null);
    const [importing, setImporting] = useState(false);
    const [exporting, setExporting] = useState(false);
    const [formError, setFormError] = useState([]);
    const [result, setResult] = useState(null);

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

    const openImportDialog = () => {
        setFile(null);
        setFormError([]);
        setDialogOpen(true);
    };

    const closeImportDialog = () => {
        if (!importing) {
            setDialogOpen(false);
        }
    };

    const exportProjects = async () => {
        setExporting(true);
        setError('');

        try {
            const response = await axios.get('/api/projects/export', { responseType: 'blob' });
            const url = URL.createObjectURL(response.data);
            const link = document.createElement('a');

            link.href = url;
            link.download = responseFileName(response.headers);
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch (err) {
            setError(apiError(err, 'دریافت خروجی پروژه‌ها ناموفق بود.'));
        } finally {
            setExporting(false);
        }
    };

    const importProjects = async (event) => {
        event.preventDefault();

        if (!file) {
            setFormError(['فایل اکسل را انتخاب کنید.']);
            return;
        }

        const payload = new FormData();
        payload.append('file', file);

        setImporting(true);
        setFormError([]);

        try {
            const response = await axios.post('/api/projects/import', payload);

            setResult(response.data.data);
            setError('');
            setDialogOpen(false);
            await load();
        } catch (err) {
            setFormError(apiErrors(err, 'ورود اطلاعات پروژه‌ها ناموفق بود.'));
        } finally {
            setImporting(false);
        }
    };

    return (
        <Card>
            <CardContent>
                <Box
                    sx={{
                        display: 'flex',
                        alignItems: { xs: 'flex-start', sm: 'center' },
                        justifyContent: 'space-between',
                        flexDirection: { xs: 'column', sm: 'row' },
                        gap: 2,
                        mb: 2,
                    }}
                >
                    <Typography variant="h6">پروژه‌ها</Typography>
                    {canManageProjects && (
                        <Stack direction="row" spacing={1} flexWrap="wrap" useFlexGap>
                            <Button
                                variant="outlined"
                                startIcon={exporting ? <CircularProgress size={18} /> : <DownloadIcon />}
                                onClick={exportProjects}
                                disabled={exporting}
                            >
                                خروجی Excel
                            </Button>
                            <Button
                                variant="outlined"
                                startIcon={<UploadIcon />}
                                onClick={openImportDialog}
                            >
                                ورود فایل
                            </Button>
                            <Button
                                variant="contained"
                                startIcon={<AddIcon />}
                                onClick={() => navigate('/projects/create')}
                            >
                                پروژه جدید
                            </Button>
                        </Stack>
                    )}
                </Box>

                {result && (
                    <Alert severity="success" sx={{ mb: 2 }} onClose={() => setResult(null)}>
                        <Typography variant="body2" sx={{ mb: 1 }}>
                            فایل پروژه‌ها با موفقیت پردازش شد.
                        </Typography>
                        <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 1 }}>
                            <Chip size="small" label={`کل ردیف‌ها: ${result.total_rows}`} />
                            <Chip size="small" label={`ایجادشده: ${result.created_projects}`} />
                            <Chip size="small" label={`به‌روزشده: ${result.updated_projects}`} />
                        </Box>
                    </Alert>
                )}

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
                                            <Stack direction="row" spacing={1}>
                                                <Tooltip title="الحاقیه‌ها">
                                                    <IconButton
                                                        color="info"
                                                        onClick={() => navigate(`/projects/${project.id}/addenda`)}
                                                    >
                                                        <AddendaIcon />
                                                    </IconButton>
                                                </Tooltip>
                                                {can('Statement') && (
                                                    <Tooltip title="صورت وضعیت">
                                                        <IconButton
                                                            color="success"
                                                            onClick={() => navigate(`/projects/${project.id}/statements`)}
                                                        >
                                                            <StatementIcon />
                                                        </IconButton>
                                                    </Tooltip>
                                                )}
                                                <Tooltip title="ویرایش">
                                                    <IconButton
                                                        color="warning"
                                                        onClick={() => navigate(`/projects/${project.id}/edit`)}
                                                    >
                                                        <EditIcon />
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

            <Dialog
                open={dialogOpen}
                onClose={closeImportDialog}
                fullWidth
                maxWidth="sm"
                slotProps={{ paper: { component: 'form', onSubmit: importProjects } }}
            >
                <DialogTitle>ورود فایل پروژه‌ها</DialogTitle>
                <DialogContent>
                    <ErrorAlert messages={formError} sx={{ mb: 2 }} />

                    <Button
                        component="label"
                        variant="outlined"
                        startIcon={<UploadIcon />}
                        disabled={importing}
                    >
                        انتخاب فایل
                        <input
                            type="file"
                            accept=".xlsx,.xls,.csv"
                            hidden
                            onChange={(event) => {
                                setFile(event.target.files?.[0] ?? null);
                                setFormError([]);
                            }}
                        />
                    </Button>

                    <Typography variant="body2" color={file ? 'text.primary' : 'text.secondary'} sx={{ mt: 1 }}>
                        {file ? file.name : 'فرمت‌های مجاز: XLSX، XLS و CSV'}
                    </Typography>

                    <Alert severity="info" sx={{ mt: 2 }}>
                        <Typography variant="body2" component="div">
                            <Box component="ul" sx={{ my: 0, pr: 2 }}>
                                <li>برای دریافت قالب استاندارد، از دکمه «خروجی Excel» استفاده کنید.</li>
                                <li>کد داخلی سپهر شناسه یکتای پروژه است و باید بین ۷ تا ۹ رقم باشد.</li>
                                <li>مقادیر خالی هنگام به‌روزرسانی جایگزین مقدار قبلی می‌شوند و پروژه‌های خارج از فایل بدون تغییر می‌مانند.</li>
                                <li>در صورت نبود کارفرما در سیستم، کارفرمای جدید به‌صورت خودکار ایجاد می‌شود.</li>
                            </Box>
                        </Typography>
                    </Alert>
                </DialogContent>
                <DialogActions>
                    <Button onClick={closeImportDialog} disabled={importing}>
                        انصراف
                    </Button>
                    <Button
                        type="submit"
                        variant="contained"
                        disabled={!file || importing}
                        startIcon={importing ? <CircularProgress size={18} color="inherit" /> : <UploadIcon />}
                    >
                        {importing ? 'در حال پردازش…' : 'ورود فایل'}
                    </Button>
                </DialogActions>
            </Dialog>
        </Card>
    );
}
