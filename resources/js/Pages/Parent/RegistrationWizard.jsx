import { useMemo, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    ArrowLeft,
    ArrowRight,
    Award,
    Building2,
    CheckCircle2,
    FileUp,
    GraduationCap,
    Home,
    SearchCheck,
    Sun,
    UserCheck,
    UserPlus,
    Users,
} from 'lucide-react';

const EDUCATION_OPTIONS = ['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3', 'Lainnya'];

const INCOME_OPTIONS = [
    'Tidak Berpenghasilan',
    '< Rp 1.500.000',
    'Rp 1.500.000 - Rp 3.000.000',
    'Rp 3.000.000 - Rp 5.000.000',
    'Rp 5.000.000 - Rp 10.000.000',
    '> Rp 10.000.000',
];

const INFO_SOURCE_OPTIONS = [
    'Media Sosial',
    'Website',
    'Kerabat/Teman',
    'Spanduk/Brosur',
    'Alumni',
    'Lainnya',
];

function FieldError({ message }) {
    if (!message) return null;
    return <p className="mt-1 text-xs text-rose-600">{message}</p>;
}

function BooleanRadio({ name, label, description, value, onChange, error }) {
    return (
        <div className="rounded-xl border border-slate-200 bg-slate-50/60 dark:border-slate-800 dark:bg-slate-950/60 p-4 transition-colors">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                <div className="space-y-0.5">
                    <Label className="text-sm font-semibold text-slate-800 dark:text-slate-200">{label}</Label>
                    {description && (
                        <p className="text-xs text-slate-500 dark:text-slate-400">{description}</p>
                    )}
                </div>
                <div className="grid grid-cols-2 gap-3 sm:w-56 shrink-0">
                    {[
                        { label: 'Ya', val: true },
                        { label: 'Tidak', val: false },
                    ].map((opt) => (
                        <label
                            key={String(opt.val)}
                            className={`flex items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-medium cursor-pointer transition-all ${
                                value === opt.val
                                    ? 'border-sky-600 bg-sky-50 text-sky-900 ring-2 ring-sky-500/20 dark:border-sky-500 dark:bg-sky-950/70 dark:text-sky-100'
                                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800'
                            }`}
                        >
                            <input
                                type="radio"
                                name={name}
                                checked={value === opt.val}
                                onChange={() => onChange(opt.val)}
                                className="sr-only"
                            />
                            {opt.label}
                        </label>
                    ))}
                </div>
            </div>
            <FieldError message={error} />
        </div>
    );
}

