import { Head, Link, useForm } from '@inertiajs/react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select } from '@/components/ui/select';
import { Alert, AlertDescription } from '@/components/ui/alert';

const EDUCATION_OPTIONS = ['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3', 'Lainnya'];

const INCOME_OPTIONS = [
    'Tidak Berpenghasilan',
    '< Rp 1.500.000',
    'Rp 1.500.000 - Rp 3.000.000',
    'Rp 3.000.000 - Rp 5.000.000',
    'Rp 5.000.000 - Rp 10.000.000',
    '> Rp 10.000.000',
];

function FieldError({ message }) {
    if (!message) return null;
    return <p className="mt-1 text-xs text-rose-600">{message}</p>;
}

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        username: '',
        telepon: '',
        alamat: '',
        password: '',
        password_confirmation: '',

        no_kk: '',
        nik_ayah: '',
        nama_ayah: '',
        pendidikan_ayah: 'S1',
        pekerjaan_ayah: '',
        penghasilan_ayah: INCOME_OPTIONS[2],
        telepon_ayah: '',
        nik_ibu: '',
        nama_ibu: '',
        pendidikan_ibu: 'S1',
        pekerjaan_ibu: '',
        penghasilan_ibu: INCOME_OPTIONS[0],
        telepon_ibu: '',
        nama_wali: '',
        nik_wali: '',
        hubungan_wali: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post('/register');
    };

    return (
        <AuthLayout
            wide
            title="Registrasi Akun Orang Tua / Wali"
            subtitle="Lengkapi data akun dan data orang tua satu kali saat mendaftar, sehingga saat mendaftarkan anak tidak perlu mengisi ulang."
        >
            <Head title="Registrasi Orang Tua" />

            <form onSubmit={submit} className="space-y-6">
                {Object.keys(errors).length > 0 && (
                    <Alert variant="destructive">
                        <AlertDescription>
                            Mohon periksa kembali kolom yang bertanda merah di bawah ini.
                        </AlertDescription>
                    </Alert>
                )}

                {/* Bagian 1: Akun & Kontak Wajib */}
                <div className="space-y-4">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400 border-b border-slate-200 dark:border-slate-800 pb-2">
                        1. Akun & Kontak Utama (Wajib)
                    </h2>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <Label htmlFor="name">Nama Lengkap Akun / Pendaftar *</Label>
                            <Input
                                id="name"
                                className="mt-1.5"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="Contoh: Budi Santoso"
                                required
                                autoFocus
                            />
                            <FieldError message={errors.name} />
                        </div>

                        <div>
                            <Label htmlFor="email">Alamat Email *</Label>
                            <Input
                                id="email"
                                type="email"
                                className="mt-1.5"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                placeholder="budi@email.com"
                                required
                            />
                            <FieldError message={errors.email} />
                        </div>

                        <div>
                            <Label htmlFor="username">Username (Opsional)</Label>
                            <Input
                                id="username"
                                className="mt-1.5"
                                value={data.username}
                                onChange={(e) => setData('username', e.target.value)}
                                placeholder="budi.santoso"
                            />
                            <FieldError message={errors.username} />
                        </div>

                        <div>
                            <Label htmlFor="telepon">Nomor HP / WhatsApp Aktif *</Label>
                            <Input
                                id="telepon"
                                type="tel"
                                className="mt-1.5"
                                value={data.telepon}
                                onChange={(e) => setData('telepon', e.target.value)}
                                placeholder="081234567890"
                                required
                            />
                            <p className="mt-1 text-[11px] text-slate-500">
                                Format: 08..., 628..., atau +628...
                            </p>
                            <FieldError message={errors.telepon} />
                        </div>

                        <div>
                            <Label htmlFor="no_kk">Nomor Kartu Keluarga (No. KK)</Label>
                            <Input
                                id="no_kk"
                                className="mt-1.5"
                                value={data.no_kk}
                                onChange={(e) => setData('no_kk', e.target.value)}
                                placeholder="16 digit No. KK (opsional)"
                            />
                            <FieldError message={errors.no_kk} />
                        </div>

                        <div className="sm:col-span-2">
                            <Label htmlFor="alamat">Alamat Tempat Tinggal *</Label>
                            <Textarea
                                id="alamat"
                                className="mt-1.5"
                                value={data.alamat}
                                onChange={(e) => setData('alamat', e.target.value)}
                                placeholder="Alamat lengkap sesuai domisili / KK"
                                required
                            />
                            <FieldError message={errors.alamat} />
                        </div>

                        <div>
                            <Label htmlFor="password">Kata Sandi *</Label>
                            <Input
                                id="password"
                                type="password"
                                className="mt-1.5"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                placeholder="Minimal 6 karakter"
                                required
                            />
                            <FieldError message={errors.password} />
                        </div>

                        <div>
                            <Label htmlFor="password_confirmation">Konfirmasi Kata Sandi *</Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                className="mt-1.5"
                                value={data.password_confirmation}
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                placeholder="Ulangi kata sandi"
                                required
                            />
                        </div>
                    </div>
                </div>

                {/* Bagian 2: Data Orang Tua (Wajib) */}
                <div className="space-y-4">
                    <h2 className="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400 border-b border-slate-200 dark:border-slate-800 pb-2">
                        2. Data Orang Tua (Wajib)
                    </h2>

                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-950/60 p-4 space-y-3">
                        <p className="text-xs font-semibold text-slate-700 dark:text-slate-300">Data Ayah</p>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="nama_ayah">Nama Ayah *</Label>
                                <Input
                                    id="nama_ayah"
                                    className="mt-1"
                                    value={data.nama_ayah}
                                    onChange={(e) => setData('nama_ayah', e.target.value)}
                                    required
                                />
                                <FieldError message={errors.nama_ayah} />
                            </div>
                            <div>
                                <Label htmlFor="nik_ayah">NIK Ayah (Opsional)</Label>
                                <Input
                                    id="nik_ayah"
                                    className="mt-1"
                                    value={data.nik_ayah}
                                    onChange={(e) => setData('nik_ayah', e.target.value)}
                                />
                                <FieldError message={errors.nik_ayah} />
                            </div>
                            <div>
                                <Label htmlFor="pendidikan_ayah">Pendidikan Ayah *</Label>
                                <Select
                                    id="pendidikan_ayah"
                                    className="mt-1"
                                    value={data.pendidikan_ayah}
                                    onChange={(e) => setData('pendidikan_ayah', e.target.value)}
                                    required
                                >
                                    {EDUCATION_OPTIONS.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </Select>
                                <FieldError message={errors.pendidikan_ayah} />
                            </div>
                            <div>
                                <Label htmlFor="pekerjaan_ayah">Pekerjaan Ayah *</Label>
                                <Input
                                    id="pekerjaan_ayah"
                                    className="mt-1"
                                    value={data.pekerjaan_ayah}
                                    onChange={(e) => setData('pekerjaan_ayah', e.target.value)}
                                    required
                                />
                                <FieldError message={errors.pekerjaan_ayah} />
                            </div>
                            <div>
                                <Label htmlFor="penghasilan_ayah">Penghasilan Ayah *</Label>
                                <Select
                                    id="penghasilan_ayah"
                                    className="mt-1"
                                    value={data.penghasilan_ayah}
                                    onChange={(e) => setData('penghasilan_ayah', e.target.value)}
                                    required
                                >
                                    {INCOME_OPTIONS.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </Select>
                                <FieldError message={errors.penghasilan_ayah} />
                            </div>
                            <div>
                                <Label htmlFor="telepon_ayah">No. HP Ayah *</Label>
                                <Input
                                    id="telepon_ayah"
                                    type="tel"
                                    className="mt-1"
                                    value={data.telepon_ayah}
                                    onChange={(e) => setData('telepon_ayah', e.target.value)}
                                    placeholder="08xxxxxxxxxx"
                                    required
                                />
                                <FieldError message={errors.telepon_ayah} />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-950/60 p-4 space-y-3">
                        <p className="text-xs font-semibold text-slate-700 dark:text-slate-300">Data Ibu</p>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="nama_ibu">Nama Ibu *</Label>
                                <Input
                                    id="nama_ibu"
                                    className="mt-1"
                                    value={data.nama_ibu}
                                    onChange={(e) => setData('nama_ibu', e.target.value)}
                                    required
                                />
                                <FieldError message={errors.nama_ibu} />
                            </div>
                            <div>
                                <Label htmlFor="nik_ibu">NIK Ibu (Opsional)</Label>
                                <Input
                                    id="nik_ibu"
                                    className="mt-1"
                                    value={data.nik_ibu}
                                    onChange={(e) => setData('nik_ibu', e.target.value)}
                                />
                                <FieldError message={errors.nik_ibu} />
                            </div>
                            <div>
                                <Label htmlFor="pendidikan_ibu">Pendidikan Ibu *</Label>
                                <Select
                                    id="pendidikan_ibu"
                                    className="mt-1"
                                    value={data.pendidikan_ibu}
                                    onChange={(e) => setData('pendidikan_ibu', e.target.value)}
                                    required
                                >
                                    {EDUCATION_OPTIONS.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </Select>
                                <FieldError message={errors.pendidikan_ibu} />
                            </div>
                            <div>
                                <Label htmlFor="pekerjaan_ibu">Pekerjaan Ibu *</Label>
                                <Input
                                    id="pekerjaan_ibu"
                                    className="mt-1"
                                    value={data.pekerjaan_ibu}
                                    onChange={(e) => setData('pekerjaan_ibu', e.target.value)}
                                    required
                                />
                                <FieldError message={errors.pekerjaan_ibu} />
                            </div>
                            <div>
                                <Label htmlFor="penghasilan_ibu">Penghasilan Ibu *</Label>
                                <Select
                                    id="penghasilan_ibu"
                                    className="mt-1"
                                    value={data.penghasilan_ibu}
                                    onChange={(e) => setData('penghasilan_ibu', e.target.value)}
                                    required
                                >
                                    {INCOME_OPTIONS.map((opt) => (
                                        <option key={opt} value={opt}>{opt}</option>
                                    ))}
                                </Select>
                                <FieldError message={errors.penghasilan_ibu} />
                            </div>
                            <div>
                                <Label htmlFor="telepon_ibu">No. HP Ibu *</Label>
                                <Input
                                    id="telepon_ibu"
                                    type="tel"
                                    className="mt-1"
                                    value={data.telepon_ibu}
                                    onChange={(e) => setData('telepon_ibu', e.target.value)}
                                    placeholder="08xxxxxxxxxx"
                                    required
                                />
                                <FieldError message={errors.telepon_ibu} />
                            </div>
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-950/60 p-4 space-y-3">
                        <p className="text-xs font-semibold text-slate-700 dark:text-slate-300">Data Wali (Opsional — Jika Ada)</p>
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div>
                                <Label htmlFor="nama_wali">Nama Wali</Label>
                                <Input
                                    id="nama_wali"
                                    className="mt-1"
                                    value={data.nama_wali}
                                    onChange={(e) => setData('nama_wali', e.target.value)}
                                />
                                <FieldError message={errors.nama_wali} />
                            </div>
                            <div>
                                <Label htmlFor="nik_wali">NIK Wali</Label>
                                <Input
                                    id="nik_wali"
                                    className="mt-1"
                                    value={data.nik_wali}
                                    onChange={(e) => setData('nik_wali', e.target.value)}
                                />
                                <FieldError message={errors.nik_wali} />
                            </div>
                            <div>
                                <Label htmlFor="hubungan_wali">Hubungan Wali</Label>
                                <Input
                                    id="hubungan_wali"
                                    className="mt-1"
                                    value={data.hubungan_wali}
                                    onChange={(e) => setData('hubungan_wali', e.target.value)}
                                    placeholder="Paman / Kakek / dll"
                                />
                                <FieldError message={errors.hubungan_wali} />
                            </div>
                        </div>
                    </div>
                </div>

                <Button type="submit" size="lg" className="w-full" disabled={processing}>
                    {processing ? 'Mendaftarkan...' : 'Buat Akun Orang Tua'}
                </Button>
            </form>

            <div className="mt-6 border-t border-slate-200 dark:border-slate-800 pt-5 text-center text-sm text-slate-600 dark:text-slate-400">
                Sudah pernah mendaftar di yayasan atau punya akun?{' '}
                <Link href="/login" className="font-semibold text-sky-600 dark:text-sky-400 hover:underline">
                    Masuk di sini
                </Link>
            </div>
        </AuthLayout>
    );
}
