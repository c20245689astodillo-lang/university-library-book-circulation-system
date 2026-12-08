import ResourceIndex, { type Paginated, type ResourceColumn } from '@/components/library/resource-index';

type Student = {
    id: number;
    student_number: string;
    student_name: string;
    student_email: string;
};

type Props = {
    students: Paginated<Student>;
    filters: { search?: string };
};

// --------------------------------------------------------------------------
// STUDENT DIRECTORY
// --------------------------------------------------------------------------

export default function StudentsIndex({ students, filters }: Props) {
    const columns: ResourceColumn<Student>[] = [
        { label: 'Student number', render: (student) => student.student_number },
        { label: 'Name', render: (student) => student.student_name },
        { label: 'Email', render: (student) => student.student_email },
    ];

    return <ResourceIndex title="Students" path="/students" rows={students} columns={columns} search={filters.search ?? ''} />;
}
