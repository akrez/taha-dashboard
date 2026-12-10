import { Chip, Stack, Box } from '@mui/material';

/**
 * اولین پیام خطای معتبر را از پاسخ API استخراج می‌کند.
 */
export function apiError(error, fallback = 'خطایی رخ داد.') {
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

/**
 * مبلغ عددی را با ارقام فارسی و جداکننده هزاران نمایش می‌دهد.
 */
export function formatMoney(value) {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return Number(value).toLocaleString('fa-IR');
}

/**
 * جمع قیمت ارسالی و تاییدی ردیف‌های یک صورت وضعیت را محاسبه می‌کند.
 */
export function statementTotals(statement) {
    return (statement?.items ?? []).reduce(
        (totals, item) => ({
            submitted: totals.submitted + (Number(item.submitted_price) || 0),
            approved: totals.approved + (Number(item.approved_price) || 0),
        }),
        { submitted: 0, approved: 0 },
    );
}

const chipSx = {
    '& .MuiChip-label': {
        fontSize: '0.9375rem',
        fontWeight: 500,
    },
};

/**
 * چیپ‌های مشخصات پروژه (و در صورت نیاز تاریخ صورت وضعیت) در بالای صفحات صورت وضعیت.
 */
export function StatementProjectChips({ project, statementDate = null, sx }) {
    if (!project && !statementDate) {
        return null;
    }

    return (
        <Stack direction="row" spacing={2} flexWrap="wrap" useFlexGap sx={{ mb: 3, ...sx }}>
            {project && (
                <>
                    <Chip
                        color="secondary"
                        variant="outlined"
                        label={`کد سپهر: ${project.internal_code || '—'}`}
                        sx={chipSx}
                    />
                    <Chip
                        color="secondary"
                        variant="outlined"
                        label={`نام پروژه: ${project.project_name || '—'}`}
                        sx={chipSx}
                    />
                    <Chip
                        color="secondary"
                        variant="outlined"
                        label={`نوع گروه: ${project.project_group_trans || project.project_group || '—'}`}
                        sx={chipSx}
                    />
                </>
            )}
            {statementDate && (
                <Chip
                    color="primary"
                    variant="outlined"
                    label={(
                        <Box component="span" sx={{ display: 'inline-flex', alignItems: 'center', gap: 0.5 }}>
                            <span>تاریخ صورت وضعیت:</span>
                            <Box component="span" dir="ltr" sx={{ unicodeBidi: 'isolate' }}>
                                {statementDate}
                            </Box>
                        </Box>
                    )}
                    sx={chipSx}
                />
            )}
        </Stack>
    );
}
