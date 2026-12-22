import { Badge } from '@/components/ui/badge';

const STATUS_MAP = {
    menunggu_dihubungi: {
        label: 'Menunggu Dihubungi',
        variant: 'warning',
    },
    terjadwal_wawancara: {
        label: 'Terjadwal Wawancara',
        variant: 'info',
    },
    diterima: {
        label: 'Lulus / Diterima',
        variant: 'default',
    },
    ditolak: {
        label: 'Tidak Diterima',
        variant: 'destructive',
    },
};

export function StatusBadge({ status }) {
    const config = STATUS_MAP[status] ?? {
        label: status,
        variant: 'secondary',
    };

    return <Badge variant={config.variant}>{config.label}</Badge>;
}
