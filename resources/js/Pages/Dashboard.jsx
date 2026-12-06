import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Dashboard() {
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">Dashboard</h2>}>
            <Head title="Dashboard" />
            <div className="mx-auto max-w-4xl px-4 py-8">
                <div className="rounded-lg bg-white p-8 shadow">
                    <h3 className="text-lg font-semibold">Ship a package</h3>
                    <p className="mt-1 text-gray-600">
                        Generate a USPS label with your EasyPost test key, then print it or find it later in your history.
                    </p>
                    <div className="mt-6 flex gap-3">
                        <Link href={route('labels.create')} className="rounded-md bg-gray-800 px-4 py-2 text-white">
                            New label
                        </Link>
                        <Link href={route('labels.index')} className="rounded-md border px-4 py-2">
                            My labels
                        </Link>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}