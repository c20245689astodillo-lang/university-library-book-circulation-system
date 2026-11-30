import ResourceForm, { type FormField, type FormValue } from '@/components/library/resource-form';

type Book = {
    id: number;
    publisher_id: number;
    book_isbn: string;
    book_title: string;
    author_name: string;
    publisher?: Publisher | null;
};

type Publisher = { id: number; publisher_name: string };

type Props = {
    book?: Book;
    publishers: Publisher[];
    suggestedBookCode?: string;
    bookCodeOptions?: string[];
    titleSuggestions?: string[];
    authorSuggestions?: string[];
    existingBookPairs?: { title: string; author: string }[];
};

export default function BookForm({
    book,
    publishers,
    suggestedBookCode,
    bookCodeOptions = [],
    titleSuggestions = [],
    authorSuggestions = [],
    existingBookPairs = [],
}: Props) {
    const editing = Boolean(book);
    const path = '/books';
    const action = book ? `${path}/${book.id}` : path;
    const values: Record<string, FormValue> = {
        publisher_name: book?.publisher?.publisher_name ?? '',
        book_isbn: book?.book_isbn ?? suggestedBookCode ?? '',
        book_title: book?.book_title ?? '',
        author_name: book?.author_name ?? '',
    };
    const fields: FormField[] = [
        {
            name: 'publisher_name',
            label: 'Publisher',
            type: 'autocomplete',
            required: true,
            capitalizeFirstLetter: true,
            maxLength: 255,
            pattern: '[\\p{L}\\p{M}]+(?:[\\x20\\x2e\\x2c\\x27\\u2019\\x26\\x28\\x29\\x2f\\x2d]+[\\p{L}\\p{M}]+)*\\x2e?',
            title: 'Use letters, spaces, and common publisher punctuation only. Numbers are not allowed.',
            suggestions: publishers.map((publisher) => ({ value: publisher.publisher_name })),
            suggestionGroupLabel: 'Existing publishers',
        },
        {
            name: 'book_isbn',
            label: editing ? 'ISBN or book code' : 'Book code',
            type: editing ? 'text' : 'select',
            required: true,
            disabled: true,
            maxLength: 20,
            pattern: '([0-9]{1,3}-[0-9]{1,4}|[0-9]+(-[0-9]+)*(-?[xX])?)',
            title: 'Use a project code with 1 to 3 digits before the hyphen and 1 to 4 after, or a valid ISBN-10/13.',
            options: !editing
                ? bookCodeOptions.map((code, index) => ({ value: code, label: code, disabled: index > 0 }))
                : undefined,
        },
        {
            name: 'book_title',
            label: 'Title',
            type: 'autocomplete',
            required: true,
            capitalizeFirstLetter: true,
            maxLength: 255,
            suggestions: titleSuggestions.map((title) => ({ value: title })),
            suggestionGroupLabel: 'Existing titles',
            pattern: '[\\p{L}\\p{M}\\s\\x2e\\x2c\\x3a\\x3b\\x21\\x3f\\x26\\x27\\u2019\\x22\\x28\\x29\\x5b\\x5d\\x2f\\x5f\\x23\\x40\\x2b\\x2d]+',
            title: 'Use letters, spaces, and common title punctuation only. Numbers are not allowed.',
        },
        {
            name: 'author_name',
            label: 'Author',
            type: 'autocomplete',
            required: true,
            capitalizeFirstLetter: true,
            maxLength: 255,
            suggestions: authorSuggestions.map((author) => ({ value: author })),
            suggestionGroupLabel: 'Existing authors',
            pattern: '[\\p{L}\\p{M}]+(?:[\\x20\\x2e\\x2c\\x27\\u2019\\x2d]+[\\p{L}\\p{M}]+)*\\x2e?',
            title: 'Use letters, spaces, periods, commas, apostrophes, or hyphens only. Numbers are not allowed.',
        },
    ];

    return (
        <ResourceForm
            title={editing ? 'Edit book' : 'Create book'}
            path={path}
            action={action}
            method={editing ? 'put' : 'post'}
            values={values}
            fields={fields}
            uniquePairConstraint={{
                firstField: 'book_title',
                secondField: 'author_name',
                existingPairs: existingBookPairs.map(({ title, author }) => ({ first: title, second: author })),
                message: 'This book already exists in the catalog.',
            }}
        />
    );
}
