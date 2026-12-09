import type { InertiaFormProps } from '@inertiajs/react';
import { DocumentField } from './document-field';
import { FormSection } from './form-section';
import {
    documentLabels,
    optionalDocuments,
    type DocumentKey,
    type KostForm,
} from './types';

export function DocumentsSection({
    form,
    required = true,
    saved = [],
}: {
    form: InertiaFormProps<KostForm>;
    required?: boolean;
    saved?: DocumentKey[];
}) {
    const { setData } = form;

    return (
        <FormSection
            title="Dokumen izin"
            description="Dokumen berformat PDF dengan ukuran maksimal 5 MB per berkas."
        >
            {saved.length > 0 && (
                <p className="rounded-lg border border-hairline bg-canvas p-3 text-sm leading-[22px] text-ink-soft">
                    Dokumen tersimpan:{' '}
                    <span className="font-medium text-ink">
                        {saved.map((type) => documentLabels[type]).join(', ')}
                    </span>
                    . Unggah berkas baru untuk mengganti dokumen yang sudah ada.
                </p>
            )}

            <div className="grid gap-5 sm:grid-cols-2">
                <DocumentField
                    id="document-nib"
                    label="NIB"
                    required={required}
                    file={form.data.documents.nib}
                    error={form.errors['documents.nib']}
                    onChange={(file) =>
                        setData('documents', {
                            ...form.data.documents,
                            nib: file,
                        })
                    }
                />

                <DocumentField
                    id="document-surat-pernyataan"
                    label="Surat pernyataan pemilik bangunan"
                    required={required}
                    file={form.data.documents.surat_pernyataan}
                    error={form.errors['documents.surat_pernyataan']}
                    onChange={(file) =>
                        setData('documents', {
                            ...form.data.documents,
                            surat_pernyataan: file,
                        })
                    }
                />

                {optionalDocuments.map((document) => (
                    <DocumentField
                        key={document.key}
                        id={`document-${document.key}`}
                        label={document.label}
                        required={required}
                        file={form.data.documents[document.key]}
                        error={form.errors[`documents.${document.key}`]}
                        onChange={(file) =>
                            setData('documents', {
                                ...form.data.documents,
                                [document.key]: file,
                            })
                        }
                    />
                ))}
            </div>
        </FormSection>
    );
}
