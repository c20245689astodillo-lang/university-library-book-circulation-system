import ResourceForm, { type FormField, type FormValue } from '@/components/library/resource-form';

type Student = {
    id: number;
    student_number: string;
    student_name: string;
    student_email: string;
};

type Props = { student?: Student };

// --------------------------------------------------------------------------
// STUDENT FORM
// --------------------------------------------------------------------------

export default function StudentForm({ student }: Props) {
    const editing = Boolean(student);
    const path = '/students';
    const action = student ? `${path}/${student.id}` : path;
    const values: Record<string, FormValue> = {
        student_number: student?.student_number ?? '',
        student_name: student?.student_name ?? '',
        student_email: student?.student_email ?? '',
    };

    const fields: FormField[] = [
        {
            name: 'student_number',
            label: 'Student number',
            type: 'text',
            required: true,
            maxLength: 8,
            pattern: '[0-9]{4}-[0-9]{3}',
            title: 'Use the format YYYY-NNN, such as 2024-001.',
            autoComplete: 'off',
            description: 'Enter the student number used by the university, such as 2024-001.',
        },
        {
            name: 'student_name',
            label: 'Full name',
            type: 'text',
            required: true,
            maxLength: 255,
            autoComplete: 'name',
            pattern: "[\\p{L}\\p{M}]+(?:[ .,'’\\-]+[\\p{L}\\p{M}]+)*\\.?",
            title: 'Use letters and common name punctuation only. Numbers and scrambled-looking words are not allowed.',
            description: 'Enter the student’s full name.',
        },
        {
            name: 'student_email',
            label: 'Student email',
            type: 'email',
            required: true,
            maxLength: 255,
            autoComplete: 'email',
            description: 'Use a valid email address. It will be saved in lowercase.',
        },
    ];

    return (
        <ResourceForm
            title={editing ? 'Edit student' : 'Add student'}
            path={path}
            action={action}
            method={editing ? 'put' : 'post'}
            values={values}
            fields={fields}
        />
    );
}
