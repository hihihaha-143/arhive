export interface AuthUser {
    id: number;
    name: string;
    login: string;
    is_admin: boolean;
}

export interface SharedProps {
    auth: { user: AuthUser | null };
    flash: { success?: string | null; error?: string | null };
    [key: string]: unknown;
}

export interface DepartmentOption {
    id: number;
    name: string;
}

export interface EmployeeOption {
    id: number;
    fio: string;
    department_id: number | null;
    department: string | null;
}
