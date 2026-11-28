/** The signed-in staff member, as shared by HandleInertiaRequests (explicit fields only). */
export type User = {
    public_id: string;
    name: string;
    organization: string;
    role: string | null;
    permissions: string[];
};

export type Auth = {
    user: User | null;
};
