import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { CheckCircle2, LayoutDashboard, MessageCircle, PlusCircle } from 'lucide-react';

export default function RegistrationSuccess({ registration }) {
    return (
        <AppLayout>
            <Head title="Pendaftaran Berhasil" />

            <div className="mx-auto max-w-2xl">
                <Card className="overflow-hidden border-sky-200 dark:border-sky-800 shadow-sm">
                    <CardHeader className="bg-sky-600 dark:bg-sky-700 text-white text-center py-8">
                        <div className="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-white/15">
                            <CheckCircle2 className="h-8 w-8 text-white" />
                        </div>
                        <CardTitle className="text-2xl text-white">Pendaftaran Berhasil Dikirim!</CardTitle>
                        <p className="mt-1 text-sm text-sky-100">
                            Nomor Registrasi: <strong className="font-mono">{registration.registration_number}</strong>
                        </p>
                    </CardHeader>

                    <CardContent className="p-6 sm:p-8 space-y-6">
                        <div className="rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950/60 p-4 text-sm space-y-2">
                            <div className="flex justify-between gap-4">
                                <span className="text-slate-500 dark:text-slate-400">Nama Calon Siswa</span>
                                <span className="font-semibold text-slate-900 dark:text-slate-100 text-right">{registration.full_name}</span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-slate-500 dark:text-slate-400">Jenjang / Unit Tujuan</span>
                                <span className="font-semibold text-slate-900 dark:text-slate-100 text-right">
                                    {registration.unit_name}
                                    {registration.is_boarding ? ' (Boarding)' : ''}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-slate-500 dark:text-slate-400">Jalur Pendaftaran</span>
                                <span className="font-semibold text-slate-900 dark:text-slate-100 text-right">
                                    {registration.registration_type === 'alumni' ? 'Alumni Yayasan Putra Harapan' : 'Siswa Baru'}
                                </span>
                            </div>
                            {registration.academic_year_name && (
                                <div className="flex justify-between gap-4">
                                    <span className="text-slate-500 dark:text-slate-400">Tahun Ajaran</span>
                                    <span className="font-semibold text-slate-900 dark:text-slate-100 text-right">
                                        {registration.academic_year_name}
                                    </span>
                                </div>
                            )}
                        </div>

                        <Alert variant="info" className="p-5">
                            <div className="flex items-start gap-3.5">
                                <MessageCircle className="h-5 w-5 text-sky-700 dark:text-sky-400 mt-0.5 shrink-0" />
                                <div className="space-y-2">
                                    <AlertTitle className="mb-0 text-base">
                                        Informasi Tindak Lanjut via WhatsApp
                                    </AlertTitle>
                                    <AlertDescription className="space-y-2 leading-relaxed">
                                        <p>
                                            Terima kasih telah mendaftarkan putra/putri Anda.
                                        </p>
                                        <p>
                                            <strong>Pihak Yayasan Pendidikan Putra Harapan</strong> akan menghubungi Anda melalui WhatsApp untuk membicarakan:
                                        </p>
                                        <ul className="list-disc pl-5 space-y-1">
                                            <li>Penentuan jadwal wawancara</li>
                                            <li>Informasi &amp; penentuan biaya pendidikan</li>
                                        </ul>
                                    </AlertDescription>
                                </div>
                            </div>
                        </Alert>

                        <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <Button variant="outline" asChild>
                                <Link href="/pendaftaran">
                                    <PlusCircle className="h-4 w-4" />
                                    Daftarkan Anak Lainnya
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/dashboard">
                                    <LayoutDashboard className="h-4 w-4" />
                                    Kembali ke Dashboard Orang Tua
                                </Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
