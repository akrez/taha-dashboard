import { useCallback, useEffect, useRef, useState } from 'react';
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
    MenuItem,
    Stack,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableFooter,
    TableHead,
    TableRow,
    TextField,
    Tooltip,
    Typography,
} from '@mui/material';
import {
    Add as AddIcon,
    ArrowBack as ArrowBackIcon,
    DeleteOutlined as DeleteIcon,
    EditOutlined as EditIcon,
    LibraryAddOutlined as AddRowIcon,
    SaveOutlined as SaveIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';
import MoneyField from './MoneyField';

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

function toItemPayload(row) {
    return {
        type: row.type === '' ? null : row.type,
        submitted_price: row.submitted_price === '' ? null : Number(row.submitted_price),
        approved_price: row.approved_price === '' ? null : Number(row.approved_price),
    };
}

function statementTotals(statement) {
    return (statement.items ?? []).reduce(
        (totals, item) => ({
            submitted: totals.submitted + (Number(item.submitted_price) || 0),
            approved: totals.approved + (Number(item.approved_price) || 0),
        }),
        { submitted: 0, approved: 0 },
    );
}

export default function ProjectStatementsPage() {
    const { id } = useParams();
    const navigate = useNavigate();

    const [project, setProject] = useState(null);
    const [itemTypes, setItemTypes] = useState([]);
    const [statements, setStatements] = useState([]);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [savingItemKey, setSavingItemKey] = useState(null);
    const [deletingItemKey, setDeletingItemKey] = useState(null);

    const rowKey = useRef(0);

    const nextKey = () => {
        rowKey.current += 1;

        return `row-${rowKey.current}`;
    };

    const load = useCallback(async () => {
        setLoading(true);
        setLoadError('');

        try {
            const { data } = await axios.get(`/api/projects/${id}/statements`);

            setProject(data.project ?? null);
            setItemTypes(data.item_types ?? []);
            setStatements(
                (data.data ?? []).map((statement) => ({
                    ...statement,
                    _key: `db-${statement.id}`,
                    items: (statement.items ?? []).map((item) => ({
                        ...item,
                        _key: `db-${item.id}`,
                        error: '',
                    })),
                })),
            );
        } catch (err) {
            setLoadError(apiError(err, 'بارگذاری صورت وضعیت‌ها ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, [id]);

    useEffect(() => {
        load();
    }, [load]);

    const addItemRow = (statementKey) => {
        setStatements((current) => current.map((statement) => (
            statement._key === statementKey
                ? {
                    ...statement,
                    items: [
                        ...statement.items,
                        {
                            _key: nextKey(),
                            id: null,
                            type: '',
                            submitted_price: '',
                            approved_price: '',
                            error: '',
                        },
                    ],
                }
                : statement
        )));
    };

    const updateItemField = (statementKey, itemKey, field) => (event) => {
        const { value } = event.target;

        setStatements((current) => current.map((statement) => (
            statement._key === statementKey
                ? {
                    ...statement,
                    items: statement.items.map((item) => (
                        item._key === itemKey ? { ...item, [field]: value } : item
                    )),
                }
                : statement
        )));
    };

    const updateItemMoney = (statementKey, itemKey, field) => (value) => {
        setStatements((current) => current.map((statement) => (
            statement._key === statementKey
                ? {
                    ...statement,
                    items: statement.items.map((item) => (
                        item._key === itemKey ? { ...item, [field]: value } : item
                    )),
                }
                : statement
        )));
    };

    const setItemError = (statementKey, itemKey, message) => {
        setStatements((current) => current.map((statement) => (
            statement._key === statementKey
                ? {
                    ...statement,
                    items: statement.items.map((item) => (
                        item._key === itemKey ? { ...item, error: message } : item
                    )),
                }
                : statement
        )));
    };

    const saveItem = async (statement, item) => {
        setSavingItemKey(item._key);
        setItemError(statement._key, item._key, '');

        try {
            const response = item.id
                ? await axios.put(`/api/statement-items/${item.id}`, toItemPayload(item))
                : await axios.post(`/api/statements/${statement.id}/items`, toItemPayload(item));

            const saved = response.data.data ?? response.data;

            setStatements((current) => current.map((row) => (
                row._key === statement._key
                    ? {
                        ...row,
                        items: row.items.map((currentItem) => (
                            currentItem._key === item._key
                                ? { ...saved, _key: item._key, error: '' }
                                : currentItem
                        )),
                    }
                    : row
            )));
        } catch (err) {
            setItemError(statement._key, item._key, apiError(err, 'ذخیره ردیف ناموفق بود.'));
        } finally {
            setSavingItemKey(null);
        }
    };

    const deleteItem = async (statement, item) => {
        if (!item.id) {
            setStatements((current) => current.map((row) => (
                row._key === statement._key
                    ? { ...row, items: row.items.filter((currentItem) => currentItem._key !== item._key) }
                    : row
            )));

            return;
        }

        if (!window.confirm('این ردیف صورت وضعیت حذف شود؟')) {
            return;
        }

        setDeletingItemKey(item._key);
        setItemError(statement._key, item._key, '');

        try {
            await axios.delete(`/api/statement-items/${item.id}`);

            setStatements((current) => current.map((row) => (
                row._key === statement._key
                    ? { ...row, items: row.items.filter((currentItem) => currentItem._key !== item._key) }
                    : row
            )));
        } catch (err) {
            setItemError(statement._key, item._key, apiError(err, 'حذف ردیف ناموفق بود.'));
        } finally {
            setDeletingItemKey(null);
        }
    };

    if (loading) {
        return (
            <Card>
                <CardContent>
                    <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
                        <CircularProgress />
                    </Box>
                </CardContent>
            </Card>
        );
    }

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

                {project && (
                    <Stack direction="row" spacing={2} flexWrap="wrap" useFlexGap sx={{ mb: 3 }}>
                        <Chip
                            color="secondary"
                            variant="outlined"
                            label={`کد سپهر: ${project.internal_code || '—'}`}
                            sx={{ '& .MuiChip-label': { fontSize: '0.9375rem', fontWeight: 500 } }}
                        />
                        <Chip
                            color="secondary"
                            variant="outlined"
                            label={`نام پروژه: ${project.project_name || '—'}`}
                            sx={{ '& .MuiChip-label': { fontSize: '0.9375rem', fontWeight: 500 } }}
                        />
                        <Chip
                            color="secondary"
                            variant="outlined"
                            label={`نوع گروه: ${project.project_group_trans || project.project_group || '—'}`}
                            sx={{ '& .MuiChip-label': { fontSize: '0.9375rem', fontWeight: 500 } }}
                        />
                    </Stack>
                )}

                {loadError && (
                    <Alert severity="error" sx={{ mb: 2 }}>
                        {loadError}
                    </Alert>
                )}

                {statements.length === 0 && !loadError && (
                    <Alert severity="info">
                        هنوز صورت وضعیتی ثبت نشده است. با دکمهٔ «صورت وضعیت جدید» شروع کنید.
                    </Alert>
                )}

                <Stack spacing={2}>
                    {statements.map((statement) => {
                        const totals = statementTotals(statement);

                        return (
                            <Box
                                key={statement._key}
                                sx={{
                                    border: '1px solid',
                                    borderColor: 'divider',
                                    borderRadius: 2,
                                    overflow: 'hidden',
                                }}
                            >
                                <Box
                                    sx={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        gap: 1.5,
                                        px: 2,
                                        py: 1.5,
                                        bgcolor: 'grey.50',
                                        borderBottom: '1px solid',
                                        borderColor: 'divider',
                                    }}
                                >
                                    <Typography variant="subtitle2" fontWeight={700}>
                                        صورت وضعیت شماره {statement.statement_number}
                                    </Typography>
                                    <Typography
                                        variant="subtitle2"
                                        fontWeight={700}
                                        color="text.secondary"
                                        sx={{ display: 'flex', alignItems: 'center', gap: 0.5 }}
                                    >
                                        تاریخ:
                                        <Box component="span" dir="ltr" sx={{ unicodeBidi: 'isolate' }}>
                                            {statement.statement_date}
                                        </Box>
                                    </Typography>
                                    <Tooltip title="ویرایش شماره و تاریخ">
                                        <IconButton
                                            color="warning"
                                            onClick={() => navigate(`/projects/${id}/statements/${statement.id}/edit`)}
                                            sx={{ ml: 'auto' }}
                                        >
                                            <EditIcon />
                                        </IconButton>
                                    </Tooltip>
                                </Box>

                                <Box sx={{ p: 2 }}>
                                    <TableContainer>
                                        <Table size="small">
                                            <TableHead>
                                                <TableRow>
                                                    <TableCell sx={{ width: 260, verticalAlign: 'middle' }}>
                                                        <Box
                                                            sx={{
                                                                display: 'flex',
                                                                alignItems: 'center',
                                                                gap: 1,
                                                                whiteSpace: 'nowrap',
                                                            }}
                                                        >
                                                            <Tooltip title="افزودن ردیف">
                                                                <IconButton
                                                                    color="success"
                                                                    sx={{ p: 0.5 }}
                                                                    onClick={() => addItemRow(statement._key)}
                                                                    aria-label="افزودن ردیف"
                                                                >
                                                                    <AddRowIcon />
                                                                </IconButton>
                                                            </Tooltip>
                                                            <Box component="span" sx={{ lineHeight: 1 }}>نوع</Box>
                                                        </Box>
                                                    </TableCell>
                                                    <TableCell sx={{ width: 220, verticalAlign: 'middle' }}>قیمت ارسالی (ریال)</TableCell>
                                                    <TableCell sx={{ width: 220, verticalAlign: 'middle' }}>قیمت تاییدی (ریال)</TableCell>
                                                    <TableCell sx={{ width: 96, verticalAlign: 'middle' }} align="center" />
                                                </TableRow>
                                            </TableHead>
                                            <TableBody>
                                                {statement.items.length === 0 && (
                                                    <TableRow>
                                                        <TableCell colSpan={4} align="center">
                                                            هنوز ردیفی ثبت نشده است. با دکمه + یک ردیف اضافه کنید.
                                                        </TableCell>
                                                    </TableRow>
                                                )}

                                                {statement.items.map((item) => (
                                                    <TableRow key={item._key}>
                                                        <TableCell>
                                                            <TextField
                                                                size="small"
                                                                fullWidth
                                                                select
                                                                value={item.type}
                                                                onChange={updateItemField(statement._key, item._key, 'type')}
                                                            >
                                                                <MenuItem value="">انتخاب نشده</MenuItem>
                                                                {itemTypes.map((type) => (
                                                                    <MenuItem key={type.name} value={type.name}>
                                                                        {type.trans}
                                                                    </MenuItem>
                                                                ))}
                                                            </TextField>
                                                        </TableCell>
                                                        <TableCell>
                                                            <MoneyField
                                                                size="small"
                                                                fullWidth
                                                                value={item.submitted_price}
                                                                onChange={updateItemMoney(statement._key, item._key, 'submitted_price')}
                                                            />
                                                        </TableCell>
                                                        <TableCell>
                                                            <MoneyField
                                                                size="small"
                                                                fullWidth
                                                                value={item.approved_price}
                                                                onChange={updateItemMoney(statement._key, item._key, 'approved_price')}
                                                            />
                                                        </TableCell>
                                                        <TableCell align="center">
                                                            <Stack direction="row" spacing={0.5} justifyContent="center">
                                                                <Tooltip title={item.id ? 'ذخیره تغییرات' : 'ثبت ردیف'}>
                                                                    <span>
                                                                        <IconButton
                                                                            size="small"
                                                                            color="success"
                                                                            disabled={savingItemKey === item._key}
                                                                            onClick={() => saveItem(statement, item)}
                                                                        >
                                                                            {savingItemKey === item._key
                                                                                ? <CircularProgress size={18} />
                                                                                : <SaveIcon fontSize="small" />}
                                                                        </IconButton>
                                                                    </span>
                                                                </Tooltip>
                                                                <Tooltip title="حذف">
                                                                    <span>
                                                                        <IconButton
                                                                            size="small"
                                                                            color="error"
                                                                            disabled={deletingItemKey === item._key}
                                                                            onClick={() => deleteItem(statement, item)}
                                                                        >
                                                                            {deletingItemKey === item._key
                                                                                ? <CircularProgress size={18} />
                                                                                : <DeleteIcon fontSize="small" />}
                                                                        </IconButton>
                                                                    </span>
                                                                </Tooltip>
                                                            </Stack>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}

                                                {statement.items.filter((item) => item.error).map((item) => (
                                                    <TableRow key={`${item._key}-error`}>
                                                        <TableCell colSpan={4} sx={{ border: 0, py: 0.5 }}>
                                                            <Alert
                                                                severity="error"
                                                                onClose={() => setItemError(statement._key, item._key, '')}
                                                            >
                                                                {item.error}
                                                            </Alert>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                            <TableFooter>
                                                <TableRow>
                                                    <TableCell sx={{ fontWeight: 700 }}>جمع</TableCell>
                                                    <TableCell>
                                                        <TextField
                                                            size="small"
                                                            disabled
                                                            fullWidth
                                                            label=""
                                                            value={formatMoney(totals.submitted)}
                                                            slotProps={{ htmlInput: { dir: 'ltr', style: { textAlign: 'right' } } }}
                                                        />
                                                    </TableCell>
                                                    <TableCell>
                                                        <TextField
                                                            size="small"
                                                            disabled
                                                            fullWidth
                                                            label=""
                                                            value={formatMoney(totals.approved)}
                                                            slotProps={{ htmlInput: { dir: 'ltr', style: { textAlign: 'right' } } }}
                                                        />
                                                    </TableCell>
                                                    <TableCell />
                                                </TableRow>
                                            </TableFooter>
                                        </Table>
                                    </TableContainer>
                                </Box>
                            </Box>
                        );
                    })}
                </Stack>
            </CardContent>
        </Card>
    );
}
