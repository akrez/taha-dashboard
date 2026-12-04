import { useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Autocomplete,
    Box,
    Button,
    CircularProgress,
    Dialog,
    DialogActions,
    DialogContent,
    DialogTitle,
    IconButton,
    InputAdornment,
    Stack,
    TextField,
    Typography,
} from '@mui/material';
import {
    Close as CloseIcon,
    LockReset as LockResetIcon,
    Visibility,
    VisibilityOff,
} from '@mui/icons-material';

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

function PasswordField({ label, value, onChange, show, onToggle, autoComplete, autoFocus }) {
    return (
        <TextField
            label={label}
            type={show ? 'text' : 'password'}
            value={value}
            onChange={onChange}
            fullWidth
            autoComplete={autoComplete}
            autoFocus={autoFocus}
            slotProps={{
                htmlInput: { dir: 'ltr', style: { textAlign: 'left' } },
                input: {
                    endAdornment: (
                        <InputAdornment position="end">
                            <IconButton
                                aria-label="تغییر نمایش رمز عبور"
                                onClick={onToggle}
                                edge="end"
                                size="small"
                            >
                                {show ? <VisibilityOff fontSize="small" /> : <Visibility fontSize="small" />}
                            </IconButton>
                        </InputAdornment>
                    ),
                },
            }}
        />
    );
}

export default function ChangePasswordDialog({ open, onClose, superAdmin = false }) {
    const [selectedUser, setSelectedUser] = useState(null);
    const [userOptions, setUserOptions] = useState([]);
    const [userSearch, setUserSearch] = useState('');
    const [userLoading, setUserLoading] = useState(false);

    const [currentPassword, setCurrentPassword] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [showPasswords, setShowPasswords] = useState(false);

    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');
    const [saving, setSaving] = useState(false);

    const reset = () => {
        setSelectedUser(null);
        setUserOptions([]);
        setUserSearch('');
        setCurrentPassword('');
        setPassword('');
        setPasswordConfirmation('');
        setShowPasswords(false);
        setError('');
        setSuccess('');
        setSaving(false);
    };

    const handleClose = () => {
        if (saving) {
            return;
        }

        reset();
        onClose();
    };

    // جستجوی کاربران فقط برای سوپرادمین
    useEffect(() => {
        if (!open || !superAdmin) {
            return undefined;
        }

        let cancelled = false;

        const timer = setTimeout(async () => {
            setUserLoading(true);

            try {
                const { data } = await axios.get('/api/roles/users', {
                    params: { search: userSearch },
                });

                if (!cancelled) {
                    setUserOptions(data.data ?? []);
                }
            } catch {
                if (!cancelled) {
                    setUserOptions([]);
                }
            } finally {
                if (!cancelled) {
                    setUserLoading(false);
                }
            }
        }, 300);

        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [open, superAdmin, userSearch]);

    const handleSubmit = async (event) => {
        event.preventDefault();
        setError('');
        setSuccess('');

        if (superAdmin && !selectedUser) {
            setError('ابتدا کاربر موردنظر را انتخاب کنید.');

            return;
        }

        if (password !== passwordConfirmation) {
            setError('تکرار رمز عبور جدید مطابقت ندارد.');

            return;
        }

        setSaving(true);

        try {
            if (superAdmin) {
                await axios.put(`/api/users/${selectedUser.id}/password`, {
                    password,
                    password_confirmation: passwordConfirmation,
                });
            } else {
                await axios.put('/api/profile/password', {
                    current_password: currentPassword,
                    password,
                    password_confirmation: passwordConfirmation,
                });
            }

            setSuccess('رمز عبور با موفقیت تغییر کرد.');
            setCurrentPassword('');
            setPassword('');
            setPasswordConfirmation('');
        } catch (err) {
            setError(apiError(err, 'تغییر رمز عبور ناموفق بود.'));
        } finally {
            setSaving(false);
        }
    };

    return (
        <Dialog
            open={open}
            onClose={handleClose}
            maxWidth="xs"
            fullWidth
            slotProps={{ paper: { sx: { borderRadius: 3 } } }}
        >
            <DialogTitle
                sx={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 1,
                    background: 'linear-gradient(135deg, #050814 0%, #0c162f 50%, #0d1935 100%)',
                    color: '#ffffff',
                }}
            >
                <LockResetIcon />
                <Typography variant="h6" fontWeight={700} sx={{ flexGrow: 1, fontSize: '1.05rem' }}>
                    تغییر رمز عبور
                </Typography>
                <IconButton
                    aria-label="بستن"
                    onClick={handleClose}
                    sx={{ color: 'rgba(255, 255, 255, 0.7)' }}
                >
                    <CloseIcon fontSize="small" />
                </IconButton>
            </DialogTitle>

            <Box component="form" onSubmit={handleSubmit} noValidate>
                <DialogContent sx={{ p: 3 }}>
                    <Stack spacing={2.25}>
                        {error && <Alert severity="error">{error}</Alert>}
                        {success && <Alert severity="success">{success}</Alert>}

                        {superAdmin && (
                            <Autocomplete
                                options={userOptions}
                                value={selectedUser}
                                onChange={(event, value) => setSelectedUser(value)}
                                onInputChange={(event, value, reason) => {
                                    if (reason === 'input') {
                                        setUserSearch(value);
                                    }
                                }}
                                getOptionLabel={(option) => option.name}
                                isOptionEqualToValue={(option, value) => option.id === value.id}
                                filterOptions={(options) => options}
                                loading={userLoading}
                                noOptionsText="کاربری یافت نشد"
                                renderInput={(params) => (
                                    <TextField
                                        {...params}
                                        label="کاربر"
                                        placeholder="جستجوی نام یا کد ملی"
                                    />
                                )}
                            />
                        )}

                        {!superAdmin && (
                            <PasswordField
                                label="رمز عبور فعلی"
                                value={currentPassword}
                                onChange={(event) => setCurrentPassword(event.target.value)}
                                show={showPasswords}
                                onToggle={() => setShowPasswords((prev) => !prev)}
                                autoComplete="current-password"
                                autoFocus
                            />
                        )}

                        <PasswordField
                            label="رمز عبور جدید"
                            value={password}
                            onChange={(event) => setPassword(event.target.value)}
                            show={showPasswords}
                            onToggle={() => setShowPasswords((prev) => !prev)}
                            autoComplete="new-password"
                            autoFocus={superAdmin}
                        />

                        <PasswordField
                            label="تکرار رمز عبور جدید"
                            value={passwordConfirmation}
                            onChange={(event) => setPasswordConfirmation(event.target.value)}
                            show={showPasswords}
                            onToggle={() => setShowPasswords((prev) => !prev)}
                            autoComplete="new-password"
                        />
                    </Stack>
                </DialogContent>

                <DialogActions sx={{ px: 3, pb: 2.5 }}>
                    <Button onClick={handleClose} disabled={saving}>
                        بستن
                    </Button>
                    <Button
                        type="submit"
                        variant="contained"
                        disabled={saving}
                        startIcon={saving ? <CircularProgress size={18} color="inherit" /> : <LockResetIcon />}
                    >
                        {saving ? 'در حال ذخیره…' : 'تغییر رمز عبور'}
                    </Button>
                </DialogActions>
            </Box>
        </Dialog>
    );
}
