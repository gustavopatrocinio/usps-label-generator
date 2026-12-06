import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const emptyAddress = {
    name: '', street1: '', street2: '', city: '', state: '', zip: '', phone: '',
};

function AddressFields({ title, prefix, value, onChange, errors, states }) {
    const text = (key, label, extra = {}) => (
        <div>
            <label className="block text-sm font-medium text-gray-700">{label}</label>
            <input
                className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                value={value[key]}
                onChange={(e) => onChange({ ...value, [key]: e.target.value })}
                {...extra}
            />
            {errors[`${prefix}.${key}`] && (
                <p className="mt-1 text-sm text-red-600">{errors[`${prefix}.${key}`]}</p>
            )}
        </div>
    );

    return (
        <fieldset className="space-y-3 rounded-lg bg-white p-6 shadow">
            <legend className="px-2 text-lg font-semibold">{title}</legend>
            {text('name', 'Name')}
            {text('street1', 'Street address')}
            {text('street2', 'Apt, suite or floor (optional)')}
            <div className="grid grid-cols-3 gap-3">
                {text('city', 'City')}
                <div>
                    <label className="block text-sm font-medium text-gray-700">State</label>
                    <select
                        className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                        value={value.state}
                        onChange={(e) => onChange({ ...value, state: e.target.value })}
                    >
                        <option value="">Select</option>
                        {states.map((s) => (
                            <option key={s} value={s}>{s}</option>
                        ))}
                    </select>
                    {errors[`${prefix}.state`] && (
                        <p className="mt-1 text-sm text-red-600">{errors[`${prefix}.state`]}</p>
                    )}
                </div>
                {text('zip', 'ZIP code', { placeholder: '12345' })}
            </div>
            {text('phone', 'Phone (optional)')}
            <p className="text-xs text-gray-500">Country: United States</p>
        </fieldset>
    );
}

export default function Create({ states }) {
    const { data, setData, post, processing, errors } = useForm({
        from: { ...emptyAddress },
        to: { ...emptyAddress },
        parcel: { weight: '', length: '', width: '', height: '' },
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('labels.store'));
    };

    const parcelField = (key, label) => (
        <div>
            <label className="block text-sm font-medium text-gray-700">{label}</label>
            <input
                type="number" step="0.01" min="0"
                className="mt-1 w-full rounded-md border-gray-300 shadow-sm"
                value={data.parcel[key]}
                onChange={(e) => setData('parcel', { ...data.parcel, [key]: e.target.value })}
            />
            {errors[`parcel.${key}`] && (
                <p className="mt-1 text-sm text-red-600">{errors[`parcel.${key}`]}</p>
            )}
        </div>
    );

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">New shipping label</h2>}>
            <Head title="New label" />
            <form onSubmit={submit} className="mx-auto max-w-4xl space-y-6 py-8 px-4">
                {errors.easypost && (
                    <div className="rounded-md bg-red-50 p-4 text-sm text-red-700">{errors.easypost}</div>
                )}
                <AddressFields title="From address" prefix="from" value={data.from}
                    onChange={(v) => setData('from', v)} errors={errors} states={states} />
                <AddressFields title="Destination address" prefix="to" value={data.to}
                    onChange={(v) => setData('to', v)} errors={errors} states={states} />
                <fieldset className="rounded-lg bg-white p-6 shadow">
                    <legend className="px-2 text-lg font-semibold">Package</legend>
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                        {parcelField('weight', 'Weight (oz)')}
                        {parcelField('length', 'Length (in)')}
                        {parcelField('width', 'Width (in)')}
                        {parcelField('height', 'Height (in)')}
                    </div>
                </fieldset>
                <button type="submit" disabled={processing}
                    className="rounded-md bg-gray-800 px-5 py-2 text-white disabled:opacity-50">
                    {processing ? 'Generating label...' : 'Generate USPS label'}
                </button>
            </form>
        </AuthenticatedLayout>
    );
}