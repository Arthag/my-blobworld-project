import { Head } from '@inertiajs/react';

interface WelcomeProps {
    appName: string;
    laravelVersion: string;
    phpVersion: string;
}

export default function Welcome({ appName, laravelVersion, phpVersion }: WelcomeProps) {
    return (
        <>
            <Head title="Welcome" />
            <main className="flex min-h-screen flex-col items-center justify-center gap-4 bg-amber-50 text-stone-800">
                <h1 className="text-5xl font-bold">{appName}</h1>
                <p className="text-lg">Collect, raise and breed Blobs.</p>
                <p className="text-sm text-stone-500">
                    Laravel {laravelVersion} · PHP {phpVersion} · Inertia + React + TypeScript
                </p>
            </main>
        </>
    );
}
