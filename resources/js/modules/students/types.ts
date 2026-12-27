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
