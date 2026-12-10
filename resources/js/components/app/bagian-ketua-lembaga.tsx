import { InputNIK } from '@/components/app/input-nik';
import { Combobox } from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import * as React from 'react';

export interface WilayahKecamatanOpsi {
    id: number;
    nama: string;
}

export interface WilayahDesaOpsi {
    id: number;
    nama: string;
    kecamatan_id: number;
    kecamatan: string | null;
}

export interface DataKetuaLembaga {
    penanggung_jawab: string;
    nik_pj: string;
    jenis_kelamin_pj: string;
    alamat_pj: string;
    kecamatan_pj_id: string;
    desa_pj_id: string;
}

export interface BagianKetuaLembagaProps {
    idPrefix: string;
    value: DataKetuaLembaga;
    onChange: (patch: Partial<DataKetuaLembaga>) => void;
    kecamatanList: WilayahKecamatanOpsi[];
    desaList: WilayahDesaOpsi[];
    errors?: Partial<Record<keyof DataKetuaLembaga, string>>;
    nikPjMaskedSebelumnya?: string | null;
}

export function BagianKetuaLembaga({
    idPrefix,
    value,
    onChange,
    kecamatanList,
    desaList,
    errors = {},
    nikPjMaskedSebelumnya = null,
}: BagianKetuaLembagaProps) {
    const desaTersedia = React.useMemo(() => {
        if (!value.kecamatan_pj_id) {
            return desaList;
        }
        return desaList.filter((d) => String(d.kecamatan_id) === value.kecamatan_pj_id);
    }, [desaList, value.kecamatan_pj_id]);

    return (
        <div className="border-border bg-surface-subtle/60 space-y-3 rounded-xl border p-4">
            <div>
                <h4 className="text-foreground text-xs font-semibold tracking-wide uppercase">
                    Data Ketua / Penanggung Jawab Lembaga
                </h4>
                <p className="text-muted-foreground mt-0.5 text-xs">
                    Identitas pimpinan atau penanggung jawab resmi lembaga pengaju/penerima.
                </p>
            </div>

            <div className="grid gap-3 sm:grid-cols-2">
                <div className="space-y-1.5">
                    <Label htmlFor={`${idPrefix}-pj-nama`}>Nama Ketua / Penanggung Jawab</Label>
                    <Input
                        id={`${idPrefix}-pj-nama`}
                        value={value.penanggung_jawab}
                        onChange={(e) => onChange({ penanggung_jawab: e.target.value })}
                        placeholder="Nama lengkap ketua atau penanggung jawab..."
                        className="h-9"
                    />
                    {errors.penanggung_jawab && (
                        <p role="alert" className="text-destructive text-xs font-medium">
                            {errors.penanggung_jawab}
                        </p>
                    )}
                </div>

                <InputNIK
                    id={`${idPrefix}-pj-nik`}
                    label="NIK Ketua / Penanggung Jawab"
                    value={value.nik_pj}
                    onChange={(nik) => onChange({ nik_pj: nik })}
                    error={errors.nik_pj}
                    helperText={nikPjMaskedSebelumnya && !value.nik_pj ? `Tersimpan: ${nikPjMaskedSebelumnya}` : undefined}
                />

                <div className="space-y-1.5">
                    <Label htmlFor={`${idPrefix}-pj-jk`}>Jenis Kelamin Ketua / PJ</Label>
                    <Select
                        value={value.jenis_kelamin_pj || 'kosong'}
                        onValueChange={(v) => onChange({ jenis_kelamin_pj: v === 'kosong' ? '' : v })}
                    >
                        <SelectTrigger id={`${idPrefix}-pj-jk`} className="h-9">
                            <SelectValue placeholder="Pilih jenis kelamin..." />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="kosong">Belum dipilih</SelectItem>
                            <SelectItem value="L">Laki-laki</SelectItem>
                            <SelectItem value="P">Perempuan</SelectItem>
                        </SelectContent>
                    </Select>
                    {errors.jenis_kelamin_pj && (
                        <p role="alert" className="text-destructive text-xs font-medium">
                            {errors.jenis_kelamin_pj}
                        </p>
                    )}
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor={`${idPrefix}-pj-kec`}>Kecamatan Ketua / PJ</Label>
                    <Select
                        value={value.kecamatan_pj_id || 'semua'}
                        onValueChange={(v) =>
                            onChange({
                                kecamatan_pj_id: v === 'semua' ? '' : v,
                                desa_pj_id: '',
                            })
                        }
                    >
                        <SelectTrigger id={`${idPrefix}-pj-kec`} className="h-9">
                            <SelectValue placeholder="Pilih kecamatan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="semua">Semua Kecamatan</SelectItem>
                            {kecamatanList.map((k) => (
                                <SelectItem key={k.id} value={String(k.id)}>
                                    {k.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor={`${idPrefix}-pj-desa`}>Kelurahan / Desa Ketua / PJ</Label>
                    <Combobox
                        id={`${idPrefix}-pj-desa`}
                        value={value.desa_pj_id}
                        onChange={(v) => {
                            const d = desaList.find((item) => String(item.id) === v);
                            onChange({
                                desa_pj_id: v,
                                kecamatan_pj_id: d ? String(d.kecamatan_id) : value.kecamatan_pj_id,
                            });
                        }}
                        placeholder="Pilih desa/kelurahan..."
                        options={desaTersedia.map((d) => ({
                            value: String(d.id),
                            label: d.nama,
                            sublabel: d.kecamatan ?? undefined,
                        }))}
                    />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor={`${idPrefix}-pj-alamat`}>Alamat Ketua / PJ (Jalan / Kampung / Gang)</Label>
                    <Input
                        id={`${idPrefix}-pj-alamat`}
                        value={value.alamat_pj}
                        onChange={(e) => onChange({ alamat_pj: e.target.value })}
                        placeholder="Jl. / Kp. / Gg. / RT / RW..."
                        className="h-9"
                    />
                    {errors.alamat_pj && (
                        <p role="alert" className="text-destructive text-xs font-medium">
                            {errors.alamat_pj}
                        </p>
                    )}
                </div>
            </div>
        </div>
    );
}
