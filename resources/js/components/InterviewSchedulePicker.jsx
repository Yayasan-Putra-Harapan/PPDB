import { useEffect, useState } from 'react';
import { Calendar, Clock } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select } from '@/components/ui/select';

const QUICK_TIMES = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00'];
const HOURS = Array.from({ length: 12 }, (_, idx) => String(idx + 7).padStart(2, '0')); // 07..18
const MINUTES = ['00', '15', '30', '45'];

function formatDateOffset(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);
    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

function formatIndonesianDate(dateStr) {
    if (!dateStr) return '';
    const parsed = new Date(`${dateStr}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) return '';
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(parsed);
}

function splitDateTime(value) {
    if (!value || typeof value !== 'string') {
        return { date: '', hour: '09', minute: '00' };
    }
    const match = value.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})/);
    if (!match) {
        return { date: '', hour: '09', minute: '00' };
    }
    return { date: match[1], hour: match[2], minute: match[3] };
}

export function InterviewSchedulePicker({ value, onChange, error }) {
    const initial = splitDateTime(value);
    const [date, setDate] = useState(initial.date);
    const [hour, setHour] = useState(initial.hour);
    const [minute, setMinute] = useState(initial.minute);

    useEffect(() => {
        if (!value) {
            setDate('');
            setHour('09');
            setMinute('00');
        }
    }, [value]);

    const emitChange = (nextDate, nextHour, nextMinute) => {
        if (!nextDate) {
            onChange('');
            return;
        }
        onChange(`${nextDate} ${nextHour}:${nextMinute}:00`);
    };

    const handleDateChange = (nextDate) => {
        setDate(nextDate);
        emitChange(nextDate, hour, minute);
    };

    const handleTimePreset = (timeStr) => {
        const [h, m] = timeStr.split(':');
        setHour(h);
        setMinute(m);
        const activeDate = date || formatDateOffset(1);
        if (!date) {
            setDate(activeDate);
        }
        emitChange(activeDate, h, m);
    };

    const handleHourChange = (nextHour) => {
        setHour(nextHour);
        emitChange(date, nextHour, minute);
    };

    const handleMinuteChange = (nextMinute) => {
        setMinute(nextMinute);
        emitChange(date, hour, nextMinute);
    };

    const currentTime = `${hour}:${minute}`;
    const readableDate = formatIndonesianDate(date);

    return (
        <div className="space-y-4">
            {/* Pilihan Tanggal */}
            <div className="space-y-2">
                <Label htmlFor="interview_date" className="flex items-center gap-1.5">
                    <Calendar className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                    Tanggal Wawancara *
                </Label>

                <div className="flex flex-wrap gap-1.5">
                    {[
                        { label: 'Besok', offset: 1 },
                        { label: 'Lusa', offset: 2 },
                        { label: '3 Hari Lagi', offset: 3 },
                    ].map((preset) => {
                        const target = formatDateOffset(preset.offset);
                        const active = date === target;
                        return (
                            <button
                                key={preset.label}
                                type="button"
                                onClick={() => handleDateChange(target)}
                                className={`rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer ${
                                    active
                                        ? 'border-sky-600 bg-sky-50 text-sky-800 dark:border-sky-500 dark:bg-sky-950/70 dark:text-sky-200'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300 dark:hover:bg-slate-800'
                                }`}
                            >
                                {preset.label}
                            </button>
                        );
                    })}
                </div>

                <Input
                    id="interview_date"
                    type="date"
                    value={date}
                    onChange={(e) => handleDateChange(e.target.value)}
                    required
                />

                {readableDate && (
                    <p className="text-xs font-medium text-sky-700 dark:text-sky-400">
                        Terpilih: {readableDate}
                    </p>
                )}
            </div>

            {/* Pilihan Jam */}
            <div className="space-y-2">
                <Label className="flex items-center gap-1.5">
                    <Clock className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                    Jam Wawancara (WIB) *
                </Label>

                <div className="grid grid-cols-4 gap-1.5">
                    {QUICK_TIMES.map((timeStr) => {
                        const active = currentTime === timeStr;
                        return (
                            <button
                                key={timeStr}
                                type="button"
                                onClick={() => handleTimePreset(timeStr)}
                                className={`rounded-lg border py-1.5 text-xs font-semibold transition-colors cursor-pointer ${
                                    active
                                        ? 'border-sky-600 bg-sky-600 text-white dark:border-sky-500 dark:bg-sky-500'
                                        : 'border-slate-200 bg-white text-slate-700 hover:border-sky-400 hover:bg-sky-50/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-sky-600'
                                }`}
                            >
                                {timeStr}
                            </button>
                        );
                    })}
                </div>

                <div className="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <span className="mb-1 block text-[11px] text-slate-500 dark:text-slate-400">Jam</span>
                        <Select value={hour} onChange={(e) => handleHourChange(e.target.value)}>
                            {HOURS.map((h) => (
                                <option key={h} value={h}>{h}:00</option>
                            ))}
                        </Select>
                    </div>
                    <div>
                        <span className="mb-1 block text-[11px] text-slate-500 dark:text-slate-400">Menit</span>
                        <Select value={minute} onChange={(e) => handleMinuteChange(e.target.value)}>
                            {MINUTES.map((m) => (
                                <option key={m} value={m}>:{m}</option>
                            ))}
                        </Select>
                    </div>
                </div>
            </div>

            {error && <p className="text-xs text-rose-600">{error}</p>}
        </div>
    );
}
