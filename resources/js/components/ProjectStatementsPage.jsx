import { useCallback, useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    CardContent,
    CircularProgress,
    IconButton,
    InputAdornment,
    Stack,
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
    ArrowBack as ArrowBackIcon,
    EditOutlined as EditIcon,
    ListAltOutlined as ItemsIcon,
    Search as SearchIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';
import { apiError, formatMoney, StatementProjectChips } from './statementHelpers';

/**
 * صفحه فهرست صورت وضعیت‌های یک پروژه (مشابه فهرست پروژه‌ها).
 * با کلیک روی هر صورت وضعیت، صفحه مشاهده و مدیریت ردیف‌های آن باز می‌شود.
 */
export default function ProjectStatementsPage() {
    const { id } = useParams();
    const navigate = useNavigate();

    const [project, setProject] = useState(null);
    const [statements, setStatements] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [search, setSearch] = useState('');

    const load = useCallback(async () => {
        setLoading(true);

        try {
            const { data } = await axios.get(`/api/projects/${id}/statements`, {
                params: search.trim() ? { search: search.trim() } : {},
            });

            setProject(data.project ?? null);
            setStatements(data.data ?? []);
            setError('');
        } catch (err) {
            setError(apiError(err, 'بارگذاری صورت وضعیت‌ها ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, [id, search]);

    useEffect(() => {
        // برای جلوگیری از ارسال درخواست به‌ازای هر کاراکتر، جستجو با تأخیر کوتاه اجرا می‌شود.
        const timer = setTimeout(load, search.trim() ? 300 : 0);

        return () => clearTimeout(timer);
    }, [load, search]);

    return (
        <Card>
            <CardContent>
                <Box sx={{ display: 'flex', alignItems: 'flex-start', gap: 1, mb: 2 }}>
                    <IconButton onClick={() => navigate('/projects')} aria-label="بازگشت">
                        <ArrowBackIcon />
                    </IconButton>
                    <Box sx={{ minWidth: 0, flexGrow: 1 }}>
                        <Typography variant="h6">صورت وضعیت‌های پروژه</Typography>
                        {project?.project_name && (
                            <Typography
                                variant="subtitle1"
                                noWrap
                                sx={{ color: 'secondary.main', fontWeight: 600 }}
                            >
                                {project.project_name}
                            </Typography>
                        )}
                    </Box>
                    <Button
                        variant="contained"
                        startIcon={<AddIcon />}
                        onClick={() => navigate(`/projects/${id}/statements/create`)}
                    >
                        صورت وضعیت جدید
                    </Button>
                </Box>

                <StatementProjectChips project={project} />

                <Box sx={{ mb: 2, maxWidth: 420 }}>
                    <TextField
                        fullWidth
                        size="small"
                        placeholder="جستجو بر اساس شماره یا تاریخ صورت وضعیت"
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

                <TableContainer>
                    <Table>
                        <TableHead>
                            <TableRow>
                                <TableCell>شماره صورت وضعیت</TableCell>
                                <TableCell>تاریخ صورت وضعیت</TableCell>
                                <TableCell>تعداد ردیف‌ها</TableCell>
                                <TableCell>جمع قیمت ارسالی</TableCell>
                                <TableCell>جمع قیمت تاییدی</TableCell>
                                <TableCell>عملیات</TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {loading ? (
                                <TableRow>
                                    <TableCell colSpan={6}>
                                        <CircularProgress size={24} sx={{ my: 2 }} />
                                    </TableCell>
                                </TableRow>
                            ) : (
                                statements.map((statement) => (
                                    <TableRow
                                        key={statement.id}
                                        hover
                                        sx={{ cursor: 'pointer' }}
                                        onClick={() => navigate(`/projects/${id}/statements/${statement.id}`)}
                                    >
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {statement.statement_number}
                                            </Typography>
                                        </TableCell>
                                        <TableCell>
                                            <Box component="span" dir="ltr" sx={{ unicodeBidi: 'isolate' }}>
                                                {statement.statement_date}
                                            </Box>
                                        </TableCell>
                                        <TableCell>
                                            {formatMoney(statement.items_count ?? statement.items?.length ?? 0)}
                                        </TableCell>
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {formatMoney(statement.submitted_total)} ریال
                                            </Typography>
                                        </TableCell>
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {formatMoney(statement.approved_total)} ریال
                                            </Typography>
                                        </TableCell>
                                        <TableCell>
                                            <Stack direction="row" spacing={1}>
                                                <Tooltip title="مشاهده و مدیریت ردیف‌ها">
                                                    <IconButton
                                                        color="info"
                                                        onClick={(event) => {
                                                            event.stopPropagation();
                                                            navigate(`/projects/${id}/statements/${statement.id}`);
                                                        }}
                                                    >
                                                        <ItemsIcon />
                                                    </IconButton>
                                                </Tooltip>
                                                <Tooltip title="ویرایش شماره و تاریخ">
                                                    <IconButton
                                                        color="warning"
                                                        onClick={(event) => {
                                                            event.stopPropagation();
                                                            navigate(`/projects/${id}/statements/${statement.id}/edit`, {
                                                                state: { from: `/projects/${id}/statements` },
                                                            });
                                                        }}
                                                    >
                                                        <EditIcon />
                                                    </IconButton>
                                                </Tooltip>
                                            </Stack>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                            {!loading && !error && statements.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6}>
                                        {search.trim()
                                            ? 'صورت وضعیتی یافت نشد'
                                            : 'هنوز صورت وضعیتی ثبت نشده است. با دکمهٔ «صورت وضعیت جدید» شروع کنید.'}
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
