import { useCallback, useEffect, useRef, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    CardContent,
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
    ArrowBack as ArrowBackIcon,
    DeleteOutlined as DeleteIcon,
    EditOutlined as EditIcon,
    LibraryAddOutlined as AddRowIcon,
    SaveOutlined as SaveIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';
import MoneyField from './MoneyField';
import { apiError, formatMoney, StatementProjectChips, statementTotals } from './statementHelpers';

function toItemPayload(row) {
    return {
        type: row.type === '' ? null : row.type,
        submitted_price: row.submitted_price === '' ? null : Number(row.submitted_price),
        approved_price: row.approved_price === '' ? null : Number(row.approved_price),
    };
}

/**
 * صفحه مشاهده و مدیریت ردیف‌های یک صورت وضعیت.
 */
export default function ProjectStatementDetailPage() {
    const { id, statementId } = useParams();
    const navigate = useNavigate();
    const backTo = `/projects/${id}/statements`;

    const [project, setProject] = useState(null);
    const [itemTypes, setItemTypes] = useState([]);
    const [statement, setStatement] = useState(null);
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
            const { data } = await axios.get(`/api/statements/${statementId}`);
            const loaded = data.data ?? null;

            if (!loaded || String(loaded.project_id) !== String(id)) {
                setProject(data.project ?? null);
                setStatement(null);
                setLoadError('صورت وضعیت مورد نظر در این پروژه یافت نشد.');

                return;
            }

            setProject(data.project ?? null);
            setItemTypes(data.item_types ?? []);
            setStatement({
                ...loaded,
                items: (loaded.items ?? []).map((item) => ({
                    ...item,
                    _key: `db-${item.id}`,
                    error: '',
                })),
            });
        } catch (err) {
            setLoadError(apiError(err, 'بارگذاری صورت وضعیت ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, [id, statementId]);

    useEffect(() => {
        load();
    }, [load]);

    const addItemRow = () => {
        setStatement((current) => (
            current
                ? {
                    ...current,
                    items: [
                        ...current.items,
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
                : current
        ));
    };

    const updateItemField = (itemKey, field) => (event) => {
        const { value } = event.target;

        setStatement((current) => (
            current
                ? {
                    ...current,
                    items: current.items.map((item) => (
                        item._key === itemKey ? { ...item, [field]: value } : item
                    )),
                }
                : current
        ));
    };

    const updateItemMoney = (itemKey, field) => (value) => {
        setStatement((current) => (
            current
                ? {
                    ...current,
                    items: current.items.map((item) => (
                        item._key === itemKey ? { ...item, [field]: value } : item
                    )),
                }
                : current
        ));
    };

    const setItemError = (itemKey, message) => {
        setStatement((current) => (
            current
                ? {
                    ...current,
                    items: current.items.map((item) => (
                        item._key === itemKey ? { ...item, error: message } : item
                    )),
                }
                : current
        ));
    };

    const saveItem = async (item) => {
        if (!statement) {
            return;
        }

        setSavingItemKey(item._key);
        setItemError(item._key, '');

        try {
            const response = item.id
                ? await axios.put(`/api/statement-items/${item.id}`, toItemPayload(item))
                : await axios.post(`/api/statements/${statement.id}/items`, toItemPayload(item));

            const saved = response.data.data ?? response.data;

            setStatement((current) => (
                current
                    ? {
                        ...current,
                        items: current.items.map((currentItem) => (
                            currentItem._key === item._key
                                ? { ...saved, _key: item._key, error: '' }
                                : currentItem
                        )),
                    }
                    : current
            ));
        } catch (err) {
            setItemError(item._key, apiError(err, 'ذخیره ردیف ناموفق بود.'));
        } finally {
            setSavingItemKey(null);
        }
    };

    const deleteItem = async (item) => {
        if (!item.id) {
            setStatement((current) => (
                current
                    ? {
                        ...current,
                        items: current.items.filter((currentItem) => currentItem._key !== item._key),
                    }
                    : current
            ));

            return;
        }

        if (!window.confirm('این ردیف صورت وضعیت حذف شود؟')) {
            return;
        }

        setDeletingItemKey(item._key);
        setItemError(item._key, '');

        try {
            await axios.delete(`/api/statement-items/${item.id}`);

            setStatement((current) => (
                current
                    ? {
                        ...current,
                        items: current.items.filter((currentItem) => currentItem._key !== item._key),
                    }
                    : current
            ));
        } catch (err) {
            setItemError(item._key, apiError(err, 'حذف ردیف ناموفق بود.'));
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

    const totals = statementTotals(statement);

    return (
        <Card>
            <CardContent>
                <Box sx={{ display: 'flex', alignItems: 'flex-start', gap: 1, mb: 2 }}>
                    <IconButton onClick={() => navigate(backTo)} aria-label="بازگشت">
                        <ArrowBackIcon />
                    </IconButton>
                    <Box sx={{ minWidth: 0, flexGrow: 1 }}>
                        <Typography variant="h6">
                            {statement ? `صورت وضعیت شماره ${statement.statement_number}` : 'جزئیات صورت وضعیت'}
                        </Typography>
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
                    {statement && (
                        <Button
                            variant="outlined"
                            color="warning"
                            startIcon={<EditIcon />}
                            onClick={() => navigate(`/projects/${id}/statements/${statement.id}/edit`, {
                                state: { from: `/projects/${id}/statements/${statement.id}` },
                            })}
                        >
                            ویرایش شماره و تاریخ
                        </Button>
                    )}
                </Box>

                <StatementProjectChips
                    project={project}
                    statementDate={statement?.statement_date}
                />

                {loadError && (
                    <Alert severity="error" sx={{ mb: 2 }}>
                        {loadError}
                    </Alert>
                )}

                {statement && !loadError && (
                    <Box
                        sx={{
                            border: '1px solid',
                            borderColor: 'divider',
                            borderRadius: 2,
                            overflow: 'hidden',
                            p: 2,
                        }}
                    >
                        <TableContainer>
                            <Table
                                size="small"
                                sx={{
                                    '& tfoot tr:last-of-type td': { borderBottom: 0 },
                                }}
                            >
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
                                                        onClick={addItemRow}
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
                                                    onChange={updateItemField(item._key, 'type')}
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
                                                    onChange={updateItemMoney(item._key, 'submitted_price')}
                                                />
                                            </TableCell>
                                            <TableCell>
                                                <MoneyField
                                                    size="small"
                                                    fullWidth
                                                    value={item.approved_price}
                                                    onChange={updateItemMoney(item._key, 'approved_price')}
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
                                                                onClick={() => saveItem(item)}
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
                                                                onClick={() => deleteItem(item)}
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
                                                    onClose={() => setItemError(item._key, '')}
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
                )}
            </CardContent>
        </Card>
    );
}
