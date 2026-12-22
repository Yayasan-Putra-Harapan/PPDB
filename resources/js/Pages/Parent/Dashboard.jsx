import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import axios from 'axios';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { StatusBadge } from '@/components/StatusBadge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Check,
    Copy,
    Info,
    KeyRound,
    Mail,
    UserCheck,
} from 'lucide-react';

function CopyableField({ icon: Icon, label, value }) {
    const [copied, setCopied] = useState(false);

    const handleCopy = async () => {
        if (!value) return;
        try {
            await navigator.clipboard.writeText(String(value));
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            const input = document.createElement('input');
            input.value = String(value);
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        }
    };

    return (
        <div className="flex items-center justify-between gap-2 rounded-lg bg-white border border-sky-200 px-3 py-2.5 dark:bg-slate-900 dark:border-sky-800">
            <div className="min-w-0">
                <span className="flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                    <Icon className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400 shrink-0" />
                    {label}
                </span>
                <p className="mt-0.5 text-sm font-mono font-semibold text-slate-900 dark:text-slate-100 break-all">
                    {value}
                </p>
            </div>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={handleCopy}
                className="shrink-0 h-8 px-2.5 text-xs"
            >
                {copied ? (
                    <>
                        <Check className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                        Tersalin
                    </>
                ) : (
                    <>
                        <Copy className="h-3.5 w-3.5" />
                        Salin
                    </>
                )}
            </Button>
        </div>
    );
}

function SiakadAccountCard({ reg }) {
    if (!reg?.siakad_account) return null;

    return (
        <div className="rounded-xl border-2 border-sky-300 bg-sky-50/80 p-5 dark:border-sky-700 dark:bg-sky-950/50">
            <div className="flex flex-col gap-4">
                <div className="flex items-center gap-2 text-sky-950 dark:text-sky-100">
                    <UserCheck className="h-5 w-5 text-sky-600 dark:text-sky-400" />
                    <h4 className="font-bold">Informasi Akun SIAKAD Siswa</h4>
                </div>

                <div className="grid gap-3">
                    <CopyableField
                        icon={Mail}
                        label="Email"
                        value={reg.siakad_account.siakad_email}
                    />
                    <CopyableField
                        icon={KeyRound}
                        label="Password"
                        value={reg.siakad_account.default_password_format}
                    />
                </div>

                <p className="flex items-center gap-1.5 text-xs text-sky-800 dark:text-sky-300">
                    <Info className="h-3.5 w-3.5 shrink-0" />
                    Password dapat diganti setelah login pada Sistem Informasi Akademik.
                </p>
            </div>
        </div>
    );
}

