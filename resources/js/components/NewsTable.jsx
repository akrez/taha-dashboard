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
    Stack,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    Tooltip,
    Typography,
} from '@mui/material';
import {
    Add as AddIcon,
    DeleteOutlined as DeleteIcon,
    EditOutlined as EditIcon,
    Image as ImageIcon,
} from '@mui/icons-material';
import { useNavigate } from 'react-router-dom';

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

export default function NewsTable() {
    const navigate = useNavigate();

    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleteError, setDeleteError] = useState('');
    const [deleting, setDeleting] = useState(false);

    const load = useCallback(async () => {
        setLoading(true);

        try {
            const res = await axios.get('/api/news');

            setItems(res.data.data ?? []);
            setError('');
        } catch (err) {
            setError(apiError(err, 'بارگذاری اخبار ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        load();
    }, [load]);

    const openDelete = (item) => {
        setDeleteError('');
        setDeleteTarget(item);
    };

    const closeDelete = () => {
        if (!deleting) {
            setDeleteTarget(null);
        }
    };

    const confirmDelete = async () => {
        setDeleteError('');
        setDeleting(true);

        try {
            await axios.delete(`/api/news/${deleteTarget.id}`);

            setDeleteTarget(null);
            await load();
        } catch (err) {
            setDeleteError(apiError(err, 'حذف خبر ناموفق بود.'));
        } finally {
            setDeleting(false);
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
                    <Typography variant="h6">مدیریت اخبار</Typography>
                    <Button
                        variant="contained"
                        startIcon={<AddIcon />}
                        onClick={() => navigate('/news/manage/create')}
                    >
                        خبر جدید
                    </Button>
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
                                <TableCell>تصویر</TableCell>
                                <TableCell>عنوان</TableCell>
                                <TableCell>تاریخ انتشار</TableCell>
                                <TableCell>ترتیب</TableCell>
                                <TableCell>نمایش</TableCell>
                                <TableCell>صفحه اول</TableCell>
                                <TableCell>عملیات</TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {loading ? (
                                <TableRow>
                                    <TableCell colSpan={7}>
                                        <CircularProgress size={24} sx={{ my: 2 }} />
                                    </TableCell>
                                </TableRow>
                            ) : (
                                items.map((item) => (
                                    <TableRow key={item.id} hover>
                                        <TableCell>
                                            {item.image_url ? (
                                                <Box
                                                    component="img"
                                                    src={item.image_url}
                                                    alt={item.title}
                                                    sx={{
                                                        width: 96,
                                                        height: 56,
                                                        objectFit: 'cover',
                                                        borderRadius: 1,
                                                    }}
                                                />
                                            ) : (
                                                <ImageIcon color="disabled" />
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <Typography variant="body2" fontWeight={600}>
                                                {item.title}
                                            </Typography>
                                            {item.short_description && (
                                                <Typography
                                                    variant="caption"
                                                    color="text.secondary"
                                                    sx={{
                                                        display: 'block',
                                                        maxWidth: 280,
                                                        overflow: 'hidden',
                                                        textOverflow: 'ellipsis',
                                                        whiteSpace: 'nowrap',
                                                    }}
                                                >
                                                    {item.short_description}
                                                </Typography>
                                            )}
                                        </TableCell>
                                        <TableCell>{item.publish_date_label || '—'}</TableCell>
                                        <TableCell>{item.sort_order}</TableCell>
                                        <TableCell>
                                            <Chip
                                                size="small"
                                                label={item.is_visible ? 'نمایش' : 'مخفی'}
                                                color={item.is_visible ? 'success' : 'default'}
                                                variant={item.is_visible ? 'filled' : 'outlined'}
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <Chip
                                                size="small"
                                                label={item.show_on_home ? 'نمایش' : 'عدم نمایش'}
                                                color={item.show_on_home ? 'info' : 'default'}
                                                variant={item.show_on_home ? 'filled' : 'outlined'}
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <Stack direction="row" spacing={1}>
                                                <Tooltip title="ویرایش">
                                                    <IconButton
                                                        color="warning"
                                                        onClick={() => navigate(`/news/manage/${item.id}/edit`)}
                                                    >
                                                        <EditIcon />
                                                    </IconButton>
                                                </Tooltip>
                                                <Tooltip title="حذف">
                                                    <IconButton
                                                        color="error"
                                                        onClick={() => openDelete(item)}
                                                    >
                                                        <DeleteIcon />
                                                    </IconButton>
                                                </Tooltip>
                                            </Stack>
                                        </TableCell>
                                    </TableRow>
                                ))
                            )}
                            {!loading && items.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={7}>
                                        خبری ثبت نشده است
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </TableContainer>
            </CardContent>

            <Dialog
                open={Boolean(deleteTarget)}
                onClose={closeDelete}
                fullWidth
                maxWidth="xs"
            >
                <DialogTitle>حذف خبر</DialogTitle>
                <DialogContent>
                    {deleteError && (
                        <Alert severity="error" sx={{ mb: 2 }}>
                            {deleteError}
                        </Alert>
                    )}
                    <Typography>آیا از حذف «{deleteTarget?.title}» مطمئن هستید؟</Typography>
                </DialogContent>
                <DialogActions>
                    <Button onClick={closeDelete} disabled={deleting}>
                        انصراف
                    </Button>
                    <Button color="error" variant="contained" onClick={confirmDelete} disabled={deleting}>
                        حذف
                    </Button>
                </DialogActions>
            </Dialog>
        </Card>
    );
}
