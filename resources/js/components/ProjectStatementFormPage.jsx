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
    Stack,
    TextField,
    Typography,
} from '@mui/material';
import {
    ArrowBack as ArrowBackIcon,
    Check as SaveIcon,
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

export default function ProjectStatementFormPage() {
    const { id, statementId } = useParams();
    const navigate = useNavigate();
    const isEdit = Boolean(statementId);
    const backTo = `/projects/${id}/statements`;

    const [project, setProject] = useState(null);
    const [statementNumber, setStatementNumber] = useState('');
    const [statementDate, setStatementDate] = useState('');
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [saveError, setSaveError] = useState('');
    const [saving, setSaving] = useState(false);

    const load = useCallback(async () => {
        setLoading(true);
        setLoadError('');

        try {
            const { data } = await axios.get(`/api/projects/${id}/statements`);

            setProject(data.project ?? null);

            if (isEdit) {
                const statement = (data.data ?? []).find(
                    (item) => String(item.id) === String(statementId),
                );

                if (!statement) {
                    setLoadError('صورت وضعیت مورد نظر یافت نشد.');
                } else {
                    setStatementNumber(statement.statement_number ?? '');
                    setStatementDate(statement.statement_date ?? '');
                }
            }
        } catch (err) {
            setLoadError(apiError(err, 'بارگذاری اطلاعات صورت وضعیت ناموفق بود.'));
        } finally {
            setLoading(false);
        }
    }, [id, isEdit, statementId]);

    useEffect(() => {
        load();
    }, [load]);

    const submit = async (event) => {
        event.preventDefault();

        setSaving(true);
        setSaveError('');

        const payload = {
            statement_number: statementNumber,
            statement_date: statementDate,
        };

        try {
            if (isEdit) {
                await axios.put(`/api/statements/${statementId}`, payload);
            } else {
                await axios.post(`/api/projects/${id}/statements`, payload);
            }

            navigate(backTo);
        } catch (err) {
            setSaveError(apiError(err, 'ذخیره صورت وضعیت ناموفق بود.'));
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

    return (
        <Card sx={{ overflow: 'visible' }}>
            <CardContent>
                <Stack direction="row" alignItems="center" spacing={1} sx={{ mb: 1 }}>
                    <IconButton onClick={() => navigate(backTo)} aria-label="بازگشت">
                        <ArrowBackIcon />
                    </IconButton>
                    <Box sx={{ minWidth: 0 }}>
                        <Typography variant="h6">
                            {isEdit ? 'ویرایش صورت وضعیت' : 'صورت وضعیت جدید'}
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
                </Stack>

                {project && (
                    <Stack direction="row" spacing={2} flexWrap="wrap" useFlexGap sx={{ mb: 2 }}>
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
                    <Alert severity="error" sx={{ mt: 2 }}>
                        {loadError}
                    </Alert>
                )}

                {!loadError && (
                    <Box component="form" onSubmit={submit} sx={{ maxWidth: 420, mt: 2 }}>
                        <Stack spacing={2}>
                            {saveError && <Alert severity="error">{saveError}</Alert>}
                            <TextField
                                label="شماره صورت وضعیت"
                                fullWidth
                                required
                                value={statementNumber}
                                onChange={(event) => setStatementNumber(event.target.value)}
                                slotProps={{ htmlInput: { dir: 'ltr' } }}
                            />
                            <JalaliDatePicker
                                label="تاریخ صورت وضعیت"
                                value={statementDate}
                                onChange={setStatementDate}
                            />
                            <Stack direction="row" spacing={1} justifyContent="flex-end">
                                <Button onClick={() => navigate(backTo)} disabled={saving}>
                                    انصراف
                                </Button>
                                <Button
                                    type="submit"
                                    variant="contained"
                                    color="success"
                                    startIcon={<SaveIcon />}
                                    disabled={saving}
                                >
                                    {saving ? <CircularProgress size={20} /> : 'ذخیره'}
                                </Button>
                            </Stack>
                        </Stack>
                    </Box>
                )}
            </CardContent>
        </Card>
    );
}
