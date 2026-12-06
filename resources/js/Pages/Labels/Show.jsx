import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const Address = ({ title, a }) => (
    <div>
        <h3 className="font-semibold">{title}</h3>
        <p>{a.name}</p>
        <p>{a.street1}{a.street2 ? `, ${a.street2}` : ''}</p>
        <p>{a.city}, {a.state} {a.zip}</p>
    </div>
);

export default function Show({ label }) {

    const printLabel = () => {
        const w = window.open('', '_blank', 'width=600,height=800');
        if (!w) return;
    
        const img = w.document.createElement('img');
        img.style.cssText = 'width:4in;display:block';
        img.onload = () => {
            w.focus();
            w.print();
        };
        img.src = label.label_url;
    
        w.document.body.style.margin = '0';
        w.document.body.appendChild(img);
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">Label #{label.id}</h2>}>
            <Head title={`Label #${label.id}`} />
            <div className="mx-auto max-w-4xl space-y-6 py-8 px-4">
                <div className="flex gap-3 print:hidden">
                    <button onClick={printLabel} className="rounded-md bg-gray-800 px-4 py-2 text-white">
                        Print label
                    </button>
                    <a href={label.label_url} target="_blank" rel="noreferrer"
                        className="rounded-md border px-4 py-2">Open original</a>
                    <Link href={route('labels.index')} className="px-4 py-2">Back</Link>
                </div>

                <div className="print-area rounded-lg bg-white p-4 shadow">
                    <img src={label.label_url} alt={`USPS label ${label.tracking_code}`} className="mx-auto max-w-md" />
                </div>

                <div className="grid gap-4 rounded-lg bg-white p-6 text-sm shadow md:grid-cols-2 print:hidden">
                    <Address title="From" a={label.from_address} />
                    <Address title="To" a={label.to_address} />
                    <div>
                        <h3 className="font-semibold">Service</h3>
                        <p>{label.carrier} {label.service}, ${label.rate} {label.currency}</p>
                        <p>Tracking: {label.tracking_code}</p>
                    </div>
                    <div>
                        <h3 className="font-semibold">Package</h3>
                        <p>{label.parcel.weight} oz, {label.parcel.length} x {label.parcel.width} x {label.parcel.height} in</p>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}