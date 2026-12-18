import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

export default function SettingsLayout({ children }: { children: React.ReactNode }) {
    return (
        <div className="mx-auto w-full max-w-4xl px-4 py-6 sm:px-6">
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <Heading title="Pengaturan Akun" description="Kelola kata sandi, keamanan dua faktor, dan preferensi tampilan Anda." />
                <Button asChild variant="outline" size="sm" className="border-border-strong h-11 gap-1.5 sm:h-9">
                    <Link href="/profil">
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                        <span>Kembali ke Profil Saya</span>
                    </Link>
                </Button>
            </div>

            <div className="bg-card border-border rounded-2xl border p-5 shadow-xs sm:p-6">
                <section className="max-w-xl space-y-8">{children}</section>
            </div>
        </div>
    );
}
