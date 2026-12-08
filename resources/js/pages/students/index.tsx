import ResourceIndex, { type Paginated, type ResourceColumn } from '@/components/library/resource-index';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';

type Student = {
    id: number;
    student_number: string;
    student_name: string;
    student_email: string;
    active_loans_count: number;
    archived_at?: string | null;
};

type Props = {
    students: Paginated<Student>;
    filters: { search?: string };
    isArchived?: boolean;
};

// --------------------------------------------------------------------------
// STUDENT DIRECTORY
// --------------------------------------------------------------------------

export default function StudentsIndex({ students, filters, isArchived = false }: Props) {
    const columns: ResourceColumn<Student>[] = [
        { label: 'Student number', render: (student) => student.student_number },
        { label: 'Name', render: (student) => student.student_name },
        { label: 'Email', render: (student) => student.student_email },
        isArchived
            ? { label: 'Archived on', render: (student) => student.archived_at?.slice(0, 10) ?? '—' }
            : { label: 'Active loans', render: (student) => student.active_loans_count },
    ];

    return (
        <ResourceIndex
            title={isArchived ? 'Archived students' : 'Students'}
            path={isArchived ? '/students/archives' : '/students'}
            rows={students}
            columns={columns}
            search={filters.search ?? ''}
            canCreate={!isArchived}
            canEdit={isArchived ? () => false : undefined}
            headerAction={
                <Button variant="outline" asChild>
                    <Link href={isArchived ? '/students' : '/students/archives'}>
                        {isArchived ? 'Active students' : 'View archived students'}
                    </Link>
                </Button>
            }
            rowAction={(student) =>
                isArchived ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={`/students/${student.id}/restore`} method="post" as="button">
                            Restore
                        </Link>
                    </Button>
                ) : student.active_loans_count > 0 ? (
                    <Button
                        variant="outline"
                        size="sm"
                        disabled
                        title="Return or clear the active loan or reservation before archiving this student"
                    >
                        Archive
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={`/students/${student.id}/archive`} method="post" as="button">
                            Archive
                        </Link>
                    </Button>
                )
            }
        />
    );
}
