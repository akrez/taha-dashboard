import { useEffect, useState } from 'react';
import axios from 'axios';
import {
    Alert,
    Box,
    Button,
    Card,
    CircularProgress,
    Divider,
    Typography,
} from '@mui/material';
import {
    ArrowBack as ArrowBackIcon,
    Campaign as CampaignIcon,
    EventOutlined as DateIcon,
} from '@mui/icons-material';
import { useNavigate, useParams } from 'react-router-dom';

export default function NewsDetail() {
    const { id } = useParams();
    const navigate = useNavigate();
    const [item, setItem] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;

        setLoading(true);
        setError('');

        axios
            .get(`/api/news-feed/${id}`)
            .then((res) => {
                if (active) {
                    setItem(res.data.data ?? null);
                }
            })
            .catch((err) => {
                if (active) {
                    setError(err.response?.status === 404
                        ? 'این خبر یافت نشد یا هنوز منتشر نشده است.'
                        : 'بارگذاری خبر ناموفق بود.');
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
    }, [id]);

    if (loading) {
        return (
            <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
                <CircularProgress />
            </Box>
        );
    }

    return (
        <Card sx={{ p: { xs: 2, sm: 3 }, borderRadius: 2.5, maxWidth: 960, mx: 'auto' }}>
            <Button
                startIcon={<ArrowBackIcon sx={{ transform: 'scaleX(-1)' }} />}
                onClick={() => navigate('/news')}
                sx={{ mb: 2, fontWeight: 600, textTransform: 'none' }}
            >
                بازگشت به آرشیو اخبار
            </Button>

            {error && <Alert severity="error">{error}</Alert>}

            {item && (
                <>
                    {item.image_url && (
                        <Box
                            component="img"
                            src={item.image_url}
                            alt={item.title}
                            sx={{
                                display: 'block',
                                width: '100%',
                                maxHeight: 420,
                                objectFit: 'cover',
                                borderRadius: 2,
                                mb: 2.5,
                            }}
                        />
                    )}

                    <Typography variant="h5" fontWeight={800} sx={{ color: '#0a1128', lineHeight: 1.5 }}>
                        {item.title}
                    </Typography>

                    {item.publish_date_label && (
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 0.75, mt: 1.5, color: '#64748b' }}>
                            <DateIcon sx={{ fontSize: 18 }} />
                            <Typography variant="body2">{item.publish_date_label}</Typography>
                        </Box>
                    )}

                    {item.short_description && (
                        <Typography
                            variant="subtitle1"
                            sx={{ mt: 2, color: '#475569', fontWeight: 600, lineHeight: 1.9 }}
                        >
                            {item.short_description}
                        </Typography>
                    )}

                    <Divider sx={{ my: 2.5 }} />

                    {item.description ? (
                        <Typography
                            variant="body1"
                            sx={{ color: '#334155', lineHeight: 2.1, whiteSpace: 'pre-line' }}
                        >
                            {item.description}
                        </Typography>
                    ) : (
                        <Box sx={{ textAlign: 'center', py: 4, color: 'text.secondary' }}>
                            <CampaignIcon sx={{ fontSize: 40, opacity: 0.35 }} />
                            <Typography variant="body2" sx={{ mt: 1 }}>
                                توضیحات این خبر ثبت نشده است.
                            </Typography>
                        </Box>
                    )}
                </>
            )}
        </Card>
    );
}
