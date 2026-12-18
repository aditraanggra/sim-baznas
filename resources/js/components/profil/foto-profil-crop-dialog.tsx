import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { RotateCcw, ZoomIn, ZoomOut } from 'lucide-react';
import * as React from 'react';

interface FotoProfilCropDialogProps {
    open: boolean;
    file: File | null;
    mengunggah: boolean;
    onClose: () => void;
    onConfirm: (croppedFile: File) => void;
}

const STAGE_SIZE = 260;
const OUTPUT_SIZE = 512;
const MIN_ZOOM = 1;
const MAX_ZOOM = 3;

function clamp(val: number, min: number, max: number): number {
    return Math.min(Math.max(val, min), max);
}

export function FotoProfilCropDialog({ open, file, mengunggah, onClose, onConfirm }: FotoProfilCropDialogProps) {
    const imgRef = React.useRef<HTMLImageElement>(null);
    const dragRef = React.useRef<{
        pointerId: number;
        startX: number;
        startY: number;
        originX: number;
        originY: number;
    } | null>(null);

    const [previewUrl, setPreviewUrl] = React.useState<string | null>(null);
    const [naturalSize, setNaturalSize] = React.useState<{ width: number; height: number } | null>(null);
    const [zoom, setZoom] = React.useState<number>(1);
    const [offset, setOffset] = React.useState<{ x: number; y: number }>({ x: 0, y: 0 });
    const [galatLokal, setGalatLokal] = React.useState<string | null>(null);

    React.useEffect(() => {
        if (!file) {
            setPreviewUrl(null);
            setNaturalSize(null);
            setZoom(1);
            setOffset({ x: 0, y: 0 });
            setGalatLokal(null);
            return;
        }

        const url = URL.createObjectURL(file);
        setPreviewUrl(url);
        setNaturalSize(null);
        setZoom(1);
        setOffset({ x: 0, y: 0 });
        setGalatLokal(null);

        return () => {
            URL.revokeObjectURL(url);
        };
    }, [file]);

    const hitungDimensi = React.useCallback(
        (ukuran: { width: number; height: number } | null, faktorZoom: number) => {
            if (!ukuran || ukuran.width <= 0 || ukuran.height <= 0) {
                return {
                    displayW: STAGE_SIZE,
                    displayH: STAGE_SIZE,
                    maxOffsetX: 0,
                    maxOffsetY: 0,
                };
            }

            const baseScale = Math.max(STAGE_SIZE / ukuran.width, STAGE_SIZE / ukuran.height);
            const displayW = ukuran.width * baseScale * faktorZoom;
            const displayH = ukuran.height * baseScale * faktorZoom;

            return {
                displayW,
                displayH,
                maxOffsetX: Math.max(0, (displayW - STAGE_SIZE) / 2),
                maxOffsetY: Math.max(0, (displayH - STAGE_SIZE) / 2),
            };
        },
        [],
    );

    const { displayW, displayH, maxOffsetX, maxOffsetY } = hitungDimensi(naturalSize, zoom);

    const hitungOffsetAwal = React.useCallback(
        (width: number, height: number) => {
            const dim = hitungDimensi({ width, height }, 1);
            return {
                x: 0,
                y: height > width ? dim.maxOffsetY * 0.5 : 0,
            };
        },
        [hitungDimensi],
    );

    const tanganiMuatGambar = (e: React.SyntheticEvent<HTMLImageElement>) => {
        const img = e.currentTarget;
        const width = img.naturalWidth;
        const height = img.naturalHeight;

        setNaturalSize({ width, height });
        setZoom(1);
        setOffset(hitungOffsetAwal(width, height));
        setGalatLokal(null);
    };

    const ubahZoom = (nilaiBaru: number) => {
        const zoomTerjepit = clamp(Number(nilaiBaru.toFixed(2)), MIN_ZOOM, MAX_ZOOM);
        const dim = hitungDimensi(naturalSize, zoomTerjepit);

        setZoom(zoomTerjepit);
        setOffset((prev) => ({
            x: clamp(prev.x, -dim.maxOffsetX, dim.maxOffsetX),
            y: clamp(prev.y, -dim.maxOffsetY, dim.maxOffsetY),
        }));
    };

    const aturUlang = () => {
        if (!naturalSize) return;
        setZoom(1);
        setOffset(hitungOffsetAwal(naturalSize.width, naturalSize.height));
    };

    const tanganiPointerDown = (e: React.PointerEvent<HTMLDivElement>) => {
        if (!naturalSize || mengunggah) return;
        e.currentTarget.setPointerCapture(e.pointerId);
        dragRef.current = {
            pointerId: e.pointerId,
            startX: e.clientX,
            startY: e.clientY,
            originX: offset.x,
            originY: offset.y,
        };
    };

    const tanganiPointerMove = (e: React.PointerEvent<HTMLDivElement>) => {
        if (!dragRef.current || dragRef.current.pointerId !== e.pointerId) return;
        const dx = e.clientX - dragRef.current.startX;
        const dy = e.clientY - dragRef.current.startY;

        setOffset({
            x: clamp(dragRef.current.originX + dx, -maxOffsetX, maxOffsetX),
            y: clamp(dragRef.current.originY + dy, -maxOffsetY, maxOffsetY),
        });
    };

    const akhiriDrag = (e: React.PointerEvent<HTMLDivElement>) => {
        if (!dragRef.current || dragRef.current.pointerId !== e.pointerId) return;
        if (e.currentTarget.hasPointerCapture(e.pointerId)) {
            e.currentTarget.releasePointerCapture(e.pointerId);
        }
        dragRef.current = null;
    };

    const tanganiSimpan = () => {
        if (!imgRef.current || !naturalSize || mengunggah) return;

        const canvas = document.createElement('canvas');
        canvas.width = OUTPUT_SIZE;
        canvas.height = OUTPUT_SIZE;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            setGalatLokal('Peramban tidak mendukung pemrosesan gambar.');
            return;
        }

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);

        const ratio = OUTPUT_SIZE / STAGE_SIZE;
        const drawW = displayW * ratio;
        const drawH = displayH * ratio;
        const drawX = (OUTPUT_SIZE - drawW) / 2 + offset.x * ratio;
        const drawY = (OUTPUT_SIZE - drawH) / 2 + offset.y * ratio;

        ctx.drawImage(imgRef.current, drawX, drawY, drawW, drawH);

        canvas.toBlob(
            (blob) => {
                if (!blob) {
                    setGalatLokal('Gagal memproses hasil potongan foto. Silakan coba lagi.');
                    return;
                }
                const berkasHasil = new File([blob], 'foto-profil.jpg', { type: 'image/jpeg' });
                onConfirm(berkasHasil);
            },
            'image/jpeg',
            0.92,
        );
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(terbuka) => {
                if (!terbuka && !mengunggah) {
                    onClose();
                }
            }}
        >
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Sesuaikan Foto Profil</DialogTitle>
                    <DialogDescription>
                        Geser dan perbesar foto agar wajah berada tepat di tengah bingkai lingkaran rasio 1:1.
                    </DialogDescription>
                </DialogHeader>

                <div className="flex flex-col items-center gap-4 py-1">
                    <div
                        role="application"
                        aria-label="Area penyesuaian posisi foto profil"
                        onPointerDown={tanganiPointerDown}
                        onPointerMove={tanganiPointerMove}
                        onPointerUp={akhiriDrag}
                        onPointerCancel={akhiriDrag}
                        className="bg-muted border-border relative h-[260px] w-[260px] cursor-grab touch-none overflow-hidden rounded-xl border active:cursor-grabbing"
                    >
                        {previewUrl && (
                            <img
                                ref={imgRef}
                                src={previewUrl}
                                alt="Pratinjau foto profil"
                                onLoad={tanganiMuatGambar}
                                onError={() => setGalatLokal('Berkas gambar tidak dapat dimuat.')}
                                draggable={false}
                                className="pointer-events-none absolute max-w-none select-none"
                                style={{
                                    width: `${displayW}px`,
                                    height: `${displayH}px`,
                                    left: '50%',
                                    top: '50%',
                                    transform: `translate(calc(-50% + ${offset.x}px), calc(-50% + ${offset.y}px))`,
                                }}
                            />
                        )}

                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 rounded-full border-2 border-white/90"
                            style={{ boxShadow: '0 0 0 9999px rgba(15, 23, 42, 0.55)' }}
                        />
                    </div>

                    <div className="flex w-full max-w-[280px] items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            disabled={zoom <= MIN_ZOOM || !naturalSize || mengunggah}
                            onClick={() => ubahZoom(zoom - 0.15)}
                            aria-label="Perkecil gambar"
                            className="border-border-strong h-9 w-9 shrink-0"
                        >
                            <ZoomOut className="h-4 w-4" aria-hidden="true" />
                        </Button>

                        <input
                            type="range"
                            min={MIN_ZOOM}
                            max={MAX_ZOOM}
                            step={0.05}
                            value={zoom}
                            disabled={!naturalSize || mengunggah}
                            onChange={(e) => ubahZoom(parseFloat(e.target.value))}
                            aria-label="Perbesaran foto profil"
                            className="accent-primary h-2 w-full cursor-pointer"
                        />

                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            disabled={zoom >= MAX_ZOOM || !naturalSize || mengunggah}
                            onClick={() => ubahZoom(zoom + 0.15)}
                            aria-label="Perbesar gambar"
                            className="border-border-strong h-9 w-9 shrink-0"
                        >
                            <ZoomIn className="h-4 w-4" aria-hidden="true" />
                        </Button>

                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            disabled={!naturalSize || mengunggah}
                            onClick={aturUlang}
                            aria-label="Atur ulang posisi foto"
                            title="Atur ulang posisi"
                            className="h-9 w-9 shrink-0"
                        >
                            <RotateCcw className="h-4 w-4" aria-hidden="true" />
                        </Button>
                    </div>

                    <p className="text-muted-foreground text-center text-xs">
                        Hasil akhir disimpan dalam ukuran persegi 512 × 512 piksel.
                    </p>

                    {galatLokal && (
                        <p role="alert" className="text-destructive text-center text-xs font-medium">
                            {galatLokal}
                        </p>
                    )}
                </div>

                <DialogFooter className="gap-2 sm:gap-0">
                    <Button type="button" variant="outline" onClick={onClose} disabled={mengunggah} className="border-border-strong h-10 sm:h-9">
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={tanganiSimpan}
                        disabled={!naturalSize || mengunggah}
                        className="h-10 sm:h-9"
                    >
                        {mengunggah ? 'Menyimpan...' : 'Simpan Foto'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
