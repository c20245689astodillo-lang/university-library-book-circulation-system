import ResourceForm, { type FormField, type FormValue } from '@/components/library/resource-form';

type Student = {
    id: number;
    student_number: string;
    student_name: string;
    student_email: string;
};

type Props = { student?: Student; nextStudentNumber?: string };

// --------------------------------------------------------------------------
// STUDENT FORM
// --------------------------------------------------------------------------

export default function StudentForm({ student, nextStudentNumber }: Props) {
    const editing = Boolean(student);
    const path = '/students';
    const action = student ? `${path}/${student.id}` : path;
    const values: Record<string, FormValue> = {
        student_number: student?.student_number ?? nextStudentNumber ?? '',
        student_name: student?.student_name ?? '',
        student_email: student?.student_email ?? '',
    };

    const fields: FormField[] = [
        {
            name: 'student_number',
            label: 'Student number (assigned automatically)',
            type: 'text',
            required: true,
            maxLength: 8,
            pattern: '[0-9]{4}-[0-9]{3}',
            title: 'Use the format YYYY-NNN, such as 2024-009.',
            autoComplete: 'off',
            readOnly: true,
            description: student
                ? 'This number stays fixed so the student’s loan history remains connected.'
                : 'The next number is assigned when you save. If another librarian saves first, refresh to see the updated number.',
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
            placeholder: 'e.g., Alyssa Mendoza',
            description: 'Enter the student’s full name.',
        },
        {
            name: 'student_email',
            label: 'Gmail address',
            type: 'email',
            required: true,
            maxLength: 255,
            autoComplete: 'email',
            placeholder: 'name@gmail.com',
            description:
                student && !student.student_email.toLocaleLowerCase().endsWith('@gmail.com')
                    ? 'The existing address is kept. If you change it, enter a Gmail address ending in @gmail.com.'
                    : 'Enter the student’s Gmail address. It will be saved in lowercase.',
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