export default function RegistrationWizard({ units, activeAcademicYear, achievementLevels }) {
    const { errors: serverErrors } = usePage().props;

    const defaultAchievementId = useMemo(() => {
        const none = achievementLevels.find((l) => l.rating_scale === 0);
        return none ? String(none.id) : String(achievementLevels[0]?.id ?? '');
    }, [achievementLevels]);

    // Step tracker:
    // 1: Pilih Jenjang Tujuan
    // 2: Pilih Status Siswa (siswa_baru | alumni)
    // 3: Form (untuk siswa_baru punya subStep 1=A, 2=B, 3=C; untuk alumni form verifikasi)
    const [step, setStep] = useState(1);
    const [subStep, setSubStep] = useState(1);
    const [localError, setLocalError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    // Langkah 1 & 2 state
    const [selectedBaseUnitId, setSelectedBaseUnitId] = useState('');
    const [targetUnitId, setTargetUnitId] = useState('');
    const [isBoarding, setIsBoarding] = useState(false);
    const [programPickerOpen, setProgramPickerOpen] = useState(false);
    const [registrationType, setRegistrationType] = useState(''); // 'siswa_baru' | 'alumni'

    // Siswa Baru state
    const [specialNeedsType, setSpecialNeedsType] = useState('Tidak');
    const [specialNeedsDetail, setSpecialNeedsDetail] = useState('');
    const [certificateFile, setCertificateFile] = useState(null);
    const [siswaBaru, setSiswaBaru] = useState({
        full_name: '',
        birth_place: '',
        birth_date: '',
        gender: 'Laki-laki',
        previous_school: '',
        address: '',
        child_order: '1',
        student_phone: '',
        is_kps_pkh_recipient: false,
        is_kip_kpb_recipient: false,
        is_pip_eligible: false,

        father_name: '',
        father_education: 'S1',
        father_occupation: '',
        father_income: INCOME_OPTIONS[2],
        father_phone: '',
        mother_name: '',
        mother_education: 'S1',
        mother_occupation: '',
        mother_income: INCOME_OPTIONS[0],
        mother_phone: '',
        information_source: INFO_SOURCE_OPTIONS[0],

        academic_score: '',
        achievement_level_id: defaultAchievementId,
    });

    // Alumni state
    const [alumniForm, setAlumniForm] = useState({
        mdm_origin_unit_id: '',
        nis: '',
        birth_date: '',
    });
    const [verifyingAlumni, setVerifyingAlumni] = useState(false);
    const [verifiedAlumni, setVerifiedAlumni] = useState(null);
    const [alumniError, setAlumniError] = useState('');

    const primaryUnits = useMemo(() => {
        const order = { TPA: 1, PG: 2, TK: 3, SD: 4, SMP: 5, SMA: 6 };
        return units
            .filter((u) => {
                const jenjang = String(u.jenjang || '').toUpperCase();
                return !jenjang.endsWith('_BOARDING');
            })
            .sort((a, b) => {
                const rankA = order[String(a.jenjang || '').toUpperCase()] ?? 99;
                const rankB = order[String(b.jenjang || '').toUpperCase()] ?? 99;
                return rankA - rankB;
            });
    }, [units]);

    const selectedBaseUnit = useMemo(
        () => primaryUnits.find((u) => String(u.id) === String(selectedBaseUnitId)) ?? null,
        [primaryUnits, selectedBaseUnitId]
    );

    const selectedUnit = useMemo(
        () => units.find((u) => String(u.id) === String(targetUnitId)) ?? selectedBaseUnit,
        [units, targetUnitId, selectedBaseUnit]
    );

    const boardingVariantUnit = useMemo(() => {
        if (!selectedBaseUnit) return null;
        const baseJenjang = String(selectedBaseUnit.jenjang || '').toUpperCase();
        return units.find((u) => String(u.jenjang || '').toUpperCase() === `${baseJenjang}_BOARDING`) ?? null;
    }, [units, selectedBaseUnit]);

    const canSelectBoarding = useMemo(() => {
        if (!selectedBaseUnit) return false;
        const jenjang = String(selectedBaseUnit.jenjang || '').toUpperCase();
        return jenjang === 'SMP' || jenjang === 'SMA' || Boolean(selectedBaseUnit.supports_boarding) || Boolean(boardingVariantUnit);
    }, [selectedBaseUnit, boardingVariantUnit]);

    const selectedAchievement = useMemo(
        () => achievementLevels.find((l) => String(l.id) === String(siswaBaru.achievement_level_id)) ?? null,
        [achievementLevels, siswaBaru.achievement_level_id]
    );

    const requiresCertificate = (selectedAchievement?.rating_scale ?? 0) > 0;

    const updateSiswaBaru = (field, value) => {
        setSiswaBaru((prev) => ({ ...prev, [field]: value }));
    };

    const handleNextFromStep1 = () => {
        if (!selectedUnit) {
            setLocalError('Silakan pilih jenjang / unit tujuan terlebih dahulu.');
            return;
        }
        setLocalError('');
        setStep(2);
    };

    const handleSelectRegistrationType = (type) => {
        setRegistrationType(type);
        setLocalError('');
        setSubStep(1);
        setStep(3);
    };

    const validateSubStep = (targetSubStep) => {
        if (targetSubStep === 1) {
            const required = [
                ['full_name', 'Nama sesuai Akta'],
                ['birth_place', 'Tempat Lahir'],
                ['birth_date', 'Tanggal Lahir'],
                ['previous_school', 'Asal Sekolah'],
                ['address', 'Alamat Tempat Tinggal'],
                ['child_order', 'Anak Keberapa'],
            ];
            for (const [key, label] of required) {
                if (!String(siswaBaru[key] ?? '').trim()) {
                    setLocalError(`Field "${label}" wajib diisi.`);
                    return false;
                }
            }
            if (specialNeedsType === 'Ya' && !specialNeedsDetail.trim()) {
                setLocalError('Silakan tuliskan keterangan kebutuhan khusus siswa.');
                return false;
            }
        }

        setLocalError('');
        return true;
    };

    const handleSubmitSiswaBaru = (e) => {
        e.preventDefault();
        if (!siswaBaru.academic_score) {
            setLocalError('Nilai Akademik wajib diisi.');
            return;
        }
        if (requiresCertificate && !certificateFile) {
            setLocalError('Sertifikat prestasi wajib diunggah karena Anda memilih prestasi tambahan.');
            return;
        }
        setLocalError('');

        const specialNeedsValue =
            specialNeedsType === 'Ya'
                ? `Ya: ${specialNeedsDetail.trim()}`
                : 'Tidak';

        const payload = {
            ...siswaBaru,
            mdm_target_unit_id: Number(targetUnitId),
            is_boarding: selectedUnit?.supports_boarding ? isBoarding : false,
            special_needs: specialNeedsValue,
            child_order: Number(siswaBaru.child_order),
            achievement_level_id: Number(siswaBaru.achievement_level_id),
            is_kps_pkh_recipient: siswaBaru.is_kps_pkh_recipient ? 1 : 0,
            is_kip_kpb_recipient: siswaBaru.is_kip_kpb_recipient ? 1 : 0,
            is_pip_eligible: siswaBaru.is_pip_eligible ? 1 : 0,
        };

        if (certificateFile) {
            payload.achievement_certificate = certificateFile;
        }

        setSubmitting(true);
        router.post('/pendaftaran/siswa-baru', payload, {
            forceFormData: true,
            onFinish: () => setSubmitting(false),
            onError: (errs) => {
                // Lompat ke subStep terkait jika ada error validasi dari backend
                const keys = Object.keys(errs);
                if (keys.some((k) => ['full_name', 'birth_place', 'birth_date', 'gender', 'previous_school', 'special_needs', 'address', 'child_order', 'student_phone'].includes(k))) {
                    setSubStep(1);
                } else {
                    setSubStep(2);
                }
            },
        });
    };

    const handleVerifyAlumni = async (e) => {
        e.preventDefault();
        setAlumniError('');
        setVerifiedAlumni(null);

        if (!alumniForm.mdm_origin_unit_id || !alumniForm.nis || !alumniForm.birth_date) {
            setAlumniError('Asal sekolah, NIS, dan tanggal lahir wajib diisi untuk verifikasi.');
            return;
        }

        setVerifyingAlumni(true);
        try {
            const response = await axios.post('/pendaftaran/verifikasi-alumni', {
                mdm_origin_unit_id: Number(alumniForm.mdm_origin_unit_id),
                nis: alumniForm.nis,
                birth_date: alumniForm.birth_date,
            });
            setVerifiedAlumni(response.data.alumni);
        } catch (err) {
            setAlumniError(
                err.response?.data?.message || 'Data alumni tidak ditemukan atau tidak cocok.'
            );
        } finally {
            setVerifyingAlumni(false);
        }
    };

    const handleSubmitAlumni = () => {
        if (!verifiedAlumni) return;
        setSubmitting(true);
        router.post(
            '/pendaftaran/alumni',
            {
                mdm_target_unit_id: Number(targetUnitId),
                is_boarding: selectedUnit?.supports_boarding ? isBoarding : false,
                mdm_origin_unit_id: Number(alumniForm.mdm_origin_unit_id),
                nis: alumniForm.nis,
                birth_date: alumniForm.birth_date,
            },
            {
                onFinish: () => setSubmitting(false),
            }
        );
    };

    return (
        <AppLayout title="Formulir Pendaftaran Siswa (PPDB)">
            <Head title="Pendaftaran Siswa Baru" />

            {/* Stepper Header */}
            <div className="mb-8 rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 p-4">
                <div className="grid grid-cols-3 gap-3 text-xs sm:text-sm">
                    {[
                        { num: 1, title: '1. Jenjang Tujuan' },
                        { num: 2, title: '2. Status Siswa' },
                        { num: 3, title: registrationType === 'alumni' ? '3. Verifikasi Alumni' : '3. Isi Formulir' },
                    ].map((item) => {
                        const active = step === item.num;
                        const completed = step > item.num;
                        return (
                            <div
                                key={item.num}
                                className={`flex items-center gap-2 rounded-lg px-3 py-2 font-medium ${
                                    active
                                        ? 'bg-sky-600 text-white dark:bg-sky-500'
                                        : completed
                                        ? 'bg-sky-50 text-sky-800 border border-sky-200 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800'
                                        : 'bg-slate-50 text-slate-500 dark:bg-slate-800/60 dark:text-slate-400'
                                }`}
                            >
                                <span className="truncate">{item.title}</span>
                            </div>
                        );
                    })}
                </div>
            </div>

            {localError && (
                <Alert variant="destructive" className="mb-6">
                    <AlertDescription>{localError}</AlertDescription>
                </Alert>
            )}

            {Object.keys(serverErrors || {}).length > 0 && (
                <Alert variant="destructive" className="mb-6">
                    <AlertTitle>Mohon periksa kembali isian formulir</AlertTitle>
                    <AlertDescription>
                        Terdapat {Object.keys(serverErrors).length} kolom yang belum sesuai ketentuan validasi.
                    </AlertDescription>
                </Alert>
            )}

            {/* LANGKAH 1: PILIH JENJANG TUJUAN */}
            {step === 1 && (
                <Card>
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <Building2 className="h-5 w-5 text-sky-600 dark:text-sky-400" />
                                    Pilih Jenjang / Unit Tujuan
                                </CardTitle>
                                <CardDescription className="mt-1">
                                    Pilih jenjang unit pendidikan Yayasan Putra Harapan yang dituju.
                                </CardDescription>
                            </div>
                            {activeAcademicYear?.nama && (
                                <Badge variant="info">{activeAcademicYear.nama}</Badge>
                            )}
                        </div>
                    </CardHeader>

                    <CardContent className="space-y-6">
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {primaryUnits.map((unit) => {
                                const isSelected = String(selectedBaseUnitId) === String(unit.id);
                                const jenjangUpper = String(unit.jenjang || '').toUpperCase();
                                const hasBoarding =
                                    jenjangUpper === 'SMP' ||
                                    jenjangUpper === 'SMA' ||
                                    Boolean(unit.supports_boarding) ||
                                    units.some((u) => String(u.jenjang || '').toUpperCase() === `${jenjangUpper}_BOARDING`);

                                return (
                                    <button
                                        key={unit.id}
                                        type="button"
                                        onClick={() => {
                                            const isSameUnit = String(selectedBaseUnitId) === String(unit.id);
                                            setSelectedBaseUnitId(String(unit.id));
                                            if (!isSameUnit) {
                                                setTargetUnitId(String(unit.id));
                                                setIsBoarding(false);
                                            }
                                            if (hasBoarding) {
                                                setProgramPickerOpen(true);
                                            }
                                        }}
                                        className={`flex flex-col items-start rounded-xl border p-4 text-left transition-all cursor-pointer ${
                                            isSelected
                                                ? 'border-sky-600 bg-sky-50 ring-2 ring-sky-500/20 dark:border-sky-500 dark:bg-sky-950/60'
                                                : 'border-slate-200 bg-white hover:border-sky-400 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-600 dark:hover:bg-slate-800/70'
                                        }`}
                                    >
                                        <div className="flex w-full items-center justify-between gap-2">
                                            <Badge variant={isSelected ? 'default' : 'secondary'}>
                                                {unit.jenjang}
                                            </Badge>
                                            {hasBoarding && (
                                                <span className="text-[11px] font-medium text-sky-700 dark:text-sky-400">
                                                    Tersedia Boarding
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-3 font-semibold text-slate-900 dark:text-slate-100">{unit.nama_unit}</p>
                                        <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Kode: {unit.kode_unit}</p>
                                        {isSelected && hasBoarding && (
                                            <div className="mt-3 flex w-full items-center justify-between rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs dark:border-sky-800 dark:bg-slate-950">
                                                <span className="font-semibold text-sky-900 dark:text-sky-200">
                                                    Program: {isBoarding ? 'Boarding (Asrama)' : 'Reguler'}
                                                </span>
                                                <span className="font-medium text-sky-700 dark:text-sky-400 underline underline-offset-2">
                                                    Ubah
                                                </span>
                                            </div>
                                        )}
                                    </button>
                                );
                            })}
                        </div>

                        <div className="flex justify-end">
                            <Button type="button" onClick={handleNextFromStep1} size="lg">
                                Lanjut ke Status Siswa
                                <ArrowRight className="h-4 w-4" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* LANGKAH 2: PILIH STATUS SISWA */}
            {step === 2 && (
                <Card>
                    <CardHeader>
                        <CardTitle>Pilih Status Calon Siswa</CardTitle>
                        <CardDescription>
                            Tujuan dipilih: <strong>{selectedUnit?.nama_unit}</strong>
                            {selectedUnit?.supports_boarding && isBoarding ? ' (Program Boarding)' : ''}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <button
                                type="button"
                                onClick={() => handleSelectRegistrationType('siswa_baru')}
                                className="flex flex-col items-start rounded-xl border-2 border-slate-200 bg-white p-6 text-left transition-all hover:border-sky-500 hover:bg-sky-50/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-500 dark:hover:bg-sky-950/30 cursor-pointer"
                            >
                                <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-sky-100 text-sky-700 dark:bg-sky-950/80 dark:text-sky-400">
                                    <UserPlus className="h-6 w-6" />
                                </div>
                                <h3 className="text-lg font-bold text-slate-900 dark:text-slate-100">Siswa Baru</h3>
                                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                    Berasal dari sekolah di luar Yayasan Pendidikan Putra Harapan Purwokerto.
                                </p>
                                <span className="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 dark:text-sky-400">
                                    Isi formulir pendaftaran <ArrowRight className="h-3.5 w-3.5" />
                                </span>
                            </button>

                            <button
                                type="button"
                                onClick={() => handleSelectRegistrationType('alumni')}
                                className="flex flex-col items-start rounded-xl border-2 border-slate-200 bg-white p-6 text-left transition-all hover:border-sky-500 hover:bg-sky-50/40 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-500 dark:hover:bg-sky-950/30 cursor-pointer"
                            >
                                <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-sky-100 text-sky-700 dark:bg-sky-950/80 dark:text-sky-400">
                                    <GraduationCap className="h-6 w-6" />
                                </div>
                                <h3 className="text-lg font-bold text-slate-900 dark:text-slate-100">Alumni Yayasan Putra Harapan</h3>
                                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                                    Berasal dari jenjang sebelumnya di lingkungan Yayasan Pendidikan Putra Harapan Purwokerto.
                                </p>
                                <span className="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 dark:text-sky-400">
                                    Verifikasi NIS & tanggal lahir <ArrowRight className="h-3.5 w-3.5" />
                                </span>
                            </button>
                        </div>

                        <div className="flex justify-start">
                            <Button type="button" variant="outline" onClick={() => setStep(1)}>
                                <ArrowLeft className="h-4 w-4" />
                                Kembali ke Pilih Jenjang
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}

            {/* LANGKAH 3A: FORM MULTI-TAHAP SISWA BARU */}
            {step === 3 && registrationType === 'siswa_baru' && (
                <form onSubmit={handleSubmitSiswaBaru} className="space-y-6">
                    {/* Sub-stepper Tahap A & B */}
                    <div className="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 p-2">
                        {[
                            { id: 1, label: 'Tahap A: Data Siswa', icon: UserCheck },
                            { id: 2, label: 'Tahap B: Akademik & Prestasi', icon: Award },
                        ].map((tab) => {
                            const Icon = tab.icon;
                            const isActive = subStep === tab.id;
                            return (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => {
                                        if (tab.id < subStep || validateSubStep(subStep)) {
                                            setSubStep(tab.id);
                                        }
                                    }}
                                    className={`flex items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs sm:text-sm font-semibold transition-colors cursor-pointer ${
                                        isActive
                                            ? 'bg-sky-50 text-sky-800 border border-sky-200 dark:bg-sky-950/70 dark:text-sky-200 dark:border-sky-800'
                                            : 'text-slate-600 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <Icon className="h-4 w-4 shrink-0" />
                                    <span className="truncate">{tab.label}</span>
                                </button>
                            );
                        })}
                    </div>

                    {/* TAHAP A: DATA SISWA (12 FIELD) */}
                    {subStep === 1 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Tahap A: Data Identitas Calon Siswa</CardTitle>
                                <CardDescription>
                                    Lengkapi data sesuai Akta Kelahiran dan Kartu Keluarga.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <Label htmlFor="full_name">1. Nama sesuai Akta *</Label>
                                    <Input
                                        id="full_name"
                                        className="mt-1.5"
                                        value={siswaBaru.full_name}
                                        onChange={(e) => updateSiswaBaru('full_name', e.target.value)}
                                        placeholder="Contoh: Eka Bintang Wicaksono"
                                    />
                                    <FieldError message={serverErrors?.full_name} />
                                </div>

                                <div>
                                    <Label htmlFor="birth_place">2. Tempat Lahir *</Label>
                                    <Input
                                        id="birth_place"
                                        className="mt-1.5"
                                        value={siswaBaru.birth_place}
                                        onChange={(e) => updateSiswaBaru('birth_place', e.target.value)}
                                        placeholder="Purwokerto"
                                    />
                                    <FieldError message={serverErrors?.birth_place} />
                                </div>

                                <div>
                                    <Label htmlFor="birth_date">3. Tanggal Lahir *</Label>
                                    <Input
                                        id="birth_date"
                                        type="date"
                                        className="mt-1.5"
                                        value={siswaBaru.birth_date}
                                        onChange={(e) => updateSiswaBaru('birth_date', e.target.value)}
                                    />
                                    <FieldError message={serverErrors?.birth_date} />
                                </div>

                                <div>
                                    <Label htmlFor="gender">4. Jenis Kelamin *</Label>
                                    <Select
                                        id="gender"
                                        className="mt-1.5"
                                        value={siswaBaru.gender}
                                        onChange={(e) => updateSiswaBaru('gender', e.target.value)}
                                    >
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </Select>
                                    <FieldError message={serverErrors?.gender} />
                                </div>

                                <div>
                                    <Label htmlFor="previous_school">5. Asal Sekolah *</Label>
                                    <Input
                                        id="previous_school"
                                        className="mt-1.5"
                                        value={siswaBaru.previous_school}
                                        onChange={(e) => updateSiswaBaru('previous_school', e.target.value)}
                                        placeholder="Nama sekolah asal"
                                    />
                                    <FieldError message={serverErrors?.previous_school} />
                                </div>

                                <div className="sm:col-span-2 space-y-2">
                                    <Label htmlFor="special_needs_type">6. Berkebutuhan Khusus *</Label>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Select
                                            id="special_needs_type"
                                            value={specialNeedsType}
                                            onChange={(e) => setSpecialNeedsType(e.target.value)}
                                        >
                                            <option value="Tidak">Tidak</option>
                                            <option value="Ya">Ya (Sebutkan keterangan)</option>
                                        </Select>
                                        {specialNeedsType === 'Ya' && (
                                            <Input
                                                value={specialNeedsDetail}
                                                onChange={(e) => setSpecialNeedsDetail(e.target.value)}
                                                placeholder="Tuliskan keterangan kebutuhan khusus..."
                                            />
                                        )}
                                    </div>
                                    <FieldError message={serverErrors?.special_needs} />
                                </div>

                                <div className="sm:col-span-2">
                                    <Label htmlFor="address">7. Alamat Tempat Tinggal *</Label>
                                    <Textarea
                                        id="address"
                                        className="mt-1.5"
                                        value={siswaBaru.address}
                                        onChange={(e) => updateSiswaBaru('address', e.target.value)}
                                        placeholder="Alamat lengkap domisili saat ini"
                                    />
                                    <FieldError message={serverErrors?.address} />
                                </div>

                                <div>
                                    <Label htmlFor="child_order">8. Anak Keberapa (berdasarkan KK) *</Label>
                                    <Input
                                        id="child_order"
                                        type="number"
                                        min="1"
                                        className="mt-1.5"
                                        value={siswaBaru.child_order}
                                        onChange={(e) => updateSiswaBaru('child_order', e.target.value)}
                                    />
                                    <FieldError message={serverErrors?.child_order} />
                                </div>

                                <div>
                                    <Label htmlFor="student_phone">9. No HP Siswa (Opsional)</Label>
                                    <Input
                                        id="student_phone"
                                        type="tel"
                                        className="mt-1.5"
                                        value={siswaBaru.student_phone}
                                        onChange={(e) => updateSiswaBaru('student_phone', e.target.value)}
                                        placeholder="08xxxxxxxxxx"
                                    />
                                    <FieldError message={serverErrors?.student_phone} />
                                </div>

                                <div className="sm:col-span-2 mt-2 border-t border-slate-200 dark:border-slate-800 pt-6 space-y-4">
                                    <div>
                                        <p className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                            Informasi Bantuan Sosial & Pendidikan
                                        </p>
                                        <p className="text-xs text-slate-500 dark:text-slate-400">
                                            Pilih status kepesertaan program bantuan pemerintah untuk calon siswa.
                                        </p>
                                    </div>
                                    <div className="space-y-3.5">
                                        <BooleanRadio
                                            name="is_kps_pkh_recipient"
                                            label="10. Apakah Penerima KPS/PKH *"
                                            description="Kartu Perlindungan Sosial / Program Keluarga Harapan"
                                            value={siswaBaru.is_kps_pkh_recipient}
                                            onChange={(v) => updateSiswaBaru('is_kps_pkh_recipient', v)}
                                            error={serverErrors?.is_kps_pkh_recipient}
                                        />
                                        <BooleanRadio
                                            name="is_kip_kpb_recipient"
                                            label="11. Apakah Penerima KIP/KPB *"
                                            description="Kartu Indonesia Pintar / Kartu Pelajar Berprestasi"
                                            value={siswaBaru.is_kip_kpb_recipient}
                                            onChange={(v) => updateSiswaBaru('is_kip_kpb_recipient', v)}
                                            error={serverErrors?.is_kip_kpb_recipient}
                                        />
                                        <BooleanRadio
                                            name="is_pip_eligible"
                                            label="12. Apakah Layak Mendapatkan PIP *"
                                            description="Program Indonesia Pintar"
                                            value={siswaBaru.is_pip_eligible}
                                            onChange={(v) => updateSiswaBaru('is_pip_eligible', v)}
                                            error={serverErrors?.is_pip_eligible}
                                        />
                                    </div>
                                </div>
                            </CardContent>
                            <div className="flex items-center justify-between border-t border-slate-100 dark:border-slate-800 px-6 py-4">
                                <Button type="button" variant="outline" onClick={() => setStep(2)}>
                                    <ArrowLeft className="h-4 w-4" />
                                    Kembali
                                </Button>
                                <Button
                                    type="button"
                                    onClick={() => {
                                        if (validateSubStep(1)) setSubStep(2);
                                    }}
                                >
                                    Lanjut ke Akademik & Prestasi
                                    <ArrowRight className="h-4 w-4" />
                                </Button>
                            </div>
                        </Card>
                    )}

                    {/* TAHAP B: NILAI AKADEMIK, PRESTASI TAMBAHAN & SUMBER INFORMASI */}
                    {subStep === 2 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Tahap B: Nilai Akademik & Prestasi Tambahan</CardTitle>
                                <CardDescription>
                                    Data orang tua diambil otomatis dari profil akun Anda. Lengkapi nilai akademik, prestasi, dan sumber informasi PPDB.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-5">
                                <div>
                                    <Label htmlFor="academic_score">1. Nilai Akademik (C1) — Skala 0 s.d. 100 *</Label>
                                    <Input
                                        id="academic_score"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        className="mt-1.5 max-w-xs"
                                        value={siswaBaru.academic_score}
                                        onChange={(e) => updateSiswaBaru('academic_score', e.target.value)}
                                        placeholder="Contoh: 87.50"
                                    />
                                    <FieldError message={serverErrors?.academic_score} />
                                </div>

                                <div>
                                    <Label htmlFor="achievement_level_id">2. Tingkat Prestasi Tambahan (C4)</Label>
                                    <Select
                                        id="achievement_level_id"
                                        className="mt-1.5"
                                        value={siswaBaru.achievement_level_id}
                                        onChange={(e) => {
                                            updateSiswaBaru('achievement_level_id', e.target.value);
                                            const picked = achievementLevels.find((l) => String(l.id) === e.target.value);
                                            if ((picked?.rating_scale ?? 0) === 0) {
                                                setCertificateFile(null);
                                            }
                                        }}
                                    >
                                        {achievementLevels.map((lvl) => (
                                            <option key={lvl.id} value={lvl.id}>
                                                {lvl.name} (Rating {lvl.rating_scale}, Nilai Konversi {lvl.conversion_score})
                                            </option>
                                        ))}
                                    </Select>
                                    <FieldError message={serverErrors?.achievement_level_id} />
                                </div>

                                {requiresCertificate && (
                                    <div className="rounded-xl border border-amber-200 bg-amber-50/70 dark:border-amber-800/70 dark:bg-amber-950/30 p-4 space-y-2">
                                        <Label htmlFor="achievement_certificate" className="flex items-center gap-2 text-amber-950 dark:text-amber-200">
                                            <FileUp className="h-4 w-4 text-amber-700 dark:text-amber-400" />
                                            3. Unggah Sertifikat Prestasi (Wajib, PDF/JPG/PNG max 2MB) *
                                        </Label>
                                        <Input
                                            id="achievement_certificate"
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            onChange={(e) => setCertificateFile(e.target.files?.[0] ?? null)}
                                        />
                                        {certificateFile && (
                                            <p className="text-xs text-sky-800 dark:text-sky-300 font-medium">
                                                File terpilih: {certificateFile.name}
                                            </p>
                                        )}
                                        <FieldError message={serverErrors?.achievement_certificate} />
                                    </div>
                                )}

                                <div>
                                    <Label htmlFor="information_source">
                                        4. Dari manakah Bapak/Ibu/Ananda mendapatkan sumber informasi SMP Boarding Putra Harapan Purwokerto? *
                                    </Label>
                                    <Select
                                        id="information_source"
                                        className="mt-1.5"
                                        value={siswaBaru.information_source}
                                        onChange={(e) => updateSiswaBaru('information_source', e.target.value)}
                                    >
                                        {INFO_SOURCE_OPTIONS.map((opt) => (
                                            <option key={opt} value={opt}>{opt}</option>
                                        ))}
                                    </Select>
                                    <FieldError message={serverErrors?.information_source} />
                                </div>
                            </CardContent>
                            <div className="flex items-center justify-between border-t border-slate-100 dark:border-slate-800 px-6 py-4">
                                <Button type="button" variant="outline" onClick={() => setSubStep(1)}>
                                    <ArrowLeft className="h-4 w-4" />
                                    Kembali ke Data Siswa
                                </Button>
                                <Button type="submit" size="lg" disabled={submitting}>
                                    <CheckCircle2 className="h-4 w-4" />
                                    {submitting ? 'Menyimpan Pendaftaran...' : 'Kirim Pendaftaran'}
                                </Button>
                            </div>
                        </Card>
                    )}
                </form>
            )}

            {/* LANGKAH 3B: FORM KONFIRMASI ALUMNI YAYASAN */}
            {step === 3 && registrationType === 'alumni' && (
                <Card>
                    <CardHeader>
                        <CardTitle>Konfirmasi Siswa Alumni Yayasan Putra Harapan</CardTitle>
                        <CardDescription>
                            Pilih jenjang asal sekolah di Yayasan Putra Harapan, lalu masukkan NIS dan tanggal lahir untuk verifikasi data.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        <form onSubmit={handleVerifyAlumni} className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label htmlFor="mdm_origin_unit_id">Asal Sekolah *</Label>
                                <Select
                                    id="mdm_origin_unit_id"
                                    className="mt-1.5"
                                    value={alumniForm.mdm_origin_unit_id}
                                    onChange={(e) => {
                                        setAlumniForm((p) => ({ ...p, mdm_origin_unit_id: e.target.value }));
                                        setVerifiedAlumni(null);
                                    }}
                                >
                                    <option value="">-- Pilih Jenjang Sebelumnya --</option>
                                    {units.map((u) => (
                                        <option key={u.id} value={u.id}>{u.nama_unit}</option>
                                    ))}
                                </Select>
                            </div>

                            <div>
                                <Label htmlFor="alumni_nis">NIS (Nomor Induk Siswa) *</Label>
                                <Input
                                    id="alumni_nis"
                                    className="mt-1.5"
                                    value={alumniForm.nis}
                                    onChange={(e) => {
                                        setAlumniForm((p) => ({ ...p, nis: e.target.value }));
                                        setVerifiedAlumni(null);
                                    }}
                                    placeholder="Contoh: 202001001"
                                />
                                <FieldError message={serverErrors?.nis} />
                            </div>

                            <div>
                                <Label htmlFor="alumni_birth_date">Tanggal Lahir *</Label>
                                <Input
                                    id="alumni_birth_date"
                                    type="date"
                                    className="mt-1.5"
                                    value={alumniForm.birth_date}
                                    onChange={(e) => {
                                        setAlumniForm((p) => ({ ...p, birth_date: e.target.value }));
                                        setVerifiedAlumni(null);
                                    }}
                                />
                            </div>

                            <div className="sm:col-span-3 flex flex-wrap items-center justify-between gap-3">
                                <Button type="button" variant="outline" onClick={() => setStep(2)}>
                                    <ArrowLeft className="h-4 w-4" />
                                    Kembali ke Status Siswa
                                </Button>
                                <Button type="submit" variant="secondary" disabled={verifyingAlumni}>
                                    <SearchCheck className="h-4 w-4" />
                                    {verifyingAlumni ? 'Memeriksa Data...' : 'Verifikasi Data Alumni'}
                                </Button>
                            </div>
                        </form>

                        {alumniError && (
                            <Alert variant="destructive">
                                <AlertDescription>{alumniError}</AlertDescription>
                            </Alert>
                        )}

                        {verifiedAlumni && (
                            <div className="rounded-xl border-2 border-sky-300 bg-sky-50/70 dark:border-sky-700 dark:bg-sky-950/40 p-5 space-y-4">
                                <div className="flex items-center gap-2 text-sky-950 dark:text-sky-100">
                                    <CheckCircle2 className="h-5 w-5 text-sky-600 dark:text-sky-400" />
                                    <h4 className="font-bold">Data Alumni Ditemukan & Terverifikasi</h4>
                                </div>

                                <div className="grid gap-3 text-sm sm:grid-cols-2 bg-white dark:bg-slate-900 rounded-lg p-4 border border-sky-200 dark:border-sky-800">
                                    <div>
                                        <span className="text-xs text-slate-500 dark:text-slate-400">Nama Lengkap</span>
                                        <p className="font-semibold text-slate-900 dark:text-slate-100">{verifiedAlumni.full_name}</p>
                                    </div>
                                    <div>
                                        <span className="text-xs text-slate-500 dark:text-slate-400">NIS</span>
                                        <p className="font-semibold text-slate-900 dark:text-slate-100">{verifiedAlumni.nis}</p>
                                    </div>
                                    <div>
                                        <span className="text-xs text-slate-500 dark:text-slate-400">Tempat, Tanggal Lahir</span>
                                        <p className="font-semibold text-slate-900 dark:text-slate-100">
                                            {verifiedAlumni.birth_place}, {verifiedAlumni.birth_date}
                                        </p>
                                    </div>
                                    <div>
                                        <span className="text-xs text-slate-500 dark:text-slate-400">Asal Sekolah</span>
                                        <p className="font-semibold text-slate-900 dark:text-slate-100">{verifiedAlumni.unit_name}</p>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <span className="text-xs text-slate-500 dark:text-slate-400">Alamat</span>
                                        <p className="font-medium text-slate-800 dark:text-slate-200">{verifiedAlumni.address}</p>
                                    </div>
                                </div>

                                <div className="flex justify-end">
                                    <Button type="button" size="lg" onClick={handleSubmitAlumni} disabled={submitting}>
                                        <CheckCircle2 className="h-4 w-4" />
                                        {submitting ? 'Menyimpan...' : 'Konfirmasi & Kirim Pendaftaran'}
                                    </Button>
                                </div>
                            </div>
                        )}

                    </CardContent>
                </Card>
            )}

            {/* Bottom Sheet (Mobile) / Modal (Desktop) Pilihan Program Reguler vs Boarding */}
            <Dialog open={programPickerOpen && canSelectBoarding} onOpenChange={setProgramPickerOpen}>
                <DialogContent className="bottom-0 left-0 right-0 top-auto translate-x-0 translate-y-0 max-w-none rounded-t-2xl rounded-b-none p-5 pb-7 sm:bottom-auto sm:right-auto sm:left-[50%] sm:top-[50%] sm:translate-x-[-50%] sm:translate-y-[-50%] sm:max-w-xl sm:rounded-2xl sm:p-6">
                    <div className="mx-auto mb-1 h-1.5 w-12 rounded-full bg-slate-200 dark:bg-slate-700 sm:hidden" />
                    <DialogHeader>
                        <DialogTitle>Pilih Program untuk {selectedBaseUnit?.nama_unit}</DialogTitle>
                        <DialogDescription>
                            Jenjang ini menyediakan kelas Reguler dan Program Boarding (Asrama). Silakan pilih program yang diinginkan.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-3 sm:grid-cols-2 pt-1">
                        {[
                            {
                                label: 'Reguler (Non-Boarding)',
                                desc: 'Siswa pulang pergi setiap hari setelah kegiatan belajar.',
                                val: false,
                                icon: Sun,
                            },
                            {
                                label: 'Program Boarding (Asrama)',
                                desc: 'Siswa tinggal di asrama dengan pembinaan karakter terpadu.',
                                val: true,
                                icon: Home,
                            },
                        ].map((opt) => {
                            const Icon = opt.icon;
                            const active = isBoarding === opt.val;

                            return (
                                <button
                                    key={String(opt.val)}
                                    type="button"
                                    onClick={() => {
                                        setIsBoarding(opt.val);
                                        if (opt.val && boardingVariantUnit) {
                                            setTargetUnitId(String(boardingVariantUnit.id));
                                        } else if (selectedBaseUnit) {
                                            setTargetUnitId(String(selectedBaseUnit.id));
                                        }
                                        setProgramPickerOpen(false);
                                    }}
                                    className={`flex flex-col items-start rounded-xl border-2 p-4 text-left transition-all cursor-pointer ${
                                        active
                                            ? 'border-sky-600 bg-sky-50 ring-2 ring-sky-500/20 dark:border-sky-500 dark:bg-sky-950/60'
                                            : 'border-slate-200 bg-white hover:border-sky-400 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-sky-600 dark:hover:bg-slate-800/70'
                                    }`}
                                >
                                    <div className="flex w-full items-center justify-between">
                                        <div
                                            className={`flex h-10 w-10 items-center justify-center rounded-lg ${
                                                active
                                                    ? 'bg-sky-600 text-white dark:bg-sky-500'
                                                    : 'bg-sky-100 text-sky-700 dark:bg-sky-950/80 dark:text-sky-400'
                                            }`}
                                        >
                                            <Icon className="h-5 w-5" />
                                        </div>
                                        {active && (
                                            <Badge variant="default">Terpilih</Badge>
                                        )}
                                    </div>
                                    <p className="mt-3 text-base font-bold text-slate-900 dark:text-slate-100">{opt.label}</p>
                                    <p className="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{opt.desc}</p>
                                </button>
                            );
                        })}
                    </div>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