export default function Dashboard({ registrations }) {
    const [revealedIds, setRevealedIds] = useState([]);
    const [transientBannerIds, setTransientBannerIds] = useState([]);
    const [announcementReg, setAnnouncementReg] = useState(null);
    const [isOpeningEnvelope, setIsOpeningEnvelope] = useState(false);

    useEffect(() => {
        if (!announcementReg) {
            setIsOpeningEnvelope(false);
            return;
        }
        setIsOpeningEnvelope(true);
        const timer = setTimeout(() => {
            setIsOpeningEnvelope(false);
        }, 750);
        return () => clearTimeout(timer);
    }, [announcementReg]);

    const handleRevealAnnouncement = (reg) => {
        setRevealedIds((prev) => (prev.includes(reg.id) ? prev : [...prev, reg.id]));
        setTransientBannerIds((prev) => (prev.includes(reg.id) ? prev : [...prev, reg.id]));
        setAnnouncementReg(reg);

        setTimeout(() => {
            setTransientBannerIds((prev) => prev.filter((id) => id !== reg.id));
        }, 6000);

        if (!reg.result_opened) {
            axios.post(`/pendaftaran/${reg.id}/buka-hasil`).catch(() => {
                // Tetap tampilkan di UI meskipun request gagal sementara
            });
        }
    };

    const isFinalStatus = (status) => status === 'diterima' || status === 'ditolak';

    return (
        <AppLayout title="Dashboard Orang Tua / Wali">
            <Head title="Dashboard Orang Tua" />

            <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-slate-600 dark:text-slate-400">
                    Pantau status pendaftaran calon siswa, jadwal wawancara, serta pengumuman hasil seleksi PPDB.
                </p>
                <Button asChild size="lg">
                    <Link href="/pendaftaran">Daftarkan Siswa</Link>
                </Button>
            </div>

            {registrations.length === 0 ? (
                <Card className="border-dashed">
                    <CardContent className="flex flex-col items-center justify-center py-14 text-center">
                        <h3 className="text-lg font-semibold text-slate-900 dark:text-slate-100">
                            Belum Ada Pendaftaran Siswa
                        </h3>
                        <p className="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
                            Silakan klik tombol <strong>Daftarkan Siswa</strong> untuk memulai proses PPDB jenjang Taman Penitipan Anak, Playgroup, TK, SD, SMP, atau SMA Putra Harapan Purwokerto.
                        </p>
                        <Button asChild className="mt-6">
                            <Link href="/pendaftaran">Mulai Pendaftaran Baru</Link>
                        </Button>
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-6">
                    {registrations.map((reg) => {
                        const final = isFinalStatus(reg.status);
                        const isRevealed = Boolean(reg.result_opened) || revealedIds.includes(reg.id);

                        return (
                            <Card key={reg.id} className="overflow-hidden">
                                <CardHeader className="border-b border-slate-100 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-900/70">
                                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-xs font-mono font-semibold text-sky-800 bg-sky-50 border border-sky-200 px-2 py-0.5 rounded dark:text-sky-200 dark:bg-sky-950/60 dark:border-sky-800">
                                                    {reg.registration_number}
                                                </span>
                                                <Badge variant="outline">
                                                    {reg.registration_type === 'alumni' ? 'Jalur Alumni Yayasan' : 'Jalur Siswa Baru'}
                                                </Badge>
                                                {reg.is_boarding && (
                                                    <Badge variant="info">Program Boarding</Badge>
                                                )}
                                            </div>
                                            <CardTitle className="mt-2 text-xl">{reg.full_name}</CardTitle>
                                            <CardDescription className="mt-1">
                                                Tujuan: <strong className="text-slate-700 dark:text-slate-200">{reg.unit_name}</strong>
                                                {reg.academic_year_name ? ` • ${reg.academic_year_name}` : ''}
                                            </CardDescription>
                                        </div>
                                        <div className="flex flex-col items-start sm:items-end gap-1">
                                            {final && !isRevealed ? (
                                                <Badge variant="info">Hasil Seleksi Tersedia</Badge>
                                            ) : (
                                                <StatusBadge status={reg.status} />
                                            )}
                                            <span className="text-xs text-slate-500 dark:text-slate-400">
                                                Terdaftar: {reg.created_at}
                                            </span>
                                        </div>
                                    </div>
                                </CardHeader>

                                <CardContent className="pt-5 space-y-4">
                                    {reg.status === 'menunggu_dihubungi' && (
                                        <Alert variant="warning">
                                            <AlertTitle>Menunggu Kontak dari Yayasan</AlertTitle>
                                            <AlertDescription>
                                                Pendaftaran Anda telah kami terima. Pihak Yayasan Pendidikan Putra Harapan akan segera menghubungi Anda melalui WhatsApp untuk membicarakan jadwal wawancara dan penentuan biaya pendidikan.
                                            </AlertDescription>
                                        </Alert>
                                    )}

                                    {reg.interview_schedule && !final && (
                                        <div className="rounded-xl border border-sky-200 bg-sky-50/70 p-4 dark:border-sky-800/70 dark:bg-sky-950/40">
                                            <div className="space-y-1 text-sm">
                                                <p className="font-semibold text-sky-950 dark:text-sky-100">Jadwal Wawancara</p>
                                                <p className="text-sky-900 dark:text-sky-200">
                                                    <strong>Waktu:</strong> {reg.interview_schedule.scheduled_at}
                                                </p>
                                                <p className="text-sky-900 dark:text-sky-200">
                                                    <strong>Lokasi / Tautan:</strong> {reg.interview_schedule.location_or_link}
                                                </p>
                                                {reg.interview_schedule.notes && (
                                                    <p className="text-sky-800 dark:text-sky-300 text-xs">
                                                        Catatan: {reg.interview_schedule.notes}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    )}

                                    {/* Gate Pengumuman Dramatis (muncul hanya sekali sebelum hasil dibuka) */}
                                    {final && !isRevealed && (
                                        <div className="relative overflow-hidden rounded-2xl border-2 border-sky-300 bg-gradient-to-br from-sky-600 via-sky-700 to-blue-900 p-6 text-white shadow-lg dark:border-sky-700">
                                            <div className="flex flex-col items-center text-center space-y-4">
                                                <div className="space-y-1.5 max-w-lg">
                                                    <p className="text-xs font-semibold uppercase tracking-widest text-sky-200">
                                                        Pengumuman Resmi PPDB
                                                    </p>
                                                    <h4 className="text-xl font-bold">
                                                        Hasil Seleksi Ananda {reg.full_name} Sudah Tersedia
                                                    </h4>
                                                    <p className="text-sm text-sky-100/90">
                                                        Silakan tekan tombol di bawah ini untuk melihat pengumuman kelulusan.
                                                    </p>
                                                </div>
                                                <Button
                                                    type="button"
                                                    size="lg"
                                                    onClick={() => handleRevealAnnouncement(reg)}
                                                    className="bg-amber-400 text-slate-950 font-bold hover:bg-amber-300 shadow-lg px-8 tracking-wide"
                                                >
                                                    HASIL SUDAH DITERIMA
                                                </Button>
                                            </div>
                                        </div>
                                    )}

                                    {/* Hasil Sudah Dibuka */}
                                    {final && isRevealed && (
                                        <div className="space-y-4">
                                            {reg.status === 'diterima' ? (
                                                <>
                                                    {transientBannerIds.includes(reg.id) && (
                                                        <Alert variant="success">
                                                            <AlertTitle>Selamat! Ananda Dinyatakan Lulus / Diterima</AlertTitle>
                                                            <AlertDescription>
                                                                Ananda diterima di <strong>{reg.unit_name}</strong>. Silakan simpan informasi akun SIAKAD di bawah ini.
                                                            </AlertDescription>
                                                        </Alert>
                                                    )}
                                                    <SiakadAccountCard reg={reg} />
                                                </>
                                            ) : (
                                                <Alert variant="destructive">
                                                    <AlertTitle>Hasil Seleksi: Belum Diterima</AlertTitle>
                                                    <AlertDescription>
                                                        Mohon maaf, Ananda <strong>{reg.full_name}</strong> belum dapat diterima pada seleksi kali ini. Terima kasih atas partisipasi Anda.
                                                    </AlertDescription>
                                                </Alert>
                                            )}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        );
                    })}
                </div>
            )}

            {/* Modal Pengumuman Dramatis */}
            <Dialog open={Boolean(announcementReg)} onOpenChange={(open) => !open && setAnnouncementReg(null)}>
                <DialogContent className="sm:max-w-2xl p-0 overflow-hidden border-0">
                    {announcementReg && (
                        <>
                            {isOpeningEnvelope ? (
                                <div className="bg-gradient-to-br from-sky-700 via-sky-800 to-blue-950 px-6 py-16 text-center text-white space-y-3">
                                    <DialogHeader className="sr-only">
                                        <DialogTitle>Membuka Pengumuman</DialogTitle>
                                        <DialogDescription>Sedang memuat hasil seleksi</DialogDescription>
                                    </DialogHeader>
                                    <p className="text-lg font-semibold tracking-wide animate-pulse">
                                        Membuka Pengumuman Hasil Seleksi...
                                    </p>
                                    <p className="text-xs text-sky-200">
                                        {announcementReg.registration_number} • {announcementReg.full_name}
                                    </p>
                                </div>
                            ) : announcementReg.status === 'diterima' ? (
                                <div>
                                    <div className="bg-gradient-to-br from-sky-600 via-sky-700 to-blue-900 px-6 py-8 text-center text-white">
                                        <p className="text-xs font-semibold uppercase tracking-widest text-amber-200">
                                            Pengumuman Kelulusan PPDB
                                        </p>
                                        <DialogHeader className="mt-2 items-center text-center">
                                            <DialogTitle className="text-2xl font-extrabold text-white">
                                                SELAMAT! ANANDA DINYATAKAN DITERIMA
                                            </DialogTitle>
                                            <DialogDescription className="text-sky-100 mt-1">
                                                Yayasan Pendidikan Putra Harapan Purwokerto
                                            </DialogDescription>
                                        </DialogHeader>
                                    </div>

                                    <div className="p-6 space-y-5 bg-white dark:bg-slate-900">
                                        <div className="rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950/60 p-4 text-sm space-y-2">
                                            <div className="flex justify-between gap-4">
                                                <span className="text-slate-500 dark:text-slate-400">Nomor Registrasi</span>
                                                <span className="font-mono font-semibold text-slate-900 dark:text-slate-100">
                                                    {announcementReg.registration_number}
                                                </span>
                                            </div>
                                            {announcementReg.nis && (
                                                <div className="flex justify-between gap-4">
                                                    <span className="text-slate-500 dark:text-slate-400">NIS (Nomor Induk Sekolah)</span>
                                                    <span className="font-mono font-semibold text-slate-900 dark:text-slate-100">
                                                        {announcementReg.nis}
                                                    </span>
                                                </div>
                                            )}
                                            <div className="flex justify-between gap-4">
                                                <span className="text-slate-500 dark:text-slate-400">Nama Lengkap</span>
                                                <span className="font-semibold text-slate-900 dark:text-slate-100 text-right">
                                                    {announcementReg.full_name}
                                                </span>
                                            </div>
                                            <div className="flex justify-between gap-4">
                                                <span className="text-slate-500 dark:text-slate-400">Diterima di Jenjang</span>
                                                <span className="font-semibold text-sky-700 dark:text-sky-400 text-right">
                                                    {announcementReg.unit_name}
                                                    {announcementReg.is_boarding ? ' (Boarding)' : ''}
                                                </span>
                                            </div>
                                        </div>

                                        <SiakadAccountCard reg={announcementReg} />

                                        <div className="flex justify-end">
                                            <Button type="button" onClick={() => setAnnouncementReg(null)}>
                                                Tutup Pengumuman
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                <div>
                                    <div className="bg-gradient-to-br from-rose-600 via-rose-700 to-red-900 px-6 py-8 text-center text-white">
                                        <p className="text-xs font-semibold uppercase tracking-widest text-rose-100">
                                            Pengumuman Hasil Seleksi PPDB
                                        </p>
                                        <DialogHeader className="mt-2 items-center text-center">
                                            <DialogTitle className="text-2xl font-bold text-white">
                                                ANANDA BELUM DAPAT DITERIMA
                                            </DialogTitle>
                                            <DialogDescription className="text-rose-100 mt-1">
                                                Yayasan Pendidikan Putra Harapan Purwokerto
                                            </DialogDescription>
                                        </DialogHeader>
                                    </div>

                                    <div className="p-6 space-y-5 bg-white dark:bg-slate-900">
                                        <p className="text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                                            Terima kasih telah mendaftarkan <strong>{announcementReg.full_name}</strong> pada <strong>{announcementReg.unit_name}</strong>. Mohon maaf, berdasarkan hasil seleksi, Ananda belum dapat diterima pada periode ini.
                                        </p>
                                        <div className="flex justify-end">
                                            <Button type="button" onClick={() => setAnnouncementReg(null)}>
                                                Tutup
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
