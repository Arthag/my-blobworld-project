import type { InputHTMLAttributes } from 'react';

interface FormFieldProps extends InputHTMLAttributes<HTMLInputElement> {
    label: string;
    error?: string | undefined;
}

export default function FormField({ label, error, id, ...inputProps }: FormFieldProps) {
    const inputId = id ?? inputProps.name;
    return (
        <div>
            <label htmlFor={inputId} className="mb-1 block text-sm font-medium">{label}</label>
            <input
                id={inputId}
                aria-invalid={error ? true : undefined}
                className="block w-full rounded-lg border border-stone-300 bg-white px-3 py-2"
                {...inputProps}
            />
            {error && <p role="alert" className="mt-1 text-sm text-red-700">{error}</p>}
        </div>
    );
}
