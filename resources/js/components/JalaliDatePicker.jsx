import DatePicker from 'react-multi-date-picker';
import TimePicker from 'react-multi-date-picker/plugins/time_picker';
import persian from 'react-date-object/calendars/persian';
import persian_fa from 'react-date-object/locales/persian_fa';
import {
    Box,
    IconButton,
    InputAdornment,
    TextField as MuiTextField,
} from '@mui/material';
import { Clear as ClearIcon } from '@mui/icons-material';
import { toEnglishDigits } from '../jalali';

export default function JalaliDatePicker({ label, value, onChange, size = 'small', withTime = false }) {
    const format = withTime ? 'YYYY-MM-DD HH:mm' : 'YYYY-MM-DD';
    const placeholder = withTime ? '1403-05-21 14:30' : '1403-05-21';

    return (
        // ریشهٔ DatePicker یک `inline-block` است و به‌اندازهٔ سلول گرید کشیده نمی‌شود؛
        // مجبورش می‌کنیم عرض سلول را کامل پر کند تا فاصلهٔ خالی کنار فیلد نماند.
        <Box
            sx={{
                width: '100%',
                '& .rmdp-container': {
                    display: 'block !important',
                    width: '100% !important',
                },
            }}
        >
            <DatePicker
                value={value || ''}
                onChange={(date) => onChange(date ? toEnglishDigits(date.format(format)) : '')}
                calendar={persian}
                locale={persian_fa}
                format={format}
                plugins={withTime ? [<TimePicker key="time" position="bottom" />] : []}
                calendarPosition="bottom-right"
                editable={false}
                portal
                render={(formattedValue, openCalendar) => (
                    <MuiTextField
                        size={size}
                        fullWidth
                        label={label}
                        value={formattedValue}
                        onClick={openCalendar}
                        placeholder={placeholder}
                        slotProps={{
                            htmlInput: { readOnly: true, dir: 'ltr' },
                            input: {
                                // فیلد قابل ویرایش نیست؛ این دکمه امکان خالی‌کردن مقدار انتخاب‌شده را می‌دهد.
                                endAdornment: value ? (
                                    <InputAdornment position="end">
                                        <IconButton
                                            size="small"
                                            edge="end"
                                            aria-label="پاک کردن تاریخ"
                                            onMouseDown={(event) => event.preventDefault()}
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                onChange('');
                                            }}
                                        >
                                            <ClearIcon fontSize="small" />
                                        </IconButton>
                                    </InputAdornment>
                                ) : null,
                            },
                        }}
                    />
                )}
            />
        </Box>
    );
}
