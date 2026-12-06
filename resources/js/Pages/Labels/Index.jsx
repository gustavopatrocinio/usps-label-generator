import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Index({ labels }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold">My labels</h2>
                    <Link href={route('labels.create')} className="rounded-md bg-gray-800 px-4 py-2 text-white">
                        New label
                    </Link>
                </div>
            }
        >
            <Head title="My labels" />
            <div className="mx-auto max-w-5xl py-8 px-4">
                <div className="overflow-hidden rounded-lg bg-white shadow">
                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                        <thead className="bg-gray-50 text-left">
                            <tr>
                                <th className="px-4 py-3">Date</th>
                                <th className="px-4 py-3">Recipient</th>
                                <th className="px-4 py-3">Service</th>
                                <th className="px-4 py-3">Cost</th>
                                <th className="px-4 py-3">Tracking</th>
                                <th className="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {labels.data.length === 0 && (
                                <tr><td colSpan="6" className="px-4 py-6 text-center text-gray-500">No labels yet.</td></tr>
                            )}
                            {labels.data.map((l) => (
                                <tr key={l.id}>
                                    <td className="px-4 py-3">{new Date(l.created_at).toLocaleString()}</td>
                                    <td className="px-4 py-3">{l.to_address?.name}</td>
                                    <td className="px-4 py-3">{l.carrier} {l.service}</td>
                                    <td className="px-4 py-3">${l.rate}</td>
                                    <td className="px-4 py-3">{l.tracking_code}</td>
                                    <td className="px-4 py-3">
                                        <Link href={route('labels.show', l.id)} className="text-indigo-600">View</Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <div className="mt-4 flex justify-between text-sm">
                    {labels.links?.prev ? <Link href={labels.links.prev}>Previous</Link> : <span />}
                    {labels.links?.next ? <Link href={labels.links.next}>Next</Link> : <span />}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}