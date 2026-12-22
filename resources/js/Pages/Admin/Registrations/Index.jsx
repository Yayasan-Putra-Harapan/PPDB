import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select } from '@/components/ui/select';
import { Badge } from '@/components/ui/badge';
import { StatusBadge } from '@/components/StatusBadge';
import { InterviewSchedulePicker } from '@/components/InterviewSchedulePicker';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { CalendarPlus, CheckCircle2, Eye, MessageCircle, Search, XCircle } from 'lucide-react';

export default function Index({ registrations, stats, filters }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const [statusFilter, setStatusFilter] = useState(filters.status ?? 'all');
    const [scheduleTarget, setScheduleTarget] = useState(null);

    const scheduleForm = useForm({
        scheduled_at: '',
        location_or_link: '',
        notes: '',
    });

    const handleFilter = (e) => {
        e.preventDefault();
        router.get(
            '/admin/pendaftar',
            { q: search, status: statusFilter },
            { preserveState: true, replace: true }
        );
    };

    const openScheduleModal = (reg) => {
        scheduleForm.reset();
        setScheduleTarget(reg);
    };

    const submitSchedule = (e) => {
        e.preventDefault();
        if (!scheduleTarget) return;

        scheduleForm.post(`/admin/pendaftar/${scheduleTarget.id}/jadwal-wawancara`, {
            onSuccess: () => setScheduleTarget(null),
        });
    };

    const handleAccept = (reg) => {
        if (!confirm(`Tetapkan ${reg.full_name} sebagai LULUS / DITERIMA dan buat akun SIAKAD otomatis?`)) {
            return;
        }
        router.post(`/admin/pendaftar/${reg.id}/terima`);
    };

    const handleReject = (reg) => {
        if (!confirm(`Yakin ingin menandai pendaftar ${reg.full_name} sebagai Tidak Diterima?`)) {
            return;
        }
        router.post(`/admin/pendaftar/${reg.id}/tolak`);
    };

    return (
        <AppLayout title="Dashboard Admin PPDB — Daftar Pendaftar">
            <Head title="Admin PPDB - Daftar Pendaftar" />

            {/* Summary Stats */}
            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {[
                    { label: 'Total Pendaftar', value: stats.total, tone: 'text-slate-900 dark:text-slate-100' },
                    { label: 'Menunggu Dihubungi', value: stats.menunggu_dihubungi, tone: 'text-amber-700 dark:text-amber-400' },
                    { label: 'Terjadwal Wawancara', value: stats.terjadwal_wawancara, tone: 'text-sky-700 dark:text-sky-400' },
                    { label: 'Lulus / Diterima', value: stats.diterima, tone: 'text-sky-600 dark:text-sky-300' },
                ].map((stat) => (
                    <Card key={stat.label}>
                        <CardContent className="p-5">
                            <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{stat.label}</p>
                            <p className={`mt-1 text-3xl font-bold ${stat.tone}`}>{stat.value}</p>
                        </CardContent>
                    </Card>
                ))}
            </div>

            {/* Filter Bar */}
            <Card className="mb-6">
                <CardContent className="p-4">
                    <form onSubmit={handleFilter} className="flex flex-col gap-3 sm:flex-row">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-3 h-4 w-4 text-slate-400" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari nama siswa, nomor registrasi, asal sekolah, atau no. WA..."
                                className="pl-9"
                            />
                        </div>
                        <Select
                            value={statusFilter}
                            onChange={(e) => setStatusFilter(e.target.value)}
                            className="sm:w-56"
                        >
                            <option value="all">Semua Status</option>
                            <option value="menunggu_dihubungi">Menunggu Dihubungi</option>
                            <option value="terjadwal_wawancara">Terjadwal Wawancara</option>
                            <option value="diterima">Lulus / Diterima</option>
                            <option value="ditolak">Tidak Diterima</option>
                        </Select>
                        <Button type="submit">Filter</Button>
                    </form>
                </CardContent>
            </Card>

            {/* Registrations Table */}
            <Card>
                <CardHeader className="border-b border-slate-100 dark:border-slate-800">
                    <CardTitle>Data Calon Siswa Terdaftar</CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400">
                                <tr>
                                    <th className="px-4 py-3 font-semibold">Pendaftar</th>
                                    <th className="px-4 py-3 font-semibold">Jenjang Tujuan</th>
                                    <th className="px-4 py-3 font-semibold">Orang Tua & WhatsApp</th>
                                    <th className="px-4 py-3 font-semibold">Jadwal Wawancara</th>
                                    <th className="px-4 py-3 font-semibold min-w-[270px]">Status</th>
                                    <th className="px-4 py-3 font-semibold text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {registrations.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                            Belum ada data pendaftar yang sesuai filter.
                                        </td>
                                    </tr>
                                ) : (
                                    registrations.data.map((reg) => (
                                        <tr key={reg.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                            <td className="px-4 py-3.5 align-top">
                                                <p className="font-mono text-xs font-semibold text-sky-700 dark:text-sky-400">
                                                    {reg.registration_number}
                                                </p>
                                                <p className="font-semibold text-slate-900 dark:text-slate-100">{reg.full_name}</p>
                                                <div className="mt-1 flex flex-wrap gap-1">
                                                    <Badge variant="outline" className="text-[11px]">
                                                        {reg.registration_type === 'alumni' ? 'Alumni' : 'Siswa Baru'}
                                                    </Badge>
                                                    {reg.academic_score && (
                                                        <Badge variant="secondary" className="text-[11px]">
                                                            C1: {reg.academic_score}
                                                        </Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3.5 align-top">
                                                <p className="font-medium text-slate-800 dark:text-slate-200">{reg.unit_name}</p>
                                                {reg.is_boarding && (
                                                    <Badge variant="info" className="mt-1">Boarding</Badge>
                                                )}
                                                <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                    Asal: {reg.previous_school}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3.5 align-top">
                                                <p className="font-medium text-slate-800 dark:text-slate-200">{reg.parent_name}</p>
                                                <p className="text-xs text-slate-500 dark:text-slate-400">{reg.parent_phone || '-'}</p>
                                                {reg.whatsapp_url && (
                                                    <Button
                                                        asChild
                                                        variant="whatsapp"
                                                        size="sm"
                                                        className="mt-1.5 h-7 px-2.5 text-xs"
                                                    >
                                                        <a
                                                            href={reg.whatsapp_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                        >
                                                            <MessageCircle className="h-3.5 w-3.5" />
                                                            Chat WA
                                                        </a>
                                                    </Button>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 align-top">
                                                {reg.interview_schedule ? (
                                                    <div className="text-xs">
                                                        <p className="font-semibold text-slate-800 dark:text-slate-200">
                                                            {reg.interview_schedule.scheduled_at}
                                                        </p>
                                                        <p className="text-slate-500 dark:text-slate-400">
                                                            {reg.interview_schedule.location_or_link}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-slate-400 dark:text-slate-500">Belum dijadwalkan</span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 align-top min-w-[270px]">
                                                <StatusBadge status={reg.status} />
                                                {reg.siakad_email && (
                                                    <p className="mt-1.5 font-mono text-[11px] text-sky-700 dark:text-sky-300 whitespace-nowrap">
                                                        {reg.siakad_email}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="px-4 py-3.5 align-top text-center">
                                                <div className="inline-flex flex-wrap justify-center gap-1.5">
                                                    <Button asChild variant="outline" size="sm">
                                                        <Link href={`/admin/pendaftar/${reg.id}`}>
                                                            <Eye className="h-3.5 w-3.5" />
                                                            Detail
                                                        </Link>
                                                    </Button>
                                                    {reg.status !== 'diterima' && reg.status !== 'ditolak' && (
                                                        <>
                                                            <Button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                onClick={() => openScheduleModal(reg)}
                                                            >
                                                                <CalendarPlus className="h-3.5 w-3.5" />
                                                                Jadwal
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                size="sm"
                                                                onClick={() => handleAccept(reg)}
                                                            >
                                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                                                Terima
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="destructive"
                                                                size="sm"
                                                                onClick={() => handleReject(reg)}
                                                            >
                                                                <XCircle className="h-3.5 w-3.5" />
                                                                Tolak
                                                            </Button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {registrations.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800 px-4 py-3 text-xs">
                            <span className="text-slate-500 dark:text-slate-400">
                                Menampilkan {registrations.from ?? 0}–{registrations.to ?? 0} dari {registrations.total} data
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {registrations.links.map((link, idx) => (
                                    <Button
                                        key={idx}
                                        variant={link.active ? 'default' : 'outline'}
                                        size="sm"
                                        disabled={!link.url}
                                        onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </CardContent>
            </Card>

            {/* Modal Catat Jadwal Wawancara */}
            <Dialog open={Boolean(scheduleTarget)} onOpenChange={(open) => !open && setScheduleTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Catat Jadwal Wawancara</DialogTitle>
                        <DialogDescription>
                            Calon siswa: <strong>{scheduleTarget?.full_name}</strong> ({scheduleTarget?.registration_number})
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitSchedule} className="space-y-4">
                        <InterviewSchedulePicker
                            value={scheduleForm.data.scheduled_at}
                            onChange={(val) => scheduleForm.setData('scheduled_at', val)}
                            error={scheduleForm.errors.scheduled_at}
                        />

                        <div className="space-y-1.5">
                            <Label htmlFor="location_or_link">Lokasi / Link Wawancara *</Label>
                            <Input
                                id="location_or_link"
                                value={scheduleForm.data.location_or_link}
                                onChange={(e) => scheduleForm.setData('location_or_link', e.target.value)}
                                placeholder="Contoh: Ruang Tamu Gedung Utama / Link Zoom"
                                required
                            />
                            {scheduleForm.errors.location_or_link && (
                                <p className="text-xs text-rose-600">{scheduleForm.errors.location_or_link}</p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="notes">Catatan Tambahan</Label>
                            <Textarea
                                id="notes"
                                value={scheduleForm.data.notes}
                                onChange={(e) => scheduleForm.setData('notes', e.target.value)}
                                placeholder="Misal: Membawa rapor asli & fotokopi KK"
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setScheduleTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={scheduleForm.processing}>
                                {scheduleForm.processing ? 'Menyimpan...' : 'Simpan Jadwal'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
