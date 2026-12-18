import { useEffect, useRef, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    AppBar,
    Avatar,
    Box,
    Button,
    CircularProgress,
    CssBaseline,
    Dialog,
    DialogActions,
    DialogContent,
    DialogContentText,
    DialogTitle,
    Divider,
    IconButton,
    ListItemIcon,
    ListItemText,
    Menu,
    MenuItem,
    Toolbar,
    Tooltip,
    Typography,
} from '@mui/material';
import {
    AccountTree as ProjectsIcon,
    Build as MaintenanceIcon,
    Business as EmployerIcon,
    CheckCircle as MaintenanceSuccessIcon,
    Error as MaintenanceErrorIcon,
    Home as HomeIndexIcon,
    Link as LinkIcon,
    Login as LoginIcon,
    LockReset as LockResetIcon,
    LogoutOutlined,
    Newspaper as NewspaperIcon,
    Receipt as MyPayslipIcon,
    ReceiptLong as PayslipIcon,
    Security as RolesIcon,
    Slideshow as SlideshowIcon,
    People as UsersIcon,
    Visibility as VisibilityIcon,
} from '@mui/icons-material';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { alpha } from '@mui/material/styles';
import { can, getUser, hasRole, isAuthenticated, isSuperAdmin, logout } from '../auth';
import ChangePasswordDialog from './ChangePasswordDialog';
import Footer from './Footer';
import LoginModal from './LoginModal';

const navItems = [
    { key: 'dashboard', label: '', path: '/', icon: <HomeIndexIcon />, title: 'صفحه اصلی' },
    { key: 'visits', label: 'بازدیدها', path: '/visits', icon: <VisibilityIcon />, permission: 'VisitIndex' },
    { key: 'slides', label: 'اسلایدها', path: '/slides', icon: <SlideshowIcon />, permission: 'Slide' },
    { key: 'links', label: 'لینک‌ها', path: '/links', icon: <LinkIcon />, permission: 'Link' },
    { key: 'news', label: 'اخبار', path: '/news', icon: <NewspaperIcon /> },
    { key: 'employers', label: 'کارفرمایان', path: '/employers', icon: <EmployerIcon />, permission: 'Employer' },
    { key: 'projects', label: 'پروژه‌ها', path: '/projects', icon: <ProjectsIcon />, permission: 'Project' },
    { key: 'users', label: 'کاربران', path: '/users', icon: <UsersIcon />, permissions: ['UserManager', 'UserIndex'] },
    { key: 'payslips', label: 'فیش‌های حقوقی', path: '/payslips', icon: <PayslipIcon />, permission: 'Payslip' },
    { key: 'my-payslips', label: 'فیش حقوقی من', path: '/payslips/mine', icon: <MyPayslipIcon />, authOnly: true },
    { key: 'roles', label: 'نقش‌ها', path: '/roles', icon: <RolesIcon />, superAdmin: true },
];

const maintenanceStepLabels = {
    migrate: 'اجرای مهاجرت‌های پایگاه داده',
    seed_permissions: 'به‌روزرسانی دسترسی‌ها',
    optimize: 'بهینه‌سازی و پاک‌سازی کش',
};

