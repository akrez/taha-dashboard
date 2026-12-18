import { useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    Chip,
    CircularProgress,
    Typography,
} from '@mui/material';
import {
    Campaign as CampaignIcon,
    SettingsOutlined as ManageIcon,
} from '@mui/icons-material';
import { useNavigate } from 'react-router-dom';
import { can } from '../auth';

export default function NewsArchive() {
    const navigate = useNavigate();
    const [items, setItems] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const canManage = can('News');

    useEffect(() => {
        let active = true;

        axios
            .get('/api/news-feed')
            .then((res) => {
                if (active) {
                    setItems(res.data.data ?? []);
                }
            })
            .catch(() => {
                if (active) {
                    setError('بارگذاری اخبار ناموفق بود.');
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
    }, []);

    return (
        <Card sx={{ p: { xs: 2, sm: 3 }, borderRadius: 2.5 }}>
            <Box
                sx={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    flexWrap: 'wrap',
                    gap: 1.5,
                    mb: 3,
                }}
            >
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.25 }}>
                    <Box sx={{ width: 4, height: 24, borderRadius: 2, bgcolor: '#1d4ed8' }} />
                    <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128' }}>
                        آرشیو اخبار
                    </Typography>
                    <Chip label={`${Number(items.length).toLocaleString('fa-IR')} خبر`} size="small" color="primary" />
                </Box>
                {canManage && (
                    <Button
                        variant="outlined"
                        size="small"
                        startIcon={<ManageIcon />}
                        onClick={() => navigate('/news/manage')}
                        sx={{ fontWeight: 600, textTransform: 'none' }}
                    >
                        مدیریت اخبار
                    </Button>
                )}
            </Box>

            {error && (
                <Alert severity="error" sx={{ mb: 2 }}>
                    {error}
                </Alert>
            )}

            {loading ? (
                <Box sx={{ display: 'flex', justifyContent: 'center', py: 6 }}>
                    <CircularProgress />
                </Box>
            ) : items.length === 0 ? (
                <Box sx={{ textAlign: 'center', py: 6, color: 'text.secondary' }}>
                    <CampaignIcon sx={{ fontSize: 44, opacity: 0.4 }} />
                    <Typography variant="body2" sx={{ mt: 1 }}>
                        خبری برای نمایش وجود ندارد.
                    </Typography>
                </Box>
            ) : (
                <Box
                    sx={{
                        display: 'grid',
                        gap: 2.5,
                        gridTemplateColumns: {
                            xs: '1fr',
                            sm: 'repeat(2, minmax(0, 1fr))',
                            md: 'repeat(3, minmax(0, 1fr))',
                            lg: 'repeat(4, minmax(0, 1fr))',
                        },
                    }}
                >
                    {items.map((item) => (
                        <Card
                            key={item.id}
                            onClick={() => navigate(`/news/${item.id}`)}
                            sx={{
                                display: 'flex',
                                flexDirection: 'column',
                                overflow: 'hidden',
                                textAlign: 'right',
                                p: 0,
                                cursor: 'pointer',
                                bgcolor: '#ffffff',
                                font: 'inherit',
                                border: '1px solid',
                                borderColor: 'divider',
                                borderRadius: 2,
                                transition: 'transform 150ms ease, box-shadow 150ms ease',
                                '&:hover': {
                                    transform: 'translateY(-3px)',
                                    boxShadow: '0 8px 24px rgba(37, 99, 235, 0.15)',
                                },
                            }}
                        >
                            <Box
                                sx={{
                                    width: '100%',
                                    aspectRatio: '16 / 10',
                                    bgcolor: 'action.hover',
                                    backgroundImage: item.image_url ? `url(${item.image_url})` : 'none',
                                    backgroundSize: 'cover',
                                    backgroundPosition: 'center',
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                }}
                            >
                                {!item.image_url && <CampaignIcon color="disabled" />}
                            </Box>
                            <Box sx={{ p: 2, display: 'flex', flexDirection: 'column', flexGrow: 1 }}>
                                <Typography
                                    variant="subtitle1"
                                    fontWeight={700}
                                    sx={{
                                        color: '#0f172a',
                                        display: '-webkit-box',
                                        WebkitLineClamp: 2,
                                        WebkitBoxOrient: 'vertical',
                                        overflow: 'hidden',
                                        lineHeight: 1.35,
                                    }}
                                >
                                    {item.title}
                                </Typography>
                                {item.short_description && (
                                    <Typography
                                        variant="body2"
                                        sx={{
                                            mt: 1,
                                            color: '#64748b',
                                            display: '-webkit-box',
                                            WebkitLineClamp: 3,
                                            WebkitBoxOrient: 'vertical',
                                            overflow: 'hidden',
                                            lineHeight: 1.7,
                                        }}
                                    >
                                        {item.short_description}
                                    </Typography>
                                )}
                                {item.publish_date_label && (
                                    <Typography variant="caption" sx={{ mt: 'auto', pt: 1.5, color: '#94a3b8' }}>
                                        {item.publish_date_label}
                                    </Typography>
                                )}
                            </Box>
                        </Card>
                    ))}
                </Box>
            )}
        </Card>
    );
}
