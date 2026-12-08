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
    Dialog,
    DialogActions,
    DialogContent,
    DialogTitle,
    Divider,
    IconButton,
    MenuItem,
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
    Check as SaveIcon,
    DeleteOutlined as DeleteIcon,
    Edit as EditIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';
import JalaliDatePicker from './JalaliDatePicker';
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

    const [dialog, setDialog] = useState({
        open: false,
        mode: 'create',
        targetKey: null,
        targetId: null,
        statement_number: '',
        statement_date: '',
        error: '',
        saving: false,
    });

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

    const openCreateDialog = () => {
        setDialog({
            open: true,
            mode: 'create',
            targetKey: null,
            targetId: null,
            statement_number: '',
            statement_date: '',
            error: '',
            saving: false,
        });
    };

    const openEditDialog = (statement) => {
        setDialog({
            open: true,
            mode: 'edit',
            targetKey: statement._key,
            targetId: statement.id,
            statement_number: statement.statement_number,
            statement_date: statement.statement_date,
            error: '',
            saving: false,
        });
    };

    const closeDialog = () => {
        setDialog((current) => ({ ...current, open: false }));
    };

    const submitStatement = async (event) => {
        event.preventDefault();

        const payload = {
            statement_number: dialog.statement_number === '' ? null : Number(dialog.statement_number),
            statement_date: dialog.statement_date,
        };

        setDialog((current) => ({ ...current, saving: true, error: '' }));

        try {
            if (dialog.mode === 'edit') {
                const { data } = await axios.put(`/api/statements/${dialog.targetId}`, payload);
                const saved = data.data ?? data;

                setStatements((current) => current.map((statement) => (
                    statement._key === dialog.targetKey
                        ? { ...statement, statement_number: saved.statement_number, statement_date: saved.statement_date }
                        : statement
                )));
            } else {
                const { data } = await axios.post(`/api/projects/${id}/statements`, payload);
                const saved = data.data ?? data;

                setStatements((current) => [
                    ...current,
                    {
                        ...saved,
                        _key: `db-${saved.id}`,
                        items: [],
                    },
                ]);
            }

            closeDialog();
        } catch (err) {
            setDialog((current) => ({
                ...current,
                saving: false,
                error: apiError(err, 'ذخیره صورت وضعیت ناموفق بود.'),
            }));
        }
    };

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
                <Stack direction="row" alignItems="center" spacing={1} sx={{ mb: 1 }}>
                    <IconButton onClick={() => navigate('/projects')} aria-label="بازگشت">
                        <ArrowBackIcon />
                    </IconButton>
                    <Box sx={{ minWidth: 0 }}>
                        <Typography variant="h6">صورت وضعیت‌های پروژه</Typography>
                        {project?.project_name && (
                            <Typography variant="body2" color="text.secondary" noWrap>
                                {project.project_name}
                            </Typography>
                        )}
                    </Box>
                    <Button
                        variant="contained"
                        startIcon={<AddIcon />}
                        onClick={openCreateDialog}
                        sx={{ ml: 'auto' }}
                    >
                        صورت وضعیت جدید
                    </Button>
                </Stack>

                {project && (
                    <Stack direction="row" spacing={1} flexWrap="wrap" useFlexGap sx={{ mb: 2 }}>
                        <Chip size="small" variant="outlined" label={`کد سپهر: ${project.internal_code || '—'}`} />
                        <Chip size="small" variant="outlined" label={`نام پروژه: ${project.project_name || '—'}`} />
                        <Chip
                            size="small"
                            variant="outlined"
                            label={`نوع گروه: ${project.project_group_trans || project.project_group || '—'}`}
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
                                    p: 2,
                                }}
                            >
                                <Stack direction="row" alignItems="center" spacing={1} sx={{ mb: 1 }}>
                                    <Typography variant="subtitle1" fontWeight={600}>
                                        صورت وضعیت شماره {statement.statement_number}
                                    </Typography>
                                    <Typography variant="body2" color="text.secondary">
                                        تاریخ: {statement.statement_date}
                                    </Typography>
                                    <Tooltip title="ویرایش شماره و تاریخ">
                                        <IconButton
                                            size="small"
                                            onClick={() => openEditDialog(statement)}
                                            sx={{ ml: 'auto' }}
                                        >
                                            <EditIcon fontSize="small" />
                                        </IconButton>
                                    </Tooltip>
                                </Stack>

                                <TableContainer>
                                    <Table size="small">
                                        <TableHead>
                                            <TableRow>
                                                <TableCell sx={{ width: 220 }}>نوع</TableCell>
                                                <TableCell sx={{ width: 220 }}>قیمت ارسالی (ریال)</TableCell>
                                                <TableCell sx={{ width: 220 }}>قیمت تاییدی (ریال)</TableCell>
                                                <TableCell />
                                                <TableCell sx={{ width: 96 }} align="center">
                                                    <Tooltip title="افزودن ردیف">
                                                        <IconButton
                                                            size="small"
                                                            color="primary"
                                                            onClick={() => addItemRow(statement._key)}
                                                            aria-label="افزودن ردیف"
                                                        >
                                                            <AddIcon fontSize="small" />
                                                        </IconButton>
                                                    </Tooltip>
                                                </TableCell>
                                            </TableRow>
                                        </TableHead>
                                        <TableBody>
                                            {statement.items.length === 0 && (
                                                <TableRow>
                                                    <TableCell colSpan={5} align="center">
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
                                                    <TableCell />
                                                    <TableCell align="center">
                                                        <Stack direction="row" spacing={0.5} justifyContent="center">
                                                            <Tooltip title={item.id ? 'ذخیره تغییرات' : 'ثبت ردیف'}>
                                                                <span>
                                                                    <IconButton
                                                                        size="small"
                                                                        color="primary"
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
                                                    <TableCell colSpan={5} sx={{ border: 0, py: 0.5 }}>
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
                                    </Table>
                                </TableContainer>

                                <Divider sx={{ my: 1.5 }} />

                                <Stack direction={{ xs: 'column', sm: 'row' }} spacing={3}>
                                    <Typography variant="body2" fontWeight={600}>
                                        جمع قیمت ارسالی: {formatMoney(totals.submitted)} ریال
                                    </Typography>
                                    <Typography variant="body2" fontWeight={600}>
                                        جمع قیمت تاییدی: {formatMoney(totals.approved)} ریال
                                    </Typography>
                                </Stack>
                            </Box>
                        );
                    })}
                </Stack>
            </CardContent>

            <Dialog open={dialog.open} onClose={closeDialog} fullWidth maxWidth="xs">
                <Box component="form" onSubmit={submitStatement}>
                    <DialogTitle>
                        {dialog.mode === 'edit' ? 'ویرایش صورت وضعیت' : 'صورت وضعیت جدید'}
                    </DialogTitle>
                    <DialogContent>
                        <Stack spacing={2} sx={{ mt: 1 }}>
                            {dialog.error && <Alert severity="error">{dialog.error}</Alert>}
                            <TextField
                                label="شماره صورت وضعیت"
                                type="number"
                                fullWidth
                                required
                                value={dialog.statement_number}
                                onChange={(event) => setDialog((current) => ({
                                    ...current,
                                    statement_number: event.target.value,
                                }))}
                                slotProps={{ htmlInput: { min: 1, step: 1 } }}
                            />
                            <JalaliDatePicker
                                label="تاریخ صورت وضعیت"
                                value={dialog.statement_date}
                                onChange={(value) => setDialog((current) => ({ ...current, statement_date: value }))}
                            />
                        </Stack>
                    </DialogContent>
                    <DialogActions>
                        <Button onClick={closeDialog} disabled={dialog.saving}>
                            انصراف
                        </Button>
                        <Button type="submit" variant="contained" disabled={dialog.saving}>
                            {dialog.saving ? <CircularProgress size={20} /> : 'ذخیره'}
                        </Button>
                    </DialogActions>
                </Box>
            </Dialog>
        </Card>
    );
}