export default function HomeIndex() {
    const location = useLocation();
    const navigate = useNavigate();
    const [user, setUser] = useState(() => getUser());
    const [menuAnchor, setMenuAnchor] = useState(null);
    const [loginModalOpen, setLoginModalOpen] = useState(() => {
        return new URLSearchParams(window.location.search).has('login');
    });
    const [homeData, setHomeData] = useState(null);
    const [homeLoading, setHomeLoading] = useState(true);
    const [maintenanceOpen, setMaintenanceOpen] = useState(false);
    const [maintenanceRunning, setMaintenanceRunning] = useState(false);
    const [maintenanceFeedback, setMaintenanceFeedback] = useState(null);
    const [passwordOpen, setPasswordOpen] = useState(false);
    const appBarRef = useRef(null);
    const [appBarHeight, setAppBarHeight] = useState(64);

    // Listen for auth-required events triggered by guards or expired sessions
    useEffect(() => {
        const handleAuthRequired = () => setLoginModalOpen(true);
        window.addEventListener('auth:login_required', handleAuthRequired);
        return () => window.removeEventListener('auth:login_required', handleAuthRequired);
    }, []);

    // ارتفاع واقعی هدر را اندازه می‌گیرد تا وقتی لینک‌ها به خط دوم می‌روند،
    // محتوای صفحه زیر هدر پنهان نشود.
    useEffect(() => {
        const element = appBarRef.current;

        if (!element || typeof ResizeObserver === 'undefined') {
            return undefined;
        }

        const observer = new ResizeObserver(() => {
            setAppBarHeight(element.offsetHeight);
        });

        observer.observe(element);

        return () => observer.disconnect();
    }, []);

    const handleLoginClose = () => {
        setLoginModalOpen(false);
        const url = new URL(window.location.href);
        if (url.searchParams.has('login')) {
            url.searchParams.delete('login');
            window.history.replaceState({}, '', url.pathname + (url.search ? url.search : '') + url.hash);
        }
    };

    const handleLoginSuccess = (newUser) => {
        setUser(newUser);
        setLoginModalOpen(false);

        const params = new URLSearchParams(window.location.search);
        const redirect = params.get('redirect');
        const url = new URL(window.location.href);
        url.searchParams.delete('login');
        url.searchParams.delete('redirect');
        window.history.replaceState({}, '', url.pathname + (url.search ? url.search : '') + url.hash);

        if (redirect && redirect.startsWith('/') && !redirect.startsWith('//')) {
            navigate(redirect);
        }
    };

    // The whole public home payload (date, visit stats and visible slides) is
    // fetched once here and shared with the child route and the footer.
    useEffect(() => {
        axios
            .get('/api/')
            .then((res) => setHomeData(res.data))
            .catch(() => setHomeData(null))
            .finally(() => setHomeLoading(false));
    }, []);

    const today = homeData?.date ?? null;
    const visits = homeData?.visits ?? null;
    const slides = homeData?.slides ?? [];
    const news = homeData?.news ?? [];
    const links = homeData?.links ?? [];

    const handleMenuOpen = (event) => setMenuAnchor(event.currentTarget);
    const handleMenuClose = () => setMenuAnchor(null);
    const handleLogout = () => {
        handleMenuClose();
        logout();
    };

    const handleMaintenanceOpen = () => {
        setMaintenanceFeedback(null);
        setMaintenanceOpen(true);
    };

    const handleMaintenanceClose = () => {
        if (!maintenanceRunning) {
            setMaintenanceOpen(false);
        }
    };

    const handleMaintenanceRun = async () => {
        setMaintenanceRunning(true);
        setMaintenanceFeedback(null);

        try {
            const { data } = await axios.post('/api/maintenance');

            setMaintenanceFeedback({
                severity: 'success',
                message: data.message || 'عملیات نگهداری با موفقیت انجام شد.',
                results: data.results ?? {},
            });
        } catch (error) {
            const data = error.response?.data;

            setMaintenanceFeedback({
                severity: 'error',
                message: data?.message || 'اجرای عملیات نگهداری با خطا مواجه شد.',
                results: data?.results ?? {},
            });
        } finally {
            setMaintenanceRunning(false);
        }
    };

    const maintenanceEntries = Object.entries(maintenanceFeedback?.results ?? {});

    const fullName = [user?.first_name, user?.last_name].filter(Boolean).join(' ') || 'کاربر';
    const userRoleInfo = [user?.position?.name, user?.project?.project_name].filter(Boolean).join(' - ');

    const visibleNavItems = navItems.filter((item) => {
        if (item.authOnly && !isAuthenticated()) {
            return false;
        }

        if (item.superAdmin && !isSuperAdmin()) {
            return false;
        }

        if (item.role && !hasRole(item.role)) {
            return false;
        }

        if (item.permissions && !item.permissions.some((permission) => can(permission))) {
            return false;
        }

        return !item.permission || can(item.permission);
    });

    return (
        <Box>
            <CssBaseline />
            <AppBar
                position="fixed"
                ref={appBarRef}
            >
                <Toolbar sx={{ gap: { xs: 0.5, sm: 1 }, minHeight: { xs: 60, sm: 68 } }}>
                    <Box
                        sx={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: 1,
                            flexShrink: 0,
                        }}
                    >
                        {today && (
                            <Box
                                sx={{
                                    display: { xs: 'none', sm: 'flex' },
                                    flexDirection: 'column',
                                    textAlign: 'center',
                                }}
                            >
                                <Typography variant="subtitle1" fontWeight={700} lineHeight={1.3} sx={{ color: '#ffffff' }}>
                                    {today.jalali}
                                </Typography>
                                <Typography variant="caption" lineHeight={1.3} sx={{ color: 'rgba(255, 255, 255, 0.7)' }}>
                                    {today.gregorian}
                                </Typography>
                            </Box>
                        )}
                    </Box>

                    <Box
                        component="nav"
                        sx={{
                            flexGrow: 1,
                            minWidth: 0,
                            display: 'flex',
                            justifyContent: 'center',
                        }}
                    >
                        <Box
                            sx={{
                                display: 'flex',
                                flexWrap: 'wrap',
                                alignItems: 'center',
                                justifyContent: 'center',
                                gap: { xs: 0, sm: 0.25 },
                                width: '100%',
                                px: 0.5,
                                py: 0.5,
                            }}
                        >
                            {visibleNavItems.map((item) => (
                                <Tooltip key={item.key} title={item.title || item.label} arrow>
                                    <Button
                                        component={NavLink}
                                        to={item.path}
                                        end={item.path === '/'}
                                        color="inherit"
                                        startIcon={item.icon}
                                        sx={{
                                            minWidth: item.label ? { xs: 40, sm: 56 } : 40,
                                            px: item.label ? { xs: 0.75, sm: 1.25 } : 1,
                                            gap: item.label ? 0.75 : 0,
                                            flexShrink: 0,
                                            whiteSpace: 'nowrap',
                                            transition: 'all 0.2s ease',
                                            '&.active': {
                                                bgcolor: 'rgba(59, 130, 246, 0.22)',
                                                color: '#93c5fd',
                                                boxShadow: 'inset 0 -2px 0 #3b82f6',
                                            },
                                            '&:hover': {
                                                bgcolor: 'rgba(255, 255, 255, 0.1)',
                                            },
                                            '& .MuiButton-startIcon': {
                                                m: 0,
                                            },
                                        }}
                                    >
                                        {item.label ? (
                                            <Box
                                                component="span"
                                                sx={{ display: { xs: 'none', sm: 'inline' }, whiteSpace: 'nowrap' }}
                                            >
                                                {item.label}
                                            </Box>
                                        ) : null}
                                    </Button>
                                </Tooltip>
                            ))}
                            {isSuperAdmin() && (
                                <Tooltip title="نگهداری" arrow>
                                    <Button
                                        color="inherit"
                                        onClick={handleMaintenanceOpen}
                                        startIcon={<MaintenanceIcon />}
                                        sx={{
                                            minWidth: { xs: 40, sm: 56 },
                                            px: { xs: 0.75, sm: 1.25 },
                                            gap: 0.75,
                                            flexShrink: 0,
                                            whiteSpace: 'nowrap',
                                            transition: 'all 0.2s ease',
                                            '&:hover': {
                                                bgcolor: 'rgba(255, 255, 255, 0.1)',
                                            },
                                            '& .MuiButton-startIcon': {
                                                m: 0,
                                            },
                                        }}
                                    >
                                        <Box
                                            component="span"
                                            sx={{ display: { xs: 'none', sm: 'inline' }, whiteSpace: 'nowrap' }}
                                        >
                                            نگهداری
                                        </Box>
                                    </Button>
                                </Tooltip>
                            )}
                        </Box>
                    </Box>

                    <Box
                        sx={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: 1,
                            flexShrink: 0,
                            justifyContent: 'flex-end',
                        }}
                    >
                        {user ? (
                            <>
                                <Box
                                    sx={{
                                        display: { xs: 'none', xl: 'flex' },
                                        flexDirection: 'column',
                                        alignItems: 'center',
                                        textAlign: 'center',
                                        lineHeight: 1.2,
                                    }}
                                >
                                    <Typography variant="body2" fontWeight={600} lineHeight={1.2} sx={{ color: '#ffffff', textAlign: 'center' }}>
                                        {fullName}
                                    </Typography>
                                    {userRoleInfo && (
                                        <Typography
                                            variant="caption"
                                            sx={{
                                                color: '#93c5fd',
                                                fontSize: '0.73rem',
                                                lineHeight: 1.2,
                                                fontWeight: 500,
                                                textAlign: 'center',
                                            }}
                                        >
                                            {userRoleInfo}
                                        </Typography>
                                    )}
                                </Box>
                                <IconButton onClick={handleMenuOpen} size="small" sx={{ p: 0 }}>
                                    <Avatar sx={{ width: 34, height: 34, bgcolor: 'secondary.main', fontSize: '0.95rem', fontWeight: 600 }}>
                                        {fullName.charAt(0)}
                                    </Avatar>
                                </IconButton>
                                <Menu
                                    anchorEl={menuAnchor}
                                    open={Boolean(menuAnchor)}
                                    onClose={handleMenuClose}
                                >
                                    <MenuItem disabled sx={{ opacity: '1 !important', py: 1, justifyContent: 'center' }}>
                                        <Box sx={{ display: 'flex', flexDirection: 'column', gap: 0.3, width: '100%', textAlign: 'center', alignItems: 'center' }}>
                                            <Typography variant="subtitle2" fontWeight={700} color="text.primary" textAlign="center">
                                                {fullName}
                                            </Typography>
                                            {user?.position?.name && (
                                                <Typography variant="caption" color="text.secondary" textAlign="center">
                                                    {user.position.name}
                                                </Typography>
                                            )}
                                            {user?.project?.project_name && (
                                                <Typography variant="caption" color="text.secondary" textAlign="center">
                                                    {user.project.project_name}
                                                </Typography>
                                            )}
                                        </Box>
                                    </MenuItem>
                                    <Divider />
                                    <MenuItem
                                        onClick={() => {
                                            handleMenuClose();
                                            setPasswordOpen(true);
                                        }}
                                    >
                                        <ListItemIcon>
                                            <LockResetIcon fontSize="small" />
                                        </ListItemIcon>
                                        <ListItemText>تغییر رمز عبور</ListItemText>
                                    </MenuItem>
                                    <MenuItem onClick={handleLogout}>
                                        <ListItemIcon>
                                            <LogoutOutlined fontSize="small" />
                                        </ListItemIcon>
                                        <ListItemText>خروج</ListItemText>
                                    </MenuItem>
                                </Menu>
                            </>
                        ) : (
                            <Button
                                color="inherit"
                                onClick={() => setLoginModalOpen(true)}
                                startIcon={<LoginIcon />}
                                sx={{
                                    borderRadius: '6px',
                                    px: 1.5,
                                    py: 0.5,
                                    transition: 'all 0.2s ease',
                                    '&:hover': {
                                        bgcolor: 'rgba(59, 130, 246, 0.2)',
                                        color: '#93c5fd',
                                    },
                                }}
                            >
                                ورود
                            </Button>
                        )}
                    </Box>
                </Toolbar>
            </AppBar>

            <Box
                component="main"
                sx={{
                    flexGrow: 1,
                    minHeight: '100vh',
                    display: 'flex',
                    flexDirection: 'column',
                    width: '100%',
                }}
            >
                <Box sx={{ height: appBarHeight, flexShrink: 0 }} />
                <Box
                    sx={{
                        flexGrow: 1,
                        p: location.pathname === '/' ? 0 : { xs: 2, sm: 3 },
                    }}
                >
                    <Outlet context={{ visits, slides, news, links, loading: homeLoading }} />
                </Box>
                <Footer
                    visits={visits}
                    authenticated={Boolean(user)}
                    onOpenLogin={() => setLoginModalOpen(true)}
                />
            </Box>

            <LoginModal
                open={loginModalOpen}
                onClose={handleLoginClose}
                onSuccess={handleLoginSuccess}
            />

            <ChangePasswordDialog
                open={passwordOpen}
                onClose={() => setPasswordOpen(false)}
                superAdmin={isSuperAdmin()}
            />

            <Dialog
                open={maintenanceOpen}
                onClose={handleMaintenanceClose}
                maxWidth="sm"
                fullWidth
            >
                <DialogTitle>عملیات نگهداری و راه‌اندازی</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        با اجرای این عملیات، مهاجرت‌های پایگاه داده اجرا، دسترسی‌ها به‌روزرسانی و کش برنامه پاک‌سازی می‌شود. این کار ممکن است چند لحظه زمان ببرد.
                    </DialogContentText>

                    {maintenanceRunning && (
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.5, py: 2 }}>
                            <CircularProgress size={22} />
                            <Typography variant="body2">در حال اجرای عملیات...</Typography>
                        </Box>
                    )}

                    {maintenanceFeedback && (
                        <>
                            <Alert severity={maintenanceFeedback.severity} sx={{ mb: maintenanceEntries.length ? 2 : 0 }}>
                                {maintenanceFeedback.message}
                            </Alert>

                            {maintenanceEntries.length > 0 && (
                                <Box
                                    component="ul"
                                    sx={{
                                        listStyle: 'none',
                                        m: 0,
                                        p: 0,
                                        display: 'flex',
                                        flexDirection: 'column',
                                        gap: 1.5,
                                    }}
                                >
                                    {maintenanceEntries.map(([step, result]) => (
                                        <Box component="li" key={step}>
                                            <Box sx={{ display: 'flex', alignItems: 'flex-start', gap: 1 }}>
                                                {result?.success ? (
                                                    <MaintenanceSuccessIcon color="success" fontSize="small" sx={{ mt: 0.25 }} />
                                                ) : (
                                                    <MaintenanceErrorIcon color="error" fontSize="small" sx={{ mt: 0.25 }} />
                                                )}
                                                <Box sx={{ minWidth: 0 }}>
                                                    <Typography variant="body2" fontWeight={600}>
                                                        {maintenanceStepLabels[step] ?? step}
                                                    </Typography>
                                                    {result?.output && (
                                                        <Typography
                                                            component="pre"
                                                            variant="caption"
                                                            color="text.secondary"
                                                            sx={{
                                                                mt: 0.5,
                                                                mb: 0,
                                                                whiteSpace: 'pre-wrap',
                                                                wordBreak: 'break-word',
                                                                fontFamily: 'inherit',
                                                            }}
                                                        >
                                                            {result.output}
                                                        </Typography>
                                                    )}
                                                </Box>
                                            </Box>
                                        </Box>
                                    ))}
                                </Box>
                            )}
                        </>
                    )}
                </DialogContent>
                <DialogActions>
                    <Button onClick={handleMaintenanceClose} disabled={maintenanceRunning}>
                        {maintenanceFeedback ? 'بستن' : 'انصراف'}
                    </Button>
                    {maintenanceFeedback?.severity !== 'success' && (
                        <Button
                            variant="contained"
                            onClick={handleMaintenanceRun}
                            disabled={maintenanceRunning}
                        >
                            {maintenanceFeedback ? 'تلاش دوباره' : 'اجرا'}
                        </Button>
                    )}
                </DialogActions>
            </Dialog>
        </Box>
    );
}
