import {
    Box,
    Button,
    Card,
    Chip,
    Typography,
} from '@mui/material';
import {
    ArrowBack as ArrowBackIcon,
    Campaign as CampaignIcon,
} from '@mui/icons-material';
import { useNavigate } from 'react-router-dom';

/**
 * ردیف افقی اخبار بالای نمودارهای آمار بازدید در صفحهٔ اول.
 * هر کارت شامل تصویر، عنوان و توضیح کوتاه است و با کلیک به صفحهٔ خبر می‌رود.
 */
export default function NewsStrip({ news = [] }) {
    const navigate = useNavigate();

    if (!news.length) {
        return null;
    }

    return (
        <Box sx={{ px: { xs: 2, sm: 3 }, mt: 4, mb: 2 }}>
            <Box
                sx={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    flexWrap: 'wrap',
                    gap: 1.5,
                    mb: 2,
                }}
            >
                <Box sx={{ display: 'flex', alignItems: 'center', gap: 1.25 }}>
                    <Box
                        sx={{
                            width: 4,
                            height: 24,
                            borderRadius: 2,
                            bgcolor: '#1d4ed8',
                        }}
                    />
                    <Typography variant="h6" fontWeight={700} sx={{ color: '#0a1128', fontSize: '1.15rem' }}>
                        آخرین اخبار
                    </Typography>
                    <Chip
                        icon={<CampaignIcon sx={{ fontSize: '15px !important' }} />}
                        label="اخبار و اطلاعیه‌ها"
                        size="small"
                        sx={{
                            bgcolor: 'rgba(37, 99, 235, 0.08)',
                            color: '#1d4ed8',
                            fontWeight: 600,
                            fontSize: '0.74rem',
                            height: 24,
                        }}
                    />
                </Box>

                <Button
                    variant="outlined"
                    size="small"
                    startIcon={<ArrowBackIcon sx={{ transform: 'scaleX(-1)' }} />}
                    onClick={() => navigate('/news')}
                    sx={{ fontWeight: 600, textTransform: 'none' }}
                >
                    مشاهده همه اخبار
                </Button>
            </Box>

            <Box
                sx={{
                    display: 'flex',
                    overflowX: 'auto',
                    pb: 1.5,
                    scrollSnapType: 'x mandatory',
                    '&::-webkit-scrollbar': { height: 8 },
                    '&::-webkit-scrollbar-thumb': { bgcolor: 'rgba(148, 163, 184, 0.6)', borderRadius: 4 },
                }}
            >
                {news.map((item) => (
                    <Box
                        key={item.id}
                        sx={{
                            // هر خبر یک‌چهارم عرض ردیف؛ اگر بیشتر از چهار خبر باشد با اسکرول افقی دیده می‌شوند.
                            flexBasis: { xs: '80%', sm: '46%', md: '25%' },
                            flexGrow: 0,
                            flexShrink: 0,
                            boxSizing: 'border-box',
                            px: 1,
                            scrollSnapAlign: 'start',
                        }}
                    >
                        <Card
                            onClick={() => navigate(`/news/${item.id}`)}
                            sx={{
                                height: '100%',
                                display: 'flex',
                                flexDirection: 'column',
                                border: '1px solid',
                                borderColor: 'divider',
                                borderRadius: 2,
                                overflow: 'hidden',
                                textAlign: 'right',
                                p: 0,
                                cursor: 'pointer',
                                bgcolor: '#ffffff',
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

                            <Box sx={{ p: 1.5, display: 'flex', flexDirection: 'column', flexGrow: 1 }}>
                                <Typography
                                    variant="subtitle2"
                                    fontWeight={700}
                                    sx={{
                                        color: '#0f172a',
                                        display: '-webkit-box',
                                        WebkitLineClamp: 2,
                                        WebkitBoxOrient: 'vertical',
                                        overflow: 'hidden',
                                        minHeight: '2.6em',
                                        lineHeight: 1.3,
                                    }}
                                >
                                    {item.title}
                                </Typography>
                                {item.short_description && (
                                    <Typography
                                        variant="caption"
                                        sx={{
                                            mt: 0.5,
                                            color: '#64748b',
                                            display: '-webkit-box',
                                            WebkitLineClamp: 2,
                                            WebkitBoxOrient: 'vertical',
                                            overflow: 'hidden',
                                            lineHeight: 1.5,
                                        }}
                                    >
                                        {item.short_description}
                                    </Typography>
                                )}
                            </Box>
                        </Card>
                    </Box>
                ))}
            </Box>
        </Box>
    );
}
