import { useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    CardContent,
    CircularProgress,
    Divider,
    IconButton,
    Stack,
    Switch,
    TextField,
    Typography,
} from '@mui/material';
import {
    ArrowBack as ArrowBackIcon,
    Image as ImageIcon,
    Save as SaveIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';
import JalaliDatePicker from './JalaliDatePicker';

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

const emptyForm = {
    title: '',
    short_description: '',
    description: '',
    publish_date: '',
    expiry_date: '',
    show_on_home: true,
};

export default function NewsFormPage() {
    const { id } = useParams();
    const navigate = useNavigate();
    const isEdit = Boolean(id);

    const [form, setForm] = useState(emptyForm);
    const [image, setImage] = useState(null);
    const [preview, setPreview] = useState(null);
    const [loading, setLoading] = useState(isEdit);
    const [loadError, setLoadError] = useState('');
    const [formError, setFormError] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        if (!isEdit) {
            return undefined;
        }

        let active = true;

        setLoading(true);

        axios
            .get(`/api/news/${id}`)
            .then((res) => {
                if (!active) {
                    return;
                }

                const item = res.data.data;

                setForm({
                    title: item.title ?? '',
                    short_description: item.short_description ?? '',
                    description: item.description ?? '',
                    // فرم شمسی است و سرور مقدار میلادی را برمی‌گرداند؛ نسخهٔ شمسی را نمایش می‌دهیم.
                    publish_date: item.publish_date_jalali ?? '',
                    expiry_date: item.expiry_date_jalali ?? '',
                    show_on_home: Boolean(item.show_on_home),
                });
                setPreview(item.image_url ?? null);
                setLoadError('');
            })
            .catch((err) => {
                if (active) {
                    setLoadError(apiError(err, 'بارگذاری خبر ناموفق بود.'));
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
    }, [id, isEdit]);

    // Release the object URL created for the local image preview.
    useEffect(() => {
        return () => {
            if (preview?.startsWith('blob:')) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const handleImage = (event) => {
        const file = event.target.files?.[0] ?? null;

        setImage(file);
        setPreview(file ? URL.createObjectURL(file) : preview ?? null);
    };

    const submit = async (event) => {
        event.preventDefault();
        setFormError('');
        setSaving(true);

        const payload = new FormData();
        payload.append('title', form.title);
        payload.append('short_description', form.short_description ?? '');
        payload.append('description', form.description ?? '');
        payload.append('publish_date', form.publish_date ?? '');
        payload.append('expiry_date', form.expiry_date ?? '');
        payload.append('show_on_home', form.show_on_home ? '1' : '0');

        if (image) {
            payload.append('image', image);
        }

        try {
            if (isEdit) {
                // PHP cannot read multipart bodies on PUT, so spoof the method.
                payload.append('_method', 'PUT');
                await axios.post(`/api/news/${id}`, payload);
            } else {
                await axios.post('/api/news', payload);
            }

            navigate('/news/manage');
        } catch (err) {
            setFormError(apiError(err, 'ذخیره خبر ناموفق بود.'));
        } finally {
            setSaving(false);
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

    if (loadError) {
        return (
            <Card>
                <CardContent>
                    <Alert severity="error" sx={{ mb: 2 }}>
                        {loadError}
                    </Alert>
                    <Button startIcon={<ArrowBackIcon />} onClick={() => navigate('/news/manage')}>
                        بازگشت به فهرست اخبار
                    </Button>
                </CardContent>
            </Card>
        );
    }

    return (
        <Card>
            <CardContent>
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1, mb: 0.5, minHeight: 48 }}>
                    <IconButton
                        onClick={() => navigate('/news/manage')}
                        aria-label="بازگشت"
                        sx={{ flexShrink: 0 }}
                    >
                        <ArrowBackIcon />
                    </IconButton>
                    <Typography variant="h6" noWrap sx={{ lineHeight: 1.4 }}>
                        {isEdit ? 'ویرایش خبر' : 'خبر جدید'}
                    </Typography>
                </Box>

                <Box component="form" onSubmit={submit} sx={{ maxWidth: 940, mx: 'auto' }}>
                    {formError && (
                        <Alert severity="error" sx={{ mb: 2 }}>
                            {formError}
                        </Alert>
                    )}

                    <Box
                        sx={{
                            display: 'grid',
                            gap: 3,
                            gridTemplateColumns: { xs: '1fr', md: 'minmax(0, 2fr) minmax(0, 1fr)' },
                        }}
                    >
                        {/* ستون اصلی: متن خبر */}
                        <Stack spacing={2}>
                            <TextField
                                size="small"
                                fullWidth
                                required
                                autoFocus
                                label="عنوان"
                                placeholder="عنوان خبر…"
                                value={form.title}
                                onChange={(event) =>
                                    setForm((current) => ({ ...current, title: event.target.value }))
                                }
                            />
                            <TextField
                                size="small"
                                fullWidth
                                label="توضیح کوتاه"
                                placeholder="یک خلاصهٔ یک‌خطی برای کارت‌های صفحهٔ اول و آرشیو"
                                helperText="برای کارت‌های صفحهٔ اول و آرشیو استفاده می‌شود"
                                value={form.short_description}
                                onChange={(event) =>
                                    setForm((current) => ({ ...current, short_description: event.target.value }))
                                }
                            />
                            <TextField
                                size="small"
                                fullWidth
                                multiline
                                minRows={9}
                                label="توضیحات"
                                placeholder="متن کامل خبر…"
                                value={form.description}
                                onChange={(event) =>
                                    setForm((current) => ({ ...current, description: event.target.value }))
                                }
                            />
                        </Stack>

                        {/* ستون کناری: زمان‌بندی، تصویر و تنظیمات */}
                        <Stack spacing={2}>
                            <Box
                                sx={{
                                    p: 2,
                                    borderRadius: 2,
                                    border: '1px solid',
                                    borderColor: 'divider',
                                    bgcolor: 'grey.50',
                                }}
                            >
                                <Typography variant="subtitle2" fontWeight={700} sx={{ mb: 1.5 }}>
                                    زمان نمایش
                                </Typography>
                                <Stack spacing={2}>
                                    <JalaliDatePicker
                                        withTime
                                        label="تاریخ انتشار"
                                        value={form.publish_date}
                                        onChange={(value) =>
                                            setForm((current) => ({ ...current, publish_date: value }))
                                        }
                                    />
                                    <JalaliDatePicker
                                        withTime
                                        label="تاریخ انقضا"
                                        value={form.expiry_date}
                                        onChange={(value) =>
                                            setForm((current) => ({ ...current, expiry_date: value }))
                                        }
                                    />
                                    <Typography variant="caption" color="text.secondary">
                                        ساعت خالی یعنی «۰۰:۰۰»؛ تاریخ انتشار خالی یعنی «همین حالا» و تاریخ انقضای خالی یعنی خبر همیشه نمایش داده می‌شود.
                                    </Typography>
                                </Stack>
                            </Box>

                            <Box
                                sx={{
                                    p: 2,
                                    borderRadius: 2,
                                    border: '1px solid',
                                    borderColor: 'divider',
                                }}
                            >
                                <Box
                                    sx={{
                                        width: '100%',
                                        aspectRatio: '16 / 10',
                                        borderRadius: 1.5,
                                        bgcolor: 'action.hover',
                                        backgroundImage: preview ? `url(${preview})` : 'none',
                                        backgroundSize: 'cover',
                                        backgroundPosition: 'center',
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        mb: 1.5,
                                    }}
                                >
                                    {!preview && <ImageIcon color="disabled" />}
                                </Box>
                                <Button
                                    variant="outlined"
                                    component="label"
                                    fullWidth
                                    startIcon={<ImageIcon />}
                                >
                                    انتخاب تصویر
                                    <input hidden type="file" accept="image/*" onChange={handleImage} />
                                </Button>
                                <Typography variant="caption" color="text.secondary" sx={{ display: 'block', mt: 1 }}>
                                    فرمت‌های تصویری، حداکثر ۵ مگابایت
                                </Typography>
                            </Box>

                            <Box
                                sx={{
                                    p: 2,
                                    borderRadius: 2,
                                    border: '1px solid',
                                    borderColor: 'divider',
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'space-between',
                                    gap: 1,
                                }}
                            >
                                <Box>
                                    <Typography variant="subtitle2" fontWeight={700}>
                                        نمایش در صفحه اول
                                    </Typography>
                                    <Typography variant="caption" color="text.secondary">
                                        نمایش در ردیف اخبار بالای صفحهٔ اصلی
                                    </Typography>
                                </Box>
                                <Switch
                                    checked={form.show_on_home}
                                    onChange={(event) =>
                                        setForm((current) => ({
                                            ...current,
                                            show_on_home: event.target.checked,
                                        }))
                                    }
                                />
                            </Box>
                        </Stack>
                    </Box>

                    <Divider sx={{ mt: 4 }} />

                    <Box
                        sx={{
                            position: 'sticky',
                            bottom: 0,
                            py: 2,
                            display: 'flex',
                            justifyContent: 'flex-end',
                            gap: 1,
                            bgcolor: 'background.paper',
                        }}
                    >
                        <Button onClick={() => navigate('/news/manage')} disabled={saving}>
                            انصراف
                        </Button>
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={saving}
                            startIcon={
                                saving
                                    ? <CircularProgress size={18} color="inherit" />
                                    : <SaveIcon />
                            }
                        >
                            {saving ? 'در حال ذخیره…' : 'ذخیره'}
                        </Button>
                    </Box>
                </Box>
            </CardContent>
        </Card>
    );
}
