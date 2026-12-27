export type StudentDetails = {
    id: number;
    student_number: string;
    first_name: string;
    last_name: string;
    full_name: string;
    birthdate: string | null;
    gender: 'male' | 'female' | null;
    guardian_name: string | null;
    guardian_phone: string | null;
    address: string | null;
    photo_url: string | null;
    is_active: boolean;
};

export type StudentRef = {
    id: number;
    full_name: string;
    student_number: string;
};

/** A row of an imported file that was not added, and why. */
export type SkippedRow = { row: number; name: string; message: string };
