import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { StatusBadge } from '@/components/StatusBadge';
import { InterviewSchedulePicker } from '@/components/InterviewSchedulePicker';
import {
    ArrowLeft,
    CalendarClock,
    CheckCircle2,
    Download,
    KeyRound,
    Mail,
    MessageCircle,
    XCircle,
} from 'lucide-react';

function InfoRow({ label, value }) {
    return (
        <div>
            <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{label}</p>
            <p className="mt-0.5 text-sm font-medium text-slate-900 dark:text-slate-100">{value ?? '-'}</p>
        </div>
    );
}

export default function Show({ registration }) {
    const scheduleForm = useForm({
        scheduled_at: '',
        location_or_link: '',
        notes: '',
    });

    const handleAccept = () => {
        if (!confirm(`Tetapkan ${registration.full_name} sebagai LULUS / DITERIMA? Akun SIAKAD akan dibuat otomatis.`)) {
            return;
        }
        router.post(`/admin/pendaftar/${registration.id}/terima`);
    };

    const handleReject = () => {
        if (!confirm(`Yakin ingin menandai pendaftar ${registration.full_name} sebagai Tidak Diterima?`)) {
            return;
        }
        router.post(`/admin/pendaftar/${registration.id}/tolak`);
    };

    const submitSchedule = (e) => {
        e.preventDefault();
        scheduleForm.post(`/admin/pendaftar/${registration.id}/jadwal-wawancara`, {
            onSuccess: () => scheduleForm.reset(),
        });
    };

    const parent = registration.parent_detail;

    return (
        <AppLayout title={`Detail Pendaftar — ${registration.registration_number}`}>
            <Head title={`Detail ${registration.full_name}`} />

            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <Button asChild variant="outline">
                    <Link href="/admin/pendaftar">
                        <ArrowLeft className="h-4 w-4" />
                        Kembali ke Daftar
                    </Link>
                </Button>

                <div className="flex flex-wrap items-center gap-2">
                    {registration.parent_user?.whatsapp_url && (
                        <Button asChild variant="whatsapp">
                            <a
                                href={registration.parent_user.whatsapp_url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle className="h-4 w-4" />
                                Hubungi Orang Tua via WA
                            </a>
                        </Button>
                    )}

                    {registration.status !== 'diterima' && registration.status !== 'ditolak' && (
                        <>
                            <Button variant="destructive" onClick={handleReject}>
                                <XCircle className="h-4 w-4" />
                                Tolak
                            </Button>
                            <Button onClick={handleAccept}>
                                <CheckCircle2 className="h-4 w-4" />
                                Tetapkan Lulus / Diterima
                            </Button>
                        </>
                    )}
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    {/* Header Ringkas */}
                    <Card>
                        <CardHeader className="flex flex-row items-start justify-between gap-4">
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge variant="outline" className="font-mono">
                                        {registration.registration_number}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {registration.registration_type === 'alumni' ? 'Alumni Yayasan' : 'Siswa Baru'}
                                    </Badge>
                                    {registration.is_boarding && <Badge variant="info">Boarding</Badge>}
                                </div>
                                <CardTitle className="mt-2 text-2xl">{registration.full_name}</CardTitle>
                                <CardDescription className="mt-1">
                                    {registration.unit_name} • {registration.academic_year_name}
                                </CardDescription>
                            </div>
                            <StatusBadge status={registration.status} />
                        </CardHeader>
                    </Card>

                    {/* Kartu Akun SIAKAD jika Diterima */}
                    {registration.siakad_account && (
                        <Card className="border-sky-300 bg-sky-50/60 dark:border-sky-700 dark:bg-sky-950/40">
                            <CardHeader>
                                <CardTitle className="text-sky-950 dark:text-sky-100 flex items-center gap-2">
                                    <CheckCircle2 className="h-5 w-5 text-sky-600 dark:text-sky-400" />
                                    Akun SIAKAD Siswa
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 sm:grid-cols-2">
                                <div className="rounded-lg border border-sky-200 bg-white dark:border-sky-800 dark:bg-slate-900 p-3">
                                    <p className="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                        <Mail className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                                        Email SIAKAD
                                    </p>
                                    <p className="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100 break-all">
                                        {registration.siakad_account.siakad_email}
                                    </p>
                                </div>
                                <div className="rounded-lg border border-sky-200 bg-white dark:border-sky-800 dark:bg-slate-900 p-3">
                                    <p className="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                        <KeyRound className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                                        Password Awal (DDMMYYYY)
                                    </p>
                                    <p className="mt-1 font-mono text-sm font-semibold text-slate-900 dark:text-slate-100">
                                        {registration.siakad_account.default_password_format}
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {/* Data Siswa */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Data Identitas Siswa</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <InfoRow label="Nama sesuai Akta" value={registration.full_name} />
                            <InfoRow label="Jenis Kelamin" value={registration.gender} />
                            <InfoRow
                                label="Tempat, Tanggal Lahir"
                                value={`${registration.birth_place}, ${registration.birth_date_formatted}`}
                            />
                            <InfoRow label="Asal Sekolah" value={registration.previous_school} />
                            {registration.nis && <InfoRow label="NIS" value={registration.nis} />}
                            <InfoRow label="Berkebutuhan Khusus" value={registration.special_needs} />
                            <InfoRow label="Anak Keberapa (KK)" value={registration.child_order} />
                            <InfoRow label="No HP Siswa" value={registration.student_phone || '-'} />
                            <div className="sm:col-span-2">
                                <InfoRow label="Alamat Tempat Tinggal" value={registration.address} />
                            </div>
                            <InfoRow
                                label="Penerima KPS/PKH"
                                value={registration.is_kps_pkh_recipient ? 'Ya' : 'Tidak'}
                            />
                            <InfoRow
                                label="Penerima KIP/KPB"
                                value={registration.is_kip_kpb_recipient ? 'Ya' : 'Tidak'}
                            />
                            <InfoRow
                                label="Layak PIP"
                                value={registration.is_pip_eligible ? 'Ya' : 'Tidak'}
                            />
                        </CardContent>
                    </Card>

                    {/* Data Orang Tua */}
                    {parent && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Data Orang Tua & Sumber Informasi</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 sm:grid-cols-2">
                                <InfoRow label="Nama Ayah" value={parent.father_name} />
                                <InfoRow label="Pendidikan Ayah" value={parent.father_education} />
                                <InfoRow label="Pekerjaan Ayah" value={parent.father_occupation} />
                                <InfoRow label="Penghasilan Ayah" value={parent.father_income} />
                                <InfoRow label="No HP Ayah" value={parent.father_phone} />
                                <div />
                                <InfoRow label="Nama Ibu" value={parent.mother_name} />
                                <InfoRow label="Pendidikan Ibu" value={parent.mother_education} />
                                <InfoRow label="Pekerjaan Ibu" value={parent.mother_occupation} />
                                <InfoRow label="Penghasilan Ibu" value={parent.mother_income} />
                                <InfoRow label="No HP Ibu" value={parent.mother_phone} />
                                <InfoRow label="Sumber Informasi" value={parent.information_source} />
                            </CardContent>
                        </Card>
                    )}

                    {/* Akademik & Prestasi */}
                    <Card>
                        <CardHeader>
                            <CardTitle>Nilai Akademik & Prestasi Tambahan</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <InfoRow label="Nilai Akademik (C1)" value={registration.academic_score ?? '-'} />
                            <InfoRow
                                label="Tingkat Prestasi Tambahan (C4)"
                                value={
                                    registration.achievement_level
                                        ? `${registration.achievement_level.name} (Rating ${registration.achievement_level.rating_scale}, Konversi ${registration.achievement_level.conversion_score})`
                                        : 'Tanpa Prestasi Tambahan'
                                }
                            />
                            {registration.has_certificate && (
                                <div className="sm:col-span-2">
                                    <Button asChild variant="outline" size="sm">
                                        <a href={registration.certificate_url} target="_blank" rel="noopener noreferrer">
                                            <Download className="h-4 w-4" />
                                            Lihat / Unduh Sertifikat Prestasi
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {/* Kolom Kanan: Kontak & Jadwal Wawancara */}
                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Akun Pendaftar (Orang Tua)</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <InfoRow label="Nama Akun" value={registration.parent_user?.name} />
                            <InfoRow label="Email" value={registration.parent_user?.email} />
                            <InfoRow label="No. HP / WhatsApp" value={registration.parent_user?.phone} />
                        </CardContent>
                    </Card>

                    {registration.status !== 'diterima' && registration.status !== 'ditolak' && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <CalendarClock className="h-5 w-5 text-sky-600 dark:text-sky-400" />
                                    Catat Jadwal Wawancara
                                </CardTitle>
                                <CardDescription>
                                    Catat jadwal setelah menghubungi orang tua melalui WhatsApp.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitSchedule} className="space-y-4">
                                    <InterviewSchedulePicker
                                        value={scheduleForm.data.scheduled_at}
                                        onChange={(val) => scheduleForm.setData('scheduled_at', val)}
                                        error={scheduleForm.errors.scheduled_at}
                                    />
                                    <div className="space-y-1">
                                        <Label htmlFor="location_or_link">Lokasi / Link *</Label>
                                        <Input
                                            id="location_or_link"
                                            value={scheduleForm.data.location_or_link}
                                            onChange={(e) => scheduleForm.setData('location_or_link', e.target.value)}
                                            placeholder="Ruang Kantor / Link Meet"
                                            required
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <Label htmlFor="notes">Catatan</Label>
                                        <Textarea
                                            id="notes"
                                            value={scheduleForm.data.notes}
                                            onChange={(e) => scheduleForm.setData('notes', e.target.value)}
                                            placeholder="Catatan hasil kontak WA"
                                        />
                                    </div>
                                    <Button type="submit" className="w-full" disabled={scheduleForm.processing}>
                                        {scheduleForm.processing ? 'Menyimpan...' : 'Simpan Jadwal Wawancara'}
                                    </Button>
                                </form>

                                {registration.interview_schedules.length > 0 && (
                                    <div className="mt-6 space-y-3 border-t border-slate-100 dark:border-slate-800 pt-4">
                                        <p className="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                            Riwayat Jadwal
                                        </p>
                                        {registration.interview_schedules.map((sch) => (
                                            <div key={sch.id} className="rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950/60 p-3 text-xs space-y-1">
                                                <p className="font-semibold text-slate-900 dark:text-slate-100">{sch.scheduled_at}</p>
                                                <p className="text-slate-700 dark:text-slate-300">{sch.location_or_link}</p>
                                                {sch.notes && <p className="text-slate-500 dark:text-slate-400">{sch.notes}</p>}
                                                <p className="text-[11px] text-slate-400 dark:text-slate-500">Dicatat oleh: {sch.creator_name}</p>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
